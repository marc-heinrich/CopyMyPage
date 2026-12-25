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
    private readonly EventImages $images;

    public function __construct(private readonly DatabaseInterface $db)
    {
        $this->providers = new NativePayPalProviderRegistry($db);
        $this->images = new EventImages();
    }

    /** The optional decisions are supplied only by the synthetic regression fixture in phase 1. */
    public function collect(array $eventIds, DateTimeImmutable $now, array $decisions = []): array
    {
        return $this->select($eventIds, $now, $decisions, null);
    }

    public function testSelection(array $eventIds, array $bookingIds, DateTimeImmutable $now): array
    {
        return $this->select($eventIds, $now, [], $bookingIds);
    }

    private function select(array $eventIds, DateTimeImmutable $now, array $decisions, ?array $bookingIds): array
    {
        $test = $bookingIds !== null;
        $counts = array_fill_keys([
            'eligible', 'approved', 'missing', 'revoked', 'unsubscribed', 'ambiguous',
            'invalid_address', 'invalid_ticket_or_event', 'unpaid', 'refunded', 'test', 'unclear_payment',
        ], 0);
        $buyers = [];
        $after = 0;
        $seen = 0;
        $identities = [];
        do {
            $bookings = $this->bookings($eventIds, $after, $bookingIds);
            if (!$bookings) {
                break;
            }
            $seen += count($bookings);
            $ids = array_map('intval', array_keys($bookings));
            $after = max($ids);
            $tickets = $this->tickets($ids, $eventIds);
            $carts = $this->carts($ids);

            foreach ($bookings as $id => $booking) {
                $reason = $this->paymentExclusion($booking, $carts[$id] ?? [], $test);
                if ($test) {
                    $identity = strtolower(trim((string) $booking->email));
                    $identities[$identity] = true;
                }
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
                    if (!$test) {
                        continue;
                    }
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

            if (!$buyer['events']) {
                unset($buyers[$address]);
                continue;
            }
            ++$counts['eligible'];
            $decision = $decisions[$address] ?? 'missing';
            ++$counts[in_array($decision, ['approved', 'revoked', 'unsubscribed'], true) ? $decision : 'missing'];
            $events = $buyer['events'];
            uasort($events, static fn(array $a, array $b): int => [$a['start'], $a['id']] <=> [$b['start'], $b['id']]);
            $buyers[$address] = ['firstName' => $buyer['firstName'], 'events' => array_values($events)];
        }

        if ($test) {
            unset($counts['approved'], $counts['missing'], $counts['revoked'], $counts['unsubscribed']);
            $counts['bookings'] = $seen;
            $counts['buyers'] = count($identities);
            $counts['missing_bookings'] = count($bookingIds) - $seen;
            $counts['planned'] = (int) ($counts['missing_bookings'] === 0 && count($identities) === 1
                && count($buyers) === 1 && !$counts['ambiguous'] && !$counts['invalid_address']
                && !$counts['test'] && !$counts['unpaid'] && !$counts['refunded'] && !$counts['unclear_payment']);
        }

        return ['counts' => $counts, 'buyers' => $buyers];
    }

    private function bookings(array $eventIds, int $after, ?array $bookingIds): array
    {
        $query = $this->db->createQuery()
            ->select('b.id, b.user_id, b.uid, b.email, b.first_name, b.name, b.state, b.price, b.currency, '
                . 'b.payment_provider, b.transaction_id, b.txn_type, b.txn_currency, b.gross_amount, b.raw_data, '
                . 'u.id AS account_id, u.block AS blocked')
            ->from('#__dpcalendar_bookings AS b')
            ->leftJoin('#__users AS u ON u.id = b.user_id')
            ->where('b.id > :after')->bind(':after', $after, ParameterType::INTEGER)
            ->order('b.id ASC')->setLimit(100);
        if ($bookingIds !== null) {
            $query->whereIn('b.id', $bookingIds, ParameterType::INTEGER);
        } else {
            $query->where('EXISTS (SELECT 1 FROM #__dpcalendar_tickets AS t WHERE t.booking_id = b.id AND t.event_id IN ('
                . implode(',', array_map('intval', $eventIds)) . '))');
        }

        return $this->db->setQuery($query)->loadObjectList('id');
    }

    private function tickets(array $ids, array $eventIds): array
    {
        $query = $this->db->createQuery()
            ->select('t.booking_id, t.event_id, t.uid, t.user_id, t.price, t.state, e.state AS event_state, '
                . 'e.start_date, e.end_date, e.all_day, e.title, e.original_id, e.images')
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

    private function paymentExclusion(object $booking, array $carts, bool $test): ?string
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
        if (!empty($unit['payments']['refunds']) || in_array($capture['status'] ?? '', ['REFUNDED', 'PARTIALLY_REFUNDED'], true)) {
            return 'refunded';
        }

        $isSandbox = in_array($sandbox, [1, '1', true], true);
        if (!$test && $isSandbox) {
            return 'test';
        }
        if ($test ? !$isSandbox : !in_array($sandbox, [0, '0', false], true)) {
            return 'unclear_payment';
        }

        $host = $test ? 'api-m.sandbox.paypal.com' : 'api-m.paypal.com';
        $captureLink = false;
        foreach ([$test ? ($order['links'] ?? []) : [], $capture['links'] ?? []] as $index => $links) {
            foreach ((array) $links as $link) {
                $url = $link['href'] ?? null;
                if (!is_string($url) || parse_url($url, PHP_URL_SCHEME) !== 'https'
                    || parse_url($url, PHP_URL_HOST) !== $host || parse_url($url, PHP_URL_USER) !== null
                    || parse_url($url, PHP_URL_PORT) !== null
                ) {
                    return 'unclear_payment';
                }
                $path = parse_url($url, PHP_URL_PATH);
                if ($test && (($link['rel'] ?? '') === 'up' || $index === 0 && ($link['rel'] ?? '') === 'self')
                    && $path !== '/v2/checkout/orders/' . ($order['id'] ?? '')) {
                    return 'unclear_payment';
                }
                if ($index === 1 && (!$test || $path === '/v2/payments/captures/' . $booking->transaction_id)) {
                    $captureLink = true;
                }
            }
        }

        $amount = $capture['amount']['value'] ?? null;
        if (!$captureLink
            || ($order['status'] ?? '') !== 'COMPLETED' || ($order['intent'] ?? '') !== 'CAPTURE'
            || !is_array($units) || count($units) !== 1 || !is_array($captures) || count($captures) !== 1
            || $booking->uid === '' || ($capture['status'] ?? '') !== 'COMPLETED' || ($capture['final_capture'] ?? null) !== true
            || ($capture['id'] ?? '') !== $booking->transaction_id || !$booking->transaction_id
            || $booking->txn_type !== 'paypal' || !$booking->currency
            || $booking->txn_currency !== $booking->currency
            || ($capture['amount']['currency_code'] ?? '') !== $booking->currency
            || !is_string($amount) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $amount)
            || (float) $amount !== (float) $booking->price || (float) $amount !== (float) $booking->gross_amount
        ) {
            return 'unclear_payment';
        }

        if ($test) {
            return $this->sandboxProof($booking, $carts, $order, $unit, $capture) ? null : 'unclear_payment';
        }

        return ($unit['invoice_number'] ?? '') === $booking->uid ? null : 'unclear_payment';
    }

    private function sandboxProof(object $booking, array $carts, array $order, array $unit, array $capture): bool
    {
        // The native sandbox uses a random invoice number and puts the booking ID in the description.
        $invoice = $unit['invoice_number'] ?? null;
        $orderId = $order['id'] ?? null;
        $gross = $capture['seller_receivable_breakdown']['gross_amount'] ?? [];
        if (!is_string($orderId) || !preg_match('/^[A-Za-z0-9-]{1,64}$/D', $orderId)
            || $orderId === $booking->transaction_id || !is_string($invoice) || !preg_match('/^\d{1,19}$/D', $invoice)
            || ($capture['invoice_id'] ?? $invoice) !== $invoice
            || ($unit['amount']['value'] ?? $capture['amount']['value']) !== $capture['amount']['value']
            || ($unit['amount']['currency_code'] ?? $booking->currency) !== $booking->currency
            || !is_string($unit['description'] ?? null) || !str_starts_with($unit['description'], '[' . $booking->id . '] ')
            || ($gross['currency_code'] ?? null) !== $booking->currency || ($gross['value'] ?? null) !== $capture['amount']['value']
            || count($carts) > 1 || ($carts && $carts[0]->payment_provider !== $booking->payment_provider)
        ) {
            return false;
        }
        if (!$carts) {
            return true;
        }
        $snapshot = json_decode((string) $carts[0]->terms_snapshot, true);
        $provider = $snapshot['provider'] ?? [];

        return ($provider['id'] ?? null) === $booking->payment_provider
            && ($provider['currency'] ?? null) === $booking->currency
            && (float) ($provider['total'] ?? -1) === (float) $booking->price;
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

        return [
            'id' => (int) $ticket->event_id, 'title' => $ticket->title, 'start' => $start, 'allDay' => $allDay,
            'photo' => $this->images->resolve($ticket->images, $ticket->title),
        ];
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
