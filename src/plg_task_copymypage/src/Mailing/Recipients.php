<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use DateTimeImmutable;
use DateTimeZone;
use Joomla\Component\CopyMyPage\Site\Service\NativePayPalProviderRegistry;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

final class Recipients
{
    private readonly NativePayPalProviderRegistry $providers;
    private array $sandbox = [];

    public function __construct(private readonly DatabaseInterface $db)
    {
        $this->providers = new NativePayPalProviderRegistry($db);
    }

    /** The optional decisions are supplied only by the synthetic regression fixture in phase 1. */
    public function collect(array $eventIds, DateTimeImmutable $now, array $decisions = []): array
    {
        $counts = array_fill_keys([
            'eligible', 'approved', 'missing', 'revoked', 'unsubscribed', 'ambiguous',
            'invalid_address', 'invalid_ticket_or_event', 'unpaid', 'refunded', 'test', 'unclear_payment',
        ], 0);
        $buyers = [];
        $after = 0;
        do {
            $bookings = $this->bookings($eventIds, $after);
            if (!$bookings) {
                break;
            }
            $ids = array_map('intval', array_keys($bookings));
            $after = max($ids);
            $tickets = $this->tickets($ids, $eventIds);
            $carts = $this->carts($ids);

            foreach ($bookings as $id => $booking) {
                $reason = $this->paymentExclusion($booking, $carts[$id] ?? []);
                if ($reason !== null) {
                    ++$counts[$reason];
                    continue;
                }

                $events = [];
                foreach ($tickets[$id] ?? [] as $ticket) {
                    $event = $this->event($ticket, $now);
                    if ($event === null) {
                        continue;
                    }
                    $event['account'] = $this->hasDashboard($booking, $ticket, $carts[$id] ?? []);
                    $eventId = (int) $ticket->event_id;
                    if (isset($events[$eventId])) {
                        $event['account'] = $event['account'] && $events[$eventId]['account'];
                    }
                    $events[$eventId] = $event;
                }
                if (!$events) {
                    ++$counts['invalid_ticket_or_event'];
                    continue;
                }

                $address = strtolower(trim((string) $booking->email));
                if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
                    ++$counts['invalid_address'];
                    continue;
                }

                $first = trim((string) $booking->first_name);
                $last = trim((string) $booking->name);
                $person = mb_strtolower($first . "\0" . $last, 'UTF-8');
                $owner = (int) $booking->user_id;
                $buyers[$address] ??= [
                    'firstName' => $first, 'person' => $person, 'owner' => $owner,
                    'ambiguous' => false, 'events' => [],
                ];
                $buyer = &$buyers[$address];
                if ($buyer['person'] !== $person || ($owner > 0 && $buyer['owner'] > 0 && $owner !== $buyer['owner'])) {
                    $buyer['ambiguous'] = true;
                }
                $buyer['owner'] = max($owner, $buyer['owner']);
                foreach ($events as $eventId => $event) {
                    if (isset($buyer['events'][$eventId])) {
                        $event['account'] = $event['account'] && $buyer['events'][$eventId]['account'];
                    }
                    $buyer['events'][$eventId] = $event;
                }
                unset($buyer);
            }
        } while (count($bookings) === 100);

        foreach ($buyers as $address => $buyer) {
            if ($buyer['ambiguous']) {
                ++$counts['ambiguous'];
                unset($buyers[$address]);
                continue;
            }

            ++$counts['eligible'];
            $decision = $decisions[$address] ?? 'missing';
            ++$counts[in_array($decision, ['approved', 'revoked', 'unsubscribed'], true) ? $decision : 'missing'];
            $events = $buyer['events'];
            uasort($events, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);
            $buyers[$address] = ['firstName' => $buyer['firstName'], 'events' => array_values($events)];
        }

        return ['counts' => $counts, 'buyers' => $buyers];
    }

    private function bookings(array $eventIds, int $after): array
    {
        $query = $this->db->createQuery()
            ->select('b.id, b.user_id, b.uid, b.email, b.first_name, b.name, b.state, b.price, b.currency, '
                . 'b.payment_provider, b.transaction_id, b.txn_type, b.txn_currency, b.gross_amount, b.raw_data, '
                . 'u.id AS account_id, u.block AS blocked')
            ->from('#__dpcalendar_bookings AS b')
            ->leftJoin('#__users AS u ON u.id = b.user_id')
            ->where('b.id > :after')->bind(':after', $after, ParameterType::INTEGER)
            ->where('EXISTS (SELECT 1 FROM #__dpcalendar_tickets AS t WHERE t.booking_id = b.id AND t.event_id IN ('
                . implode(',', array_map('intval', $eventIds)) . '))')
            ->order('b.id ASC')->setLimit(100);

        return $this->db->setQuery($query)->loadObjectList('id');
    }

    private function tickets(array $ids, array $eventIds): array
    {
        $query = $this->db->createQuery()
            ->select('t.booking_id, t.event_id, t.uid, t.user_id, t.price, t.state, e.state AS event_state, '
                . 'e.start_date, e.end_date, e.all_day, e.title, e.original_id')
            ->from('#__dpcalendar_tickets AS t')
            ->innerJoin('#__dpcalendar_events AS e ON e.id = t.event_id')
            ->whereIn('t.booking_id', $ids, ParameterType::INTEGER)
            ->whereIn('t.event_id', $eventIds, ParameterType::INTEGER)
            ->order('t.id ASC');

        $grouped = [];
        foreach ($this->db->setQuery($query)->loadObjectList() as $row) {
            $grouped[$row->booking_id][] = $row;
        }

        return $grouped;
    }

    private function carts(array $ids): array
    {
        $query = $this->db->createQuery()
            ->select('booking_id, status, user_id, terms_snapshot, terms_accepted_at, native_payment_phase, '
                . 'revision, payment_provider')
            ->from('#__copymypage_ticket_carts')
            ->whereIn('booking_id', $ids, ParameterType::INTEGER);
        $grouped = [];
        foreach ($this->db->setQuery($query)->loadObjectList() as $row) {
            $grouped[$row->booking_id][] = $row;
        }

        return $grouped;
    }

    private function paymentExclusion(object $booking, array $carts): ?string
    {
        if ((int) $booking->state === 7) {
            return 'refunded';
        }
        if ((int) $booking->state !== 1 || (float) $booking->price <= 0) {
            return 'unpaid';
        }

        foreach ($carts as $cart) {
            if ((int) $cart->status !== 1 || in_array((int) $cart->native_payment_phase, [3, 5, 6], true)) {
                return 'unclear_payment';
            }
        }

        $provider = (string) $booking->payment_provider;
        if (!array_key_exists($provider, $this->sandbox)) {
            $instance = $this->providers->getInstance($provider);
            $this->sandbox[$provider] = $instance['sandbox'] ?? null;
        }
        $sandbox = $this->sandbox[$provider];
        $order = json_decode((string) $booking->raw_data, true);
        $units = $order['purchase_units'] ?? [];
        $unit = $units[0] ?? [];
        $captures = $unit['payments']['captures'] ?? [];
        $capture = $captures[0] ?? [];
        $liveLink = false;
        foreach ((array) ($capture['links'] ?? []) as $link) {
            $url = $link['href'] ?? '';
            if (!is_string($url)) {
                continue;
            }
            $host = parse_url($url, PHP_URL_HOST);
            if ($host === 'api-m.sandbox.paypal.com') {
                return 'test';
            }
            if ($host === 'api-m.paypal.com' && parse_url($url, PHP_URL_SCHEME) === 'https') {
                $liveLink = true;
            }
        }
        if (in_array($sandbox, [1, '1', true], true)) {
            return 'test';
        }
        if (!empty($unit['payments']['refunds']) || in_array($capture['status'] ?? '', ['REFUNDED', 'PARTIALLY_REFUNDED'], true)) {
            return 'refunded';
        }

        $amount = $capture['amount']['value'] ?? null;
        if (!in_array($sandbox, [0, '0', false], true)
            || !$liveLink
            || ($order['status'] ?? '') !== 'COMPLETED' || ($order['intent'] ?? '') !== 'CAPTURE'
            || !is_array($units) || count($units) !== 1 || !is_array($captures) || count($captures) !== 1
            || ($unit['invoice_number'] ?? '') !== $booking->uid || $booking->uid === ''
            || ($capture['status'] ?? '') !== 'COMPLETED' || ($capture['final_capture'] ?? null) !== true
            || ($capture['id'] ?? '') !== $booking->transaction_id || !$booking->transaction_id
            || $booking->txn_type !== 'paypal' || !$booking->currency
            || $booking->txn_currency !== $booking->currency
            || ($capture['amount']['currency_code'] ?? '') !== $booking->currency
            || !is_string($amount) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $amount)
            || (float) $amount !== (float) $booking->price || (float) $amount !== (float) $booking->gross_amount
        ) {
            return 'unclear_payment';
        }

        return null;
    }

    private function event(object $ticket, DateTimeImmutable $now): ?array
    {
        if (!in_array((int) $ticket->state, [1, 9], true) || trim((string) $ticket->uid) === ''
            || (float) $ticket->price <= 0 || (int) $ticket->event_state !== 1
            || trim((string) $ticket->title) === '' || (int) $ticket->original_id === -1
        ) {
            return null;
        }

        $allDay = (int) $ticket->all_day === 1;
        $zone = new DateTimeZone($allDay ? Campaign::ZONE : 'UTC');
        $format = 'Y-m-d H:i:s';
        $start = DateTimeImmutable::createFromFormat('!' . $format, (string) $ticket->start_date, $zone);
        $end = DateTimeImmutable::createFromFormat('!' . $format, (string) $ticket->end_date, $zone);
        if (!$start || !$end || $start->format($format) !== $ticket->start_date || $end->format($format) !== $ticket->end_date
            || $end < $start || $start <= $now || $start->setTimezone(new DateTimeZone(Campaign::ZONE))->format('Y') !== '2027'
        ) {
            return null;
        }

        return ['title' => $ticket->title, 'start' => $start, 'allDay' => $allDay];
    }

    private function hasDashboard(object $booking, object $ticket, array $carts): bool
    {
        $owner = (int) $booking->user_id;
        if ($owner < 1 || (int) $booking->account_id !== $owner || (int) $booking->blocked !== 0
            || (int) $ticket->user_id !== $owner || count($carts) !== 1
        ) {
            return false;
        }
        $cart = $carts[0];
        $snapshot = json_decode((string) $cart->terms_snapshot, true);
        $proof = $snapshot['bookingOwner'] ?? [];
        if ((int) $cart->status !== 1 || !$cart->terms_accepted_at
            || ($snapshot['version'] ?? null) !== 2 || ($snapshot['acceptedAt'] ?? null) !== $cart->terms_accepted_at
            || !is_array($snapshot['eventIds'] ?? null) || !in_array((int) $ticket->event_id, $snapshot['eventIds'], true)
            || ($snapshot['cartRevision'] ?? -2) !== (int) $cart->revision - 1
            || ($snapshot['provider']['id'] ?? null) !== $booking->payment_provider
            || $cart->payment_provider !== $booking->payment_provider
            || ($snapshot['provider']['currency'] ?? null) !== $booking->currency
            || (float) ($snapshot['provider']['total'] ?? -1) !== (float) $booking->price
            || ($proof['userId'] ?? null) !== $owner
        ) {
            return false;
        }

        return match ($proof['source'] ?? '') {
            'authenticated' => ($proof['actorId'] ?? null) === $owner && (int) $cart->user_id === $owner,
            'checkout-registration' => ($proof['actorId'] ?? null) === 0 && (int) $cart->user_id === 0,
            default => false,
        };
    }
}
