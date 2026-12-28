<?php
declare(strict_types=1);

namespace CopyMyPage\MailingCli;

use DateTimeImmutable;
use DateTimeZone;
use Joomla\Database\DatabaseInterface;
use Joomla\Plugin\Task\CopyMyPage\Mailing\ApprovalDirectory;
use Joomla\Plugin\Task\CopyMyPage\Mailing\Campaign;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestApproval;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestRun;
use RuntimeException;

final class Audit
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ApprovalDirectory $directory,
        private readonly string $secret,
        private readonly ?DateTimeImmutable $now = null
    ) {
    }

    public function check(): array
    {
        $rows = $this->db->setQuery("SELECT type, folder, element, enabled, params FROM #__extensions
            WHERE (type='component' AND element='com_scheduler')
            OR (type='plugin' AND folder='task' AND element='copymypage')
            OR (type='plugin' AND folder='system' AND element IN ('copymypage','schedulerunner','tasknotification'))")
            ->loadAssocList();
        $extensions = [];
        foreach ($rows as $row) {
            $name = $row['folder'] . '/' . $row['element'];
            if (isset($extensions[$name])) {
                throw new RuntimeException('ambiguous_extension');
            }
            $extensions[$name] = $row;
        }
        $result = ['installation' => 'matched', 'modules' => 'available', 'directory' => 'accessible'];
        foreach (['task/copymypage' => 'task_plugin', 'system/copymypage' => 'system_plugin',
            'system/schedulerunner' => 'schedulerunner', 'system/tasknotification' => 'tasknotification',
            '/com_scheduler' => 'scheduler'] as $name => $label) {
            $result[$label] = (int) ($extensions[$name]['enabled'] ?? 0) === 1 ? 'enabled' : 'missing_or_disabled';
        }
        $plugin = json_decode($extensions['task/copymypage']['params'] ?? '', true);
        $result['plugin_directory'] = ($plugin[TestApproval::PARAMETER] ?? null) === $this->directory->path
            ? 'matched' : 'missing_or_mismatch';
        $scheduler = json_decode($extensions['/com_scheduler']['params'] ?? '', true);
        $result['scheduler_mode'] = in_array($scheduler['webcron']['enabled'] ?? null, [1, '1', true], true)
            && in_array($scheduler['lazy_scheduler']['enabled'] ?? null, [0, '0', false], true) ? 'webcron' : 'invalid';
        $result['run_table'] = $this->validTable() ? 'valid' : 'invalid';
        $result += WebcronTarget::inspect($this->directory, $scheduler ?? []);
        $result['check'] = in_array('missing_or_disabled', $result, true)
            || $result['plugin_directory'] !== 'matched' || $result['scheduler_mode'] !== 'webcron'
            || $result['run_table'] !== 'valid' || $result['webcron_target'] !== 'matched'
            || $result['pause'] !== 'absent' || $result['pending'] !== 'absent' ? 'blocked' : 'ok';

        return $result;
    }

    public function configuredDirectory(): bool
    {
        $rows = $this->db->setQuery("SELECT params FROM #__extensions
            WHERE type='plugin' AND folder='task' AND element='copymypage'")->loadAssocList();
        $params = json_decode($rows[0]['params'] ?? '', true);

        return count($rows) === 1 && ($params[TestApproval::PARAMETER] ?? null) === $this->directory->path;
    }

    private function validTable(): bool
    {
        $table = $this->db->quote($this->db->getPrefix() . 'copymypage_mailing_test_runs');
        $condition = ' WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=' . $table;
        $engine = $this->db->setQuery('SELECT ENGINE FROM information_schema.TABLES' . $condition)->loadResult();
        $columns = $this->db->setQuery('SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, COLLATION_NAME
            FROM information_schema.COLUMNS' . $condition . ' ORDER BY ORDINAL_POSITION')->loadAssocList();

        return self::validRunTable($engine, $columns);
    }

    private static function validRunTable(mixed $engine, array $columns): bool
    {
        foreach ($columns as &$column) {
            // MariaDB can include the default display width for INT UNSIGNED.
            if ($column['COLUMN_NAME'] === 'task_id' && $column['COLUMN_TYPE'] === 'int(10) unsigned') {
                $column['COLUMN_TYPE'] = 'int unsigned';
            }
            if ($column['COLUMN_NAME'] === 'status') {
                $column['COLLATION_NAME'] = null;
            }
        }
        unset($column);
        $expected = [
            ['run_id', 'char(32)', 'NO', 'PRI', 'ascii_bin'],
            ['task_id', 'int unsigned', 'NO', '', null],
            ['status', "enum('reserved','accepted','expired')", 'NO', '', null],
            ['created_at', 'datetime', 'NO', '', null],
            ['accepted_at', 'datetime', 'YES', '', null],
        ];

        return $engine === 'InnoDB' && array_map('array_values', $columns) === $expected;
    }

    /** Return only anonymous diagnostics. The parameters stay in memory for the signature. */
    public function status(int $id, array &$params): array
    {
        $params = [];
        $report = $this->check();
        $report['creation'] = 'blocked';
        $task = $this->db->setQuery('SELECT type, state, locked, cli_exclusive, execution_rules, cron_rules,
            next_execution, params FROM #__scheduler_tasks WHERE id=' . $id)->loadAssoc();
        if (!$task || $task['type'] !== Campaign::TYPE) {
            $report['task'] = $task ? 'wrong_type' : 'missing';

            return $report;
        }
        $report['task'] = match ((int) $task['state']) {
            0 => 'disabled', 1 => 'active', default => 'invalid',
        };
        $report['lock'] = $task['locked'] === null ? 'absent' : 'present';
        $report['schedule'] = $this->scheduled($task) ? 'regular' : 'invalid';
        $decoded = json_decode($task['params'], true);
        $params = is_array($decoded) ? $decoded : [];
        $report['mode'] = match ($params['mode'] ?? null) {
            'test_send' => 'test_send', 'test_preflight' => 'test_preflight', default => 'other',
        };
        $report['notifications'] = ($params['notifications'] ?? null) === Campaign::NOTIFICATIONS ? 'off' : 'invalid';
        try {
            $valid = $report['mode'] !== 'other' && Campaign::serialize($params) === $task['params'];
        } catch (\Throwable) {
            $valid = false;
        }
        $report['parameters'] = $valid ? 'valid' : 'invalid';
        if (!$valid) {
            return $report;
        }
        $now = $this->now ?? new DateTimeImmutable('now');
        $report['window'] = Campaign::testWindow($params, $now);
        $next = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $task['next_execution'] ?? '', new DateTimeZone('UTC'));
        $report['next_execution'] = $next && $next->format('Y-m-d H:i:s') === $task['next_execution']
            ? Campaign::testWindow($params, $next) : 'invalid';
        $run = new TestRun($this->db);
        $report['run'] = $report['mode'] === 'test_preflight' ? 'not_applicable'
            : ($report['run_table'] === 'valid' ? ($run->status($params['test_run_id']) ?? 'unused') : 'unknown');
        $report['smtp'] = match ($report['run']) {
            'accepted' => 'accepted', 'reserved', 'unknown' => 'uncertain', default => 'not_accepted',
        };
        $report['approval'] = TestApproval::status($this->directory, $this->secret, $id, $params);
        $report['selection'] = $run->preflight($params, $now)['planned'] === 1 ? 'planned=1' : 'rejected';
        if ($report['check'] === 'ok' && $report['mode'] === 'test_send' && $report['task'] === 'disabled'
            && $report['lock'] === 'absent'
            && $report['schedule'] === 'regular' && $report['window'] !== 'expired'
            && $report['next_execution'] !== 'invalid' && $report['run'] === 'unused'
            && $report['approval'] === 'absent' && $report['selection'] === 'planned=1'
        ) {
            $report['creation'] = 'allowed';
        }

        return $report;
    }

    private function scheduled(array $task): bool
    {
        $rules = json_decode($task['execution_rules'] ?? '', true);
        $cron = json_decode($task['cron_rules'] ?? '', true);
        $type = $rules['rule-type'] ?? null;
        if ((int) $task['cli_exclusive'] !== 0 || !is_string($type) || !is_string($cron['exp'] ?? null)) {
            return false;
        }
        if ($type === 'cron-expression') {
            return ($cron['type'] ?? null) === $type && is_array($rules[$type] ?? null)
                && preg_match('/^[0-9*,\/-]+(?: [0-9*,\/-]+){4}$/D', $cron['exp']) === 1;
        }
        $formats = ['interval-minutes' => 'PT%dM', 'interval-hours' => 'PT%dH',
            'interval-days' => 'P%dD', 'interval-months' => 'P%dM'];
        $interval = $rules[$type] ?? null;

        return isset($formats[$type]) && (is_int($interval) || is_string($interval))
            && preg_match('/^[1-9][0-9]{0,5}$/D', (string) $interval)
            && ($cron['type'] ?? null) === 'interval' && $cron['exp'] === sprintf($formats[$type], $interval);
    }
}
