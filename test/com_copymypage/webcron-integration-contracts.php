<?php
declare(strict_types=1);

use Joomla\Component\CopyMyPage\Site\Service\IntegrationSourceProfiles as Sources;

if (PHP_SAPI !== 'cli') {
    exit(2);
}
$inputs = getopt('', ['runner:', 'joomla-620:', 'joomla-621:', 'joomla-622:', 'dpcalendar-1100:']);
foreach (['runner','joomla-620','joomla-621','joomla-622','dpcalendar-1100'] as $name) {
    $paths[$name] = realpath($inputs[$name] ?? '__missing__');
    if ($paths[$name] === false) {
        throw new RuntimeException("Supply an existing --$name path.");
    }
}
require $paths['runner'];
$count = 0;
function verify(bool $condition, string $test): void
{
    global $count;
    if (!$condition) {
        throw new RuntimeException($test);
    }
    ++$count;
    echo "PASS $test", PHP_EOL;
}
function task(string $type, bool $mail = false): array
{
    return ['type'=>$type,'runnable'=>true,'uses_notification_mail'=>$mail];
}
/** The selected source copy contains neither configuration files nor data. */
function fixtureCopy(string $from, string $to, string $file): void
{
    $destination = "$to/$file";
    if (!is_dir(dirname($destination))) {
        mkdir(dirname($destination), 0700, true);
    }
    if (!copy("$from/$file", $destination)) {
        throw new RuntimeException('Fixture copy failed.');
    }
}
$tasks = [1=>task('session.gc'), 2=>task(CMP_CARTS), 3=>task(CMP_NATIVE), 4=>task(CMP_PAYMENT), 5=>task('update.notification')];
foreach (['joomla-620'=>'6.2.0','joomla-621'=>'6.2.1','joomla-622'=>'6.2.2'] as $input => $version) {
    $result = compatibilityInventory($paths[$input], $tasks);
    verify($result['state'] === 'healthy' && $result['available_task_ids'] === [1,2,3,4,5]
        && $result['versions']['joomla'] === $version && $result['versions']['dpcalendar'] === '10.12.4',
        "all selected contracts on installed Joomla $version / DPCalendar 10.12.4");
}
$result = compatibilityInventory($paths['dpcalendar-1100'], $tasks);
verify($result['state'] === 'degraded' && $result['available_task_ids'] === [1,2,5]
    && isset($result['blocked_tasks'][3], $result['blocked_tasks'][4]), 'DPCalendar 11 leaves independent tasks available');

$source = $paths['joomla-622'];
$registry = json_decode(file_get_contents(dirname($paths['runner']).'/source-profiles.json'), true, 16, JSON_THROW_ON_ERROR);
$siteRegistry = json_decode(file_get_contents("$source/".CMP_SITE_REGISTRY), true, 16, JSON_THROW_ON_ERROR);
$files = [CMP_JOOMLA_MANIFEST, CMP_DPCALENDAR_MANIFEST, CMP_SITE_REGISTRY];
foreach ($registry + $siteRegistry as $profiles) {
    $files = array_merge($files, array_keys($profiles[0]));
}
$schema = latestCoreSchema($source);
$files[] = 'administrator/components/com_admin/sql/updates/mysql/'.$schema.'.sql';
$temp = realpath(sys_get_temp_dir()).'/cmp-compatibility-'.bin2hex(random_bytes(8));
mkdir($temp, 0700);
try {
    foreach (array_unique($files) as $file) {
        fixtureCopy($source, $temp, $file);
    }

    $manifest = "$temp/".CMP_JOOMLA_MANIFEST;
    file_put_contents($manifest, '<extension><version>6.2.77</version></extension>');
    $recorded = ['joomla'=>['version'=>'6.2.77','schema'=>$schema],'dpcalendar'=>['version'=>'10.12.4']];
    verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'healthy', 'identical profiles accepted on a later patch version');
    $changes = compatibilityInventory($temp, $tasks, $recorded);
    verify($changes['available_task_ids'] === [1,2,3,4,5], 'identical qualified tuples select all expected routines');
    $recorded['joomla']['version'] = '6.2.2';
    verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'blocked', 'manifest and registered Joomla version must agree');
    $recorded['joomla']['version'] = '6.2.77';
    $recorded['joomla']['schema'] = '6.2.0-2026-07-21';
    verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'blocked', 'incomplete SQL migration blocks all');
    $recorded['joomla']['schema'] = $schema;
    file_put_contents($temp.'/.cmp-update-in-progress', 'fixture');
    verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'maintenance', 'active update marker blocks the queue');
    unlink($temp.'/.cmp-update-in-progress');
    verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'healthy', 'completed compatible update resumes');

    $scheduler = 'administrator/components/com_scheduler/src/Task/Task.php';
    $file = "$temp/$scheduler";
    $content = file_get_contents($file);
    file_put_contents($file, preg_replace('/^<\?php/', "<?php\n/* ordinary comment */\n", $content, 1));
    verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'healthy', 'ordinary comment and formatting are ignored');
    file_put_contents($temp.'/unrelated.php', '<?php function unrelated() { return false; }');
    verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'healthy', 'unrelated changes are ignored');
    verify(Sources::fingerprint('<?php echo "a b";') !== Sources::fingerprint('<?php echo "ab";'), 'literal whitespace is significant');
    verify(Sources::fingerprint('<?php echo __LINE__;') !== Sources::fingerprint("<?php\n echo __LINE__;"), 'line-sensitive PHP retains exact bytes');
    verify(Sources::fingerprint('<?php /** metadata */ function a(){}') !== Sources::fingerprint('<?php /** changed */ function a(){}'), 'reflectable documentation is significant');

    file_put_contents($file, '<?php final class Task { public function releaseLock(): bool { return true; } }');
    $result = compatibilityInventory($temp, $tasks, $recorded);
    verify($result['state'] === 'blocked' && $result['available_task_ids'] === [] && $result['global'][0]['file'] === $scheduler,
        'semantic scheduler change blocks every task with a precise diagnostic');
    fixtureCopy($source, $temp, $scheduler);

    $mail = 'libraries/src/Mail/MailTemplate.php';
    fixtureCopy($paths['joomla-620'], $temp, $mail);
    $withNotifications = $tasks + [6=>task('session.gc', true),7=>task('unknown-secret-type')];
    $result = compatibilityInventory($temp, $withNotifications, $recorded);
    verify($result['state'] === 'degraded' && $result['available_task_ids'] === [1,2,3],
        'mixed mail pair blocks payment, mail task and task with native notifications only');
    verify($result['blocked_tasks'][7][0]['invariant'] === 'unapproved_task'
        && !str_contains(json_encode($result, JSON_THROW_ON_ERROR), 'unknown-secret-type'), 'unknown routine is excluded without logging its name');
    fixtureCopy($source, $temp, $mail);

    $deletion = 'administrator/components/com_dpcalendar/src/Model/TicketModel.php';
    file_put_contents("$temp/$deletion", '<?php class TicketModel { public function delete(&$ids) { return true; } }');
    $result = compatibilityInventory($temp, $tasks, $recorded);
    verify($result['available_task_ids'] === [1,2,4,5] && isset($result['blocked_tasks'][3]), 'unqualified deletion only removes its dependent task');
    fixtureCopy($source, $temp, $deletion);

    $pending = $temp.'/pending-request.json';
    $now = strtotime('2026-12-01T00:00:00Z');
    $row = ['id'=>1,'type'=>'session.gc','state'=>1,'cli_exclusive'=>0,'created_by'=>1,
        'params'=>'{}','execution_rules'=>'{}','cron_rules'=>'{}','locked'=>null,
        'last_execution'=>null,'next_execution'=>'2026-11-30 00:00:00','last_exit_code'=>0,'times_executed'=>0,'times_failed'=>0];
    $cleanupRow = array_replace($row, ['type'=>CMP_NATIVE]);
    $approved = taskInventory([$cleanupRow], $now, false)['tasks'][1]['definition_hash'];
    $cleanupRow['params'] = '{"deletions_states":[1]}';
    $rejectedDefinition = false;
    try {
        taskInventory([$cleanupRow], $now, false, null, ['enabled'=>true,'approved_definition_sha256'=>$approved]);
    } catch (RuntimeException $error) {
        $rejectedDefinition = $error->getMessage() === 'cleanup_policy';
    }
    verify($rejectedDefinition, 'modified native deletion definition cannot dispatch');
    $initial = taskInventory([$row], $now, false) + ['site_offline'=>false,'max_log'=>0];
    $initial['compatibility'] = compatibilityInventory($temp, $withNotifications, $recorded);
    $attempts = 0;
    $emit = static function(array $event): void {};
    $run = static function(array $state, string $outcome) use ($pending, $emit, &$attempts): int {
        $snapshot = static function() use (&$state): array { return $state; };
        $send = static function(int $id) use (&$state, &$attempts, $outcome): void {
            ++$attempts;
            if ($outcome === 'timeout') checkResponse(28, '000', '');
            $task =& $state['tasks'][$id];
            ++$task['times_executed'];
            $task['last_execution'] = gmdate('Y-m-d H:i:s', $state['now']);
            $task['next_execution'] = '2026-12-02 00:00:00';
            $state['logs'] = [['id'=>1,'jobid'=>$id,'exitcode'=>0,'lastdate'=>$task['last_execution'],'duration'=>0]];
            $state['max_log'] = 1;
            $state['due'] = [];
            if ($outcome === 'changed') {
                $state['compatibility']['generations'][$id] = str_repeat('0',64);
            }
        };
        return runCycle($snapshot, $send, $emit, static fn()=>0.0, static function(int $id): void {},
            0, 210, 6, ['general'=>45,'payment'=>90], static fn()=>pendingExists($pending),
            static fn($s,$id)=>recordPending($pending,$s,$id),
            // Windows fixtures use unlink, as Linux enforces the private file mode at this boundary.
            static fn()=>PHP_OS_FAMILY === 'Windows' ? unlink($pending) : completePending($pending));
    };
    verify($run($initial, 'ok') === 24 && $attempts === 1 && !is_file($pending), 'degraded cycle attempts known independent task once');
    verify($run($initial, 'timeout') === 22 && $attempts === 2 && is_file($pending), 'unclear HTTP result remains pending');
    $evidence = file_get_contents($pending);
    verify($run($initial, 'ok') === 22 && $attempts === 2 && file_get_contents($pending) === $evidence, 'pending bytes and no repeat through partial operation');
    unlink($pending);
    verify($run($initial, 'changed') === 22 && is_file($pending), 'update during task preserves pending even with otherwise valid history');
    unlink($pending);

    opsStart($temp,'partial-cycle');
    opsEvent($temp,['utc'=>gmdate('c'),'run'=>'partial-cycle','event'=>'cycle_end','result'=>'degraded','exit'=>24,
        'compatibility'=>'degraded','general_errors'=>0,'remaining_due'=>0]);
    opsFinish($temp,'partial-cycle','degraded',24,true,1);
    $health = opsHealth($temp);
    verify(!$health['healthy'] && $health['reason'] === 'degraded' && $health['last_transition']['to'] === 'degraded',
        'monitor records persistent partial operation as unhealthy');
    verify(opsHealth($temp, time() + 86400)['reason'] === 'missing_runs', 'independent health read detects no subsequent runs');
} finally {
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($entries as $entry) {
        $entry->isDir() && !$entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($temp);
}
echo "RESULT update contracts: $count checks", PHP_EOL;
