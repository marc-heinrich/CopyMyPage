<?php
declare(strict_types=1);

use CopyMyPage\MailingCli\ApprovalFiles;
use CopyMyPage\MailingCli\Audit;
use CopyMyPage\MailingCli\Command;
use CopyMyPage\MailingCli\WebcronTarget;
use Joomla\Plugin\Task\CopyMyPage\Mailing\ApprovalDirectory;
use Joomla\Plugin\Task\CopyMyPage\Mailing\Campaign;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestApproval;

// Windows cannot reproduce POSIX permissions. Only this fixture substitutes the lstat mode and access result.
final class WindowsDirectory207 extends ApprovalDirectory
{
    public static array $overrides = [];
    public static bool $accessible = true;

    protected function readable(string $path): bool
    {
        return self::$accessible && is_readable($path);
    }

    protected function attributes(string $path): array|false
    {
        $stat = parent::attributes($path);
        if (!$stat) {
            return false;
        }
        $stat['mode'] = is_dir($path) ? 0040700 : 0100600;

        return array_replace($stat, self::$overrides[basename($path)] ?? []);
    }
}

function denied207(Closure $operation, string $reason): void
{
    try {
        $operation();
        check(false, 'Expected rejection ' . $reason);
    } catch (RuntimeException $error) {
        check($error->getMessage() === $reason, 'Unexpected rejection for ' . $reason);
    }
}

function runTable207(): void
{
    $schema = new ReflectionMethod(Audit::class, 'validRunTable');
    $keys = ['COLUMN_NAME', 'COLUMN_TYPE', 'IS_NULLABLE', 'COLUMN_KEY', 'COLLATION_NAME'];
    $columns = array_map(static fn(array $row): array => array_combine($keys, $row), [
        ['run_id', 'char(32)', 'NO', 'PRI', 'ascii_bin'],
        ['task_id', 'int unsigned', 'NO', '', null],
        ['status', "enum('reserved','accepted','expired')", 'NO', '', 'utf8mb4_general_ci'],
        ['created_at', 'datetime', 'NO', '', null],
        ['accepted_at', 'datetime', 'YES', '', null],
    ]);
    check($schema->invoke(null, 'InnoDB', $columns), 'MySQL run table');
    $columns[1]['COLUMN_TYPE'] = 'int(10) unsigned';
    check($schema->invoke(null, 'InnoDB', $columns), 'MariaDB run table with display width');
    check(!$schema->invoke(null, 'MyISAM', $columns), 'Reject non-transactional engine');
    foreach (['int', 'int(10)', 'bigint unsigned', 'int(9) unsigned', 'int(10) unsigned zerofill'] as $bad) {
        $invalid = $columns;
        $invalid[1]['COLUMN_TYPE'] = $bad;
        check(!$schema->invoke(null, 'InnoDB', $invalid), 'Reject task_id ' . $bad);
    }
    foreach ([[0, 'COLUMN_KEY', ''], [0, 'COLLATION_NAME', 'ascii_general_ci'], [1, 'IS_NULLABLE', 'YES'],
        [2, 'COLUMN_TYPE', "enum('accepted','reserved','expired')"], [4, 'IS_NULLABLE', 'NO']] as [$index, $key, $value]) {
        $invalid = $columns;
        $invalid[$index][$key] = $value;
        check(!$schema->invoke(null, 'InnoDB', $invalid), 'Reject changed column ' . $index . ' ' . $key);
    }
    check(!$schema->invoke(null, 'InnoDB', array_slice($columns, 0, 4)), 'Reject missing column');
    check(!$schema->invoke(null, 'InnoDB', array_reverse($columns)), 'Reject reordered columns');
    check(!$schema->invoke(null, 'InnoDB', [...$columns, $columns[4]]), 'Reject extra column');
    echo "PASS MySQL and MariaDB run table metadata\n";
}

function approval207(FixtureDb $db, int $id, array $test, DateTimeImmutable $time, string $home, array $sample): void
{
    $home = str_replace('\\', '/', $home);
    check(preg_match('~^C:/wamp/copymypage-test-runtime/cli/tmp/cmp207-approval-[0-9a-f]{32}$~Di', $home)
        && path207($home) === strtolower($home), 'Isolated approval tree');
    $cli = dirname(__DIR__, 2) . '/tools/copymypage-mailing/';
    foreach (['Command', 'Audit', 'ApprovalFiles', 'WebcronTarget'] as $name) {
        require $cli . $name . '.php';
    }
    runTable207();
    $tool = $home . '/private/copymypage-mailing';
    $web = $home . '/www';
    $root = $web . '/test-copymypage';
    $site = $home . '/public_html/test-copymypage';
    $cron = $home . '/private/copymypage-webcron';
    $file = $tool . '/' . ApprovalDirectory::FILE;
    $legacy = $web . '/' . ApprovalDirectory::FILE;
    $config = $cron . '/webcron.config.php';
    $secret = 'synthetic207Secret';
    $key = 'Synthetic207Key';
    $address = 'operator@example.invalid';
    $files = [$root . '/configuration.php', $cron . '/webcron.php', $config, $legacy, $file, $tool . '/.approval.lock',
        $cron . '/webcron.pause', $cron . '/webcron.pending', $tool . '/other'];
    $created = false;
    $mask = umask(0077);
    try {
        check(path207($site) === strtolower($root) && path207($tool) === strtolower($home . '/private/linked'), 'Junctions');
        denied207(static fn() => WindowsDirectory207::forCli($site, $tool), 'invalid_directory');
        check(rmdir($tool) && mkdir($tool), 'Replace fixture junction with private directory');
        $created = true;
        file_put_contents($root . '/configuration.php', '<?php // synthetic installation');
        file_put_contents($cron . '/webcron.php', '<?php throw new Exception("Wrapper must not run");');
        file_put_contents($legacy, 'legacy fixture');
        $directory = WindowsDirectory207::forCli($site, $tool);
        check($directory->root === $root && WindowsDirectory207::resolve($tool, $root)->read() === null
            && $directory->read() === null, 'Alias accepted and legacy ignored');
        denied207(static fn() => WindowsDirectory207::resolve('', $root), 'not_configured');
        denied207(static fn() => WindowsDirectory207::resolve($web, $root), 'invalid_directory');
        denied207(static fn() => WindowsDirectory207::resolve($tool, $web), 'invalid_directory');
        denied207(static fn() => WindowsDirectory207::forCli($web, $tool), 'invalid_installation');
        denied207(static fn() => WindowsDirectory207::forCli($site, $cron), 'tool_directory_mismatch');
        denied207(static fn() => WindowsDirectory207::resolve($tool . '/..', $root), 'invalid_directory');
        WindowsDirectory207::$accessible = false;
        denied207(static fn() => WindowsDirectory207::resolve($tool, $root), 'inaccessible_or_open_basedir');
        WindowsDirectory207::$accessible = true;
        foreach ([['mode' => 0040755], ['uid' => -1]] as $override) {
            WindowsDirectory207::$overrides = [basename($tool) => $override];
            denied207(static fn() => WindowsDirectory207::resolve($tool, $root), 'invalid_permissions_or_type');
        }
        WindowsDirectory207::$overrides = [];
        check(TestApproval::status($directory, $secret, $id, $test) === 'absent', 'Absent approval');
        file_put_contents($file, str_repeat('a', ApprovalDirectory::LIMIT + 1));
        denied207($directory->read(...), 'invalid_file');
        foreach ([['mode' => 0100644], ['mode' => 0120777], ['uid' => -1]] as $override) {
            WindowsDirectory207::$overrides = [ApprovalDirectory::FILE => $override];
            denied207($directory->read(...), 'invalid_permissions_or_type');
        }
        WindowsDirectory207::$overrides = [];
        check(link($file, $tool . '/other'), 'Hard link fixture');
        denied207($directory->read(...), 'invalid_permissions_or_type');
        unlink($tool . '/other');
        unlink($file);
        mkdir($file);
        denied207($directory->read(...), 'invalid_permissions_or_type');
        rmdir($file);
        echo "PASS private path, legacy exclusion, links, access and simulated POSIX metadata\n";

        $target = static fn(string $path, string $url, string $value): string =>
            "<?php return ['joomla_root'=>'$path','url'=>'$url','key'=>'$value','timeout'=>45,'requests'=>4];";
        $url = 'https://test.copymypage.de/index.php';
        $good = $target($site, $url, $key);
        $scheduler = ['webcron' => ['enabled' => 1, 'key' => $key], 'lazy_scheduler' => ['enabled' => 0]];
        $plugin = [TestApproval::PARAMETER => $tool];
        foreach ([
            ['plugin', 'task', 'copymypage', $plugin], ['plugin', 'system', 'copymypage', []],
            ['plugin', 'system', 'schedulerunner', []], ['plugin', 'system', 'tasknotification', []],
            ['component', '', 'com_scheduler', $scheduler],
        ] as [$type, $folder, $element, $values]) {
            $db->setQuery("INSERT INTO #__extensions (name,type,element,folder,client_id,enabled,params,custom_data,manifest_cache)
                VALUES ('$element','$type','$element','$folder',0,1," . $db->quote(json_encode($values)) . ",'','')")->execute();
        }
        $update = static fn(string $set) => $db->setQuery("UPDATE #__scheduler_tasks SET $set WHERE id=$id")->execute();
        $setParams = static fn(array $params) => $update('params=' . $db->quote(Campaign::serialize($params)));
        $update("state=0, locked=NULL, cli_exclusive=0, next_execution='2026-12-25 15:10:00',
            execution_rules='{\"rule-type\":\"interval-minutes\",\"interval-minutes\":\"5\"}',
            cron_rules='{\"type\":\"interval\",\"exp\":\"PT5M\"}'");
        $setParams($test);
        $audit = new Audit($db, $directory, $secret, $time);
        $status = static function () use ($audit, $id): array {
            $params = [];

            return $audit->status($id, $params);
        };
        $output = [];
        $answers = [];
        $prompt = static function (string $message, bool $private) use (&$answers): string {
            check($answers !== [] && $private === ($answers[0] === 'operator@example.invalid'), 'Prompt privacy');

            return array_shift($answers);
        };
        $command = new Command($directory, $audit, $secret, $prompt, static function (string $line) use (&$output): void {
            $output[] = $line;
        });
        $create = static fn() => $command->run('create', $id, '');
        $run = $test['test_run_id'];
        $revoke = static fn() => $command->run('revoke', $id, $run);
        $count = static fn() => (int) $db->setQuery('SELECT COUNT(*) FROM #__copymypage_mailing_test_runs')->loadResult();
        check($count() === 0 && $command->run('check', 0, '') === 1, 'Missing config');
        foreach ([$target($web, $url, $key), $target($site, 'http://test.copymypage.de/index.php', $key),
            $target($site, $url, 'wrong'), '<?php exit; ' . substr($good, 6), '<?php return getenv("CONFIG");'] as $bad) {
            file_put_contents($config, $bad);
            check($create() === 1 && !file_exists($file), 'Wrong or ambiguous Webcron');
        }
        file_put_contents($config, $good);
        foreach (['pause', 'pending'] as $marker) {
            $markerFile = $cron . '/webcron.' . $marker;
            file_put_contents($markerFile, 'marker');
            check($audit->check()[$marker] === 'present' && $create() === 1 && file_get_contents($markerFile) === 'marker',
                'Marker preserved');
            unlink($markerFile);
        }
        $relative = str_replace("'$site'", "__DIR__ . '/../../public_html/test-copymypage'", $good);
        file_put_contents($config, $relative);
        check($command->run('check', 0, '') === 0 && $audit->check()['run_table'] === 'valid', 'Installation checks');
        file_put_contents($config, $good);
        $db->setQuery("UPDATE #__extensions SET enabled=0 WHERE element='copymypage' AND folder='system'")->execute();
        check($create() === 1, 'Disabled system plugin');
        $db->setQuery("UPDATE #__extensions SET enabled=1 WHERE element='copymypage' AND folder='system'")->execute();
        $db->setQuery("UPDATE #__extensions SET params='{}' WHERE element='copymypage' AND folder='task'")->execute();
        check($create() === 1, 'Missing directory parameter');
        $db->setQuery('UPDATE #__extensions SET params=' . $db->quote(json_encode($plugin))
            . " WHERE element='copymypage' AND folder='task'")->execute();
        $db->setQuery('ALTER TABLE #__copymypage_mailing_test_runs DROP PRIMARY KEY')->execute();
        check($create() === 1 && $audit->check()['run_table'] === 'invalid', 'Missing unique protection');
        $db->setQuery('ALTER TABLE #__copymypage_mailing_test_runs ADD PRIMARY KEY (run_id)')->execute();
        check($command->run('status', $id + 1, '') === 1 && $command->run('create', $id + 1, '') === 1, 'Unknown task');
        foreach (['state=1', "locked='2026-12-25 15:00:00'", 'cli_exclusive=1', 'next_execution=NULL',
            "execution_rules='{\"rule-type\":\"manual\"}'", "type='other'"] as $change) {
            $update($change);
            check($create() === 1 && !file_exists($file), 'Blocked scheduler state');
            $update("state=0,locked=NULL,cli_exclusive=0,next_execution='2026-12-25 15:10:00',
                execution_rules='{\"rule-type\":\"interval-minutes\",\"interval-minutes\":\"5\"}',type='copymypage.event_mailing'");
        }
        $stored = Campaign::serialize($test);
        foreach (array_keys(Campaign::NOTIFICATIONS) as $name) {
            $invalid = json_decode($stored, true);
            $invalid['notifications'][$name] = 1;
            $update('params=' . $db->quote(json_encode($invalid)));
            check($create() === 1, 'Native notifications rejected');
        }
        $update('params=' . $db->quote($stored . ' '));
        check($create() === 1, 'Noncanonical parameters');
        $setParams(array_replace($test, ['mode' => 'test_preflight']));
        check($create() === 1 && $status()['mode'] === 'test_preflight' && $status()['selection'] === 'planned=1',
            'Preflight selection without authorization');
        $setParams(array_replace($test, ['booking_ids' => '1']));
        check($create() === 1 && $status()['selection'] === 'rejected', 'Missing sandbox proof');
        $setParams($test);
        $expired = new Audit($db, $directory, $secret, $time->modify('+2 hours'));
        $early = new Audit($db, $directory, $secret, $time->modify('-1 hour'));
        $params = [];
        check($expired->status($id, $params)['creation'] === 'blocked' && $early->status($id, $params)['creation'] === 'allowed',
            'Expired and future windows');
        $update("next_execution='2026-12-25 16:10:00'");
        check($status()['next_execution'] === 'expired' && $command->run('status', $id, '') === 0
            && str_contains(implode("\n", $output), 'außerhalb'), 'Warning for outside window');
        $update("next_execution='2026-12-25 15:10:00'");
        echo "PASS Webcron, markers, plugin settings, schema, scheduling, window and sandbox conditions\n";

        foreach ([['create', '/home/public_html/test-copymypage', '0'], ['status', '/home/public_html/test-copymypage', '01'],
            ['create', '/home/public_html/test-copymypage', '1', $address], ['revoke', '/home/public_html/test-copymypage', '1', 'x'],
            ['check', '/home/public_html'], ['new-id', '1']] as $args) {
            denied207(static fn() => Command::arguments($args), 'invalid_arguments');
        }
        check(Command::arguments(['create', '/home/public_html/test-copymypage', '12'])[2] === 12, 'Valid command');
        $answers = [$address, 'NO'];
        denied207($create, 'cancelled');
        check(!file_exists($file), 'No file after declined confirmation');
        $changed = new Command($directory, $audit, $secret, static function (string $prompt, bool $private) use ($address, $update): string {
            if ($private) {
                return $address;
            }
            $update('state=1');

            return 'CREATE';
        }, static function (string $line): void {});
        denied207(static fn() => $changed->run('create', $id, ''), 'conditions_changed');
        check(!file_exists($file), 'Recheck after interactive confirmation');
        $update('state=0');
        $answers = [$address, 'CREATE'];
        $filesApi = new ApprovalFiles($directory);
        $filesApi->locked(static function () use ($create): void {
            denied207($create, 'lock_unavailable');
        });
        check(!file_exists($file), 'Competing writer blocked');
        $answers = [$address, 'CREATE'];
        check($create() === 0 && $answers === [] && $count() === 0, 'Created once without reservation');
        $saved = $directory->read();
        $report = $status();
        check($report['approval'] === 'valid' && $report['selection'] === 'planned=1' && $report['run'] === 'unused'
            && $report['smtp'] === 'not_accepted' && $report['creation'] === 'blocked'
            && TestApproval::verify($saved, $root, $secret, $id, $test) === $address, 'Verified six-field approval');
        check($create() === 1 && $directory->read() === $saved, 'Never overwrite');
        $sample['test_run_id'] = $run;
        $setParams($sample);
        check($status()['selection'] === 'planned=1' && $status()['approval'] === 'mismatch' && $count() === 0,
            'CLI recognizes sample and rejects booking approval');
        $setParams($test);
        $update('state=1');
        check($status()['task'] === 'active' && $status()['approval'] === 'valid' && $create() === 1, 'Active task');
        $update('state=0');
        $setParams(array_replace($test, ['booking_ids' => '110']));
        check($status()['approval'] === 'mismatch' && TestApproval::verify($saved, $root, $secret, $id,
            array_replace($test, ['booking_ids' => '110'])) === null, 'Stale parameters');
        denied207(static fn() => $command->run('revoke', $id + 1, $run), 'approval_mismatch');
        denied207(static fn() => $command->run('revoke', $id, str_repeat('b', 32)), 'approval_mismatch');
        $answers = ['NO'];
        denied207($revoke, 'cancelled');
        $newer = array_replace($saved, ['run_id' => str_repeat('f', 32)]);
        file_put_contents($file, json_encode($newer));
        denied207(static fn() => $filesApi->revoke($saved), 'approval_changed');
        check($directory->read() === $newer, 'Newer approval preserved');
        file_put_contents($file, json_encode($saved));
        $answers = ['REVOKE'];
        file_put_contents($config, $target($web, $url, $key));
        check($revoke() === 0 && !file_exists($file) && $count() === 0, 'Revoke after parameter and Webcron change');
        file_put_contents($config, $good);
        $setParams($sample);
        check($status()['creation'] === 'allowed' && $status()['selection'] === 'planned=1', 'CLI sample preflight');
        $answers = [$address, 'CREATE'];
        check($create() === 0 && $status()['approval'] === 'valid' && $count() === 0, 'CLI sample approval');
        $setParams(array_replace($sample, ['event_ids' => '202']));
        check($status()['approval'] === 'mismatch', 'Changed sample event invalidates approval');
        $setParams($test);
        check($status()['approval'] === 'mismatch', 'Changed source invalidates sample approval');
        $answers = ['REVOKE'];
        check($revoke() === 0 && $count() === 0, 'Revoke sample approval without reservation');
        foreach (['reserved', 'expired', 'accepted'] as $state) {
            $db->setQuery("INSERT INTO #__copymypage_mailing_test_runs (run_id,task_id,status,created_at)
                VALUES ('$run',$id,'$state',UTC_TIMESTAMP())")->execute();
            $report = $status();
            check($report['run'] === $state && $create() === 1 && $count() === 1, 'Used run ' . $state);
            check($report['smtp'] === ['reserved' => 'uncertain', 'expired' => 'not_accepted',
                'accepted' => 'accepted'][$state], 'Handoff distinction');
            if ($state === 'reserved') {
                file_put_contents($file, json_encode($saved));
                $answers = ['REVOKE'];
                check($revoke() === 0 && $status()['run'] === 'reserved', 'Revoke preserves reservation');
            }
            $db->setQuery("DELETE FROM #__copymypage_mailing_test_runs WHERE run_id='$run'")->execute();
        }
        check($count() === 0 && file_get_contents($legacy) === 'legacy fixture', 'No legacy use or reservation');
        foreach ([$secret, $key, $address, $root, $tool, $stored, $saved['signature'], $run, 'sandbox@example.invalid'] as $private) {
            check(!str_contains(implode("\n", $output), $private), 'Anonymous CLI diagnostics');
        }
        echo "PASS private prompts, exclusive creation, verification, changed parameters, revoke, used IDs and redaction\n";
    } finally {
        umask($mask);
        if ($created) {
            foreach ($files as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            rmdir($tool);
        }
    }
}
