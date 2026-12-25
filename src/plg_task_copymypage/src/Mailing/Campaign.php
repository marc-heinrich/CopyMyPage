<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Joomla\Database\DatabaseInterface;

final class Campaign
{
    public const TYPE = 'copymypage.event_mailing';
    public const ID = 'fcv-neujahr-2027';
    public const ZONE = 'Europe/Berlin';
    public const NOTIFICATIONS = [
        'success_mail' => 0, 'failure_mail' => 0, 'fatal_failure_mail' => 0, 'orphan_mail' => 0,
    ];

    public static function window(DateTimeImmutable $now): string
    {
        $zone = new DateTimeZone(self::ZONE);
        if ($now < new DateTimeImmutable('2027-01-01 00:01:00', $zone)) {
            return 'early';
        }

        return $now < new DateTimeImmutable('2027-01-02 00:00:00', $zone) ? 'open' : 'expired';
    }

    public static function eventIds(array $params): array
    {
        $input = trim($params['event_ids'] ?? '');
        if ($input === '' && ($params['mode'] ?? '') === 'preview') {
            return [];
        }
        if (!preg_match('/^[1-9][0-9]{0,9}(?:\s*,\s*[1-9][0-9]{0,9})*$/D', $input)) {
            throw new InvalidArgumentException('EVENT_IDS');
        }

        $ids = array_unique(array_map('intval', explode(',', $input)));
        if (count($ids) > 100 || max($ids) > 4294967295) {
            throw new InvalidArgumentException('EVENT_IDS');
        }

        return array_values($ids);
    }

    /** Serialize the exact value written to the Joomla TEXT column, including native options. */
    public static function serialize(array $params): string
    {
        $params['notifications'] = self::NOTIFICATIONS;
        $json = json_encode($params, JSON_THROW_ON_ERROR);
        if (strlen($json) > 65535) {
            throw new InvalidArgumentException('SIZE');
        }
        if (!in_array($params['mode'] ?? null, ['preview', 'dry_run'], true)) {
            throw new InvalidArgumentException('MODE');
        }
        self::eventIds($params);
        new Templates($params);

        return $json;
    }

    public static function finished(array $report): bool
    {
        return ($report['window'] ?? '') === 'expired' || ($report['complete'] ?? false) === true;
    }

    public static function run(array $params, DateTimeImmutable $now, DatabaseInterface $db): array
    {
        self::serialize($params);
        $templates = new Templates($params);
        if ($params['mode'] === 'preview') {
            $previews = $templates->previews();

            return ['mode' => 'preview', 'previews' => count($previews)];
        }

        $window = self::window($now);
        if ($window !== 'open') {
            return ['mode' => 'dry_run', 'window' => $window];
        }

        $selection = new Recipients($db);
        $result = $selection->collect(self::eventIds($params), $now);
        $summary = $result['counts'];
        $summary['messages'] = 0;
        $summary['cards'] = 0;
        foreach ($result['buyers'] as $buyer) {
            if ($templates->render($buyer['firstName'], $buyer['events']) !== null) {
                ++$summary['messages'];
                $summary['cards'] += count($buyer['events']);
            }
        }

        return ['mode' => 'dry_run', 'window' => 'open', 'complete' => true] + $summary;
    }
}
