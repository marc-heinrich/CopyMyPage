<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Component\Scheduler\Administrator\Task\Task;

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

        return self::ids($input, 'EVENT_IDS');
    }

    private static function ids(string $input, string $reason): array
    {
        if (!preg_match('/^[1-9][0-9]{0,9}(?:\s*,\s*[1-9][0-9]{0,9})*$/D', $input)) {
            throw new InvalidArgumentException($reason);
        }

        $ids = array_unique(array_map('intval', explode(',', $input)));
        if (count($ids) > 100 || max($ids) > 4294967295) {
            throw new InvalidArgumentException($reason);
        }

        return array_values($ids);
    }

    public static function bookingIds(array $params): array
    {
        return self::ids(trim($params['booking_ids'] ?? ''), 'BOOKING_IDS');
    }

    public static function testWindow(array $params, DateTimeImmutable $now): string
    {
        $zone = new DateTimeZone(self::ZONE);
        $dates = [];
        foreach (['test_start', 'test_end'] as $name) {
            $value = $params[$name] ?? '';
            $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d H:i', $value, $zone) : false;
            if (!$date || $date->format('Y-m-d H:i') !== $value) {
                throw new InvalidArgumentException('TEST_WINDOW');
            }
            $dates[] = $date;
        }
        if ($dates[0] >= $dates[1]) {
            throw new InvalidArgumentException('TEST_WINDOW');
        }
        if ($now < $dates[0]) {
            return 'early';
        }

        return $now < $dates[1] ? 'open' : 'expired';
    }

    /** Serialize the exact value written to the Joomla TEXT column, including native options. */
    public static function serialize(array $params): string
    {
        $params['notifications'] = self::NOTIFICATIONS;
        $json = json_encode($params, JSON_THROW_ON_ERROR);
        if (strlen($json) > 65535) {
            throw new InvalidArgumentException('SIZE');
        }
        if (!in_array($params['mode'] ?? null, ['preview', 'dry_run', 'test_preflight', 'test_send'], true)) {
            throw new InvalidArgumentException('MODE');
        }
        self::eventIds($params);
        if (in_array($params['mode'], ['test_preflight', 'test_send'], true)) {
            self::bookingIds($params);
            self::testWindow($params, new DateTimeImmutable('now'));
            if ($params['mode'] === 'test_send' && (!is_string($params['test_run_id'] ?? null)
                || !preg_match('/^[a-f0-9]{32}$/D', $params['test_run_id']))) {
                throw new InvalidArgumentException('RUN_ID');
            }
        }
        new Templates($params);

        return $json;
    }

    public static function finished(array $report): bool
    {
        return ($report['window'] ?? '') === 'expired' || ($report['complete'] ?? false) === true;
    }

    public static function finishTask(DatabaseInterface $db, Task $task, array $report): void
    {
        if ($report['mode'] === 'test_preflight' || !self::finished($report)
            || $task->get('type') !== self::TYPE || (int) $task->get('state') !== Task::STATE_ENABLED
            || $task->get('locked') === null
        ) {
            return;
        }

        $id = (int) $task->get('id');
        $lock = $task->get('locked');
        $query = $db->createQuery()->update('#__scheduler_tasks')->set('state = 0')
            ->where('id = :id')->bind(':id', $id, ParameterType::INTEGER)
            ->where('type = ' . $db->quote(self::TYPE))
            ->where('locked = :lock')->bind(':lock', $lock);
        $db->setQuery($query)->execute();
        if ($db->getAffectedRows() !== 1) {
            throw new \RuntimeException('Task lock changed.');
        }
    }

    public static function run(array $params, DateTimeImmutable $now, DatabaseInterface $db): array
    {
        self::serialize($params);
        $templates = new Templates($params);
        if ($params['mode'] === 'preview') {
            $previews = $templates->previews();

            return ['mode' => 'preview', 'previews' => count($previews)];
        }

        if (in_array($params['mode'], ['test_preflight', 'test_send'], true)) {
            return (new TestRun($db))->preflight($params, $now);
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
