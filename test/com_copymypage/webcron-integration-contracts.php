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
$files = [CMP_JOOMLA_MANIFEST, CMP_DPCALENDAR_MANIFEST, CMP_SITE_REGISTRY, CMP_SITE_INTEGRITY, ...Sources::SITE_FILES];
foreach ($registry['contracts'] + $siteRegistry['contracts'] as $profiles) {
    $files = array_merge($files, array_keys($profiles[0]));
}
$schema = latestCoreSchema($source);
$files[] = 'administrator/components/com_admin/sql/updates/mysql/'.$schema.'.sql';
$tempRoot = realpath(sys_get_temp_dir());
if ($tempRoot === false || !str_starts_with(strtolower(str_replace('\\', '/', $tempRoot).'/'), 'c:/wamp/www/joomla6_test/tmp/')) {
    throw new RuntimeException('Use the isolated Joomla lab temp directory.');
}
$temp = $tempRoot.'/cmp-compatibility-'.bin2hex(random_bytes(8));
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


    // Exercise the same parser and admission decision for each required group and file.
    $private = $temp . '/private';
    mkdir($private, 0700);
    $privateCatalog = $private . '/source-profiles.json';
    $json = static fn(array $data): string => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    foreach (['source-profiles.json'=>[$registry,$privateCatalog,$private],
        CMP_SITE_REGISTRY=>[$siteRegistry,"$temp/".CMP_SITE_REGISTRY,null]] as $catalogPath => [$document,$file,$registryRoot]) {
        $probe = array_key_first($document['contracts']);
        $reject = static function(string $body, string $test) use ($temp,$file,$catalogPath,$probe,$registryRoot): void {
            file_put_contents($file, $body);
            $result = Sources::inspect($temp, $catalogPath, $probe, $registryRoot);
            verify($result['issue'] !== null && $result['count'] === 0, $test);
        };
        foreach ($document['contracts'] as $name => $tuples) {
            $incomplete = $document;
            unset($incomplete['contracts'][$name]);
            $reject($json($incomplete), "required group $name cannot be omitted");
            foreach (array_keys($tuples[0]) as $path) {
                $incomplete = $document;
                foreach ($incomplete['contracts'][$name] as &$tuple) {
                    unset($tuple[$path]);
                }
                unset($tuple);
                $reject($json($incomplete), "required tuple member $name / $path cannot be omitted");
            }
        }
        $reject($json($document['contracts']), "legacy catalog fails structural generation for $catalogPath");
        $reject(substr($json($document), 0, -4), "partial catalog rejected for $catalogPath");
        $reject('', "empty catalog rejected for $catalogPath");
        $reject(preg_replace('/^\{"schema":2,/', '{"schem\u0061":1,"schema":2,', $json($document)),
            "escaped duplicate JSON key in $catalogPath");
        $incomplete = $document;
        $incomplete['contracts'][$probe] = [];
        $reject($json($incomplete), "empty profile set in $catalogPath");
        $incomplete['contracts'][$probe] = [(object) []];
        $reject($json($incomplete), "empty profile tuple in $catalogPath");
        $incomplete['contracts'][$probe] = [$document['contracts'][$probe][0],$document['contracts'][$probe][0]];
        $reject($json($incomplete), "duplicate tuple in $catalogPath");
        $incomplete = $document;
        $incomplete['contracts'][$probe][0]['./alias.php'] = str_repeat('a',64);
        $reject($json($incomplete), "unknown and ambiguous path in $catalogPath");
        $incomplete = $document;
        $member = array_key_first($document['contracts'][$probe][0]);
        $incomplete['contracts'][$probe][0][$member] = false;
        $reject($json($incomplete), "wrong hash type in $catalogPath");
        $incomplete['contracts'][$probe][0][$member] = str_repeat('x',64);
        $reject($json($incomplete), "invalid hash alphabet in $catalogPath");
        file_put_contents($file, $json($document));
        verify(Sources::inspect($temp, $catalogPath, $probe, $registryRoot)['issue'] === null,
            "complete $catalogPath requalifies without code changes");
    }

    $siteManifest = "$temp/".CMP_SITE_INTEGRITY;
    $siteCatalog = "$temp/".CMP_SITE_REGISTRY;
    $manifestBytes = file_get_contents($siteManifest);
    $catalogBytes = file_get_contents($siteCatalog);
    foreach ([$siteCatalog=>$catalogBytes,$siteManifest=>$manifestBytes] as $file=>$bytes) {
        unlink($file);
        $result = compatibilityInventory($temp, $tasks, $recorded);
        verify($result['state'] === 'blocked' && !$result['available_task_ids'],
            "missing deployment data blocks all dispatch: ".basename($file));
        file_put_contents($file, substr($bytes, 0, -5));
        verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'blocked',
            "partially copied deployment data blocks all dispatch: ".basename($file));
        file_put_contents($file, $bytes);
    }

    $revised = $siteRegistry;
    $revised['contracts']['native_payment'][] = array_replace($siteRegistry['contracts']['native_payment'][0],
        ['components/com_dpcalendar/src/Controller/BookingController.php'=>str_repeat('a',64)]);
    file_put_contents($siteCatalog, $json($revised));
    verify(compatibilityInventory($temp, $tasks, $recorded)['state'] === 'healthy',
        'declarative catalog revision preserves compatible active profiles');

    $nativeController = 'components/com_dpcalendar/src/Controller/BookingController.php';
    $controller = "$temp/$nativeController";
    $knownController = file_get_contents($controller);
    $reviewedFixture = $knownController . "\n; // Synthetic declaration-free profile revision\n";
    file_put_contents($controller, $reviewedFixture);
    verify(Sources::inspect($temp, CMP_SITE_REGISTRY, 'native_payment')['issue'] !== null,
        'unreviewed fixture revision stays blocked');
    $revised['contracts']['native_payment'][1][$nativeController] = Sources::fingerprint($reviewedFixture);
    file_put_contents($siteCatalog, $json($revised));
    verify(Sources::inspect($temp, CMP_SITE_REGISTRY, 'native_payment')['issue'] === null,
        'matching complete declarative fixture revision is accepted with unchanged code');
    file_put_contents($controller,$knownController);
    file_put_contents($siteCatalog, $catalogBytes);

    foreach (Sources::SITE_FILES as $path) {
        $file = "$temp/$path";
        $original = file_get_contents($file);
        file_put_contents($file, $original . "\n");
        $result = compatibilityInventory($temp, $tasks, $recorded);
        verify($result['state'] === 'blocked' && !$result['generations'], "late code replacement blocks all: $path");
        file_put_contents($file, $original);
    }


    verify(hash_file('sha256', dirname($paths['runner']).'/IntegrationSourceProfiles.php') ===
        hash_file('sha256', $source.'/components/com_copymypage/src/Service/IntegrationSourceProfiles.php'),
        'runner and application compare profiles using identical bytes');
    $privateFiles = [...Sources::PRIVATE_FILES, Sources::PRIVATE_INTEGRITY];
    foreach ($privateFiles as $path) {
        fixtureCopy(dirname($paths['runner']), $private, $path);
    }
    verify(Sources::integrity($private, true)['site_sha256'] === hash_file('sha256', $siteManifest),
        'private manifest binds the same application generation');
    $privateLibrary = $private.'/IntegrationSourceProfiles.php';
    $privateBytes = file_get_contents($privateLibrary);
    $runBootstrap = static function() use ($private): array {
        $command = [PHP_BINARY, '-n', '-d', 'display_errors=0', $private.'/scheduler-central.php', 'config-check'];
        $process = proc_open($command, [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Candidate bootstrap child unavailable.');
        }
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        return [proc_close($process),json_decode($stdout,true),$stderr];
    };
    foreach ([null,'<?php syntax error', '<?php final class IntegrationSourceProfiles {}'] as $value) {
        if ($value === null) {
            unlink($privateLibrary);
        } else {
            file_put_contents($privateLibrary,$value);
        }
        [$exit,$diagnostic,$stderr] = $runBootstrap();
        verify($exit === 22 && ($diagnostic['invariant'] ?? null) === 'runner_bootstrap:IntegrationSourceProfiles.php'
            && $stderr === '' && !file_exists($private.'/pending-request.json'), 'missing, damaged or old helper rejected before any task');
        file_put_contents($privateLibrary,$privateBytes);
    }

    $runtimeProbe = $temp.'/loaded-generation.php';
    $runtimeGuard = "$temp/components/com_copymypage/src/Service/PaymentIntegrationContract.php";
    file_put_contents($runtimeProbe, '<?php namespace Joomla\Component\CopyMyPage\Site\Service; '
        . 'final class IntegrationSourceProfiles { public const GENERATION = 1; }'
        . 'define("_JEXEC",1); define("JPATH_ROOT",'.var_export($temp,true).');'
        . 'require '.var_export($runtimeGuard,true).';'
        . 'try { PaymentIntegrationContract::assertSchedulerGeneration(str_repeat("0",64)); exit(1); }'
        . 'catch (\RuntimeException $error) {'
        . 'exit(str_contains($error->getMessage(),"runtime_generation_mismatch") ? 0 : 2); }');
    $process = proc_open([PHP_BINARY,'-n',$runtimeProbe],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Runtime generation child unavailable.');
    }
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    verify(proc_close($process) === 0 && $stdout === '' && $stderr === '',
        'previously loaded guard generation is rejected before database access');
    $digest = str_repeat('a',64);
    verify(webGenerationHeader("HTTP/2 200\r\nX-CMP-Cron-Generation: $digest\r\n\r\n") === $digest,
        'only the acknowledged application generation satisfies delivery');
    verify(webGenerationHeader("HTTP/1.1 200 Connection established\r\nX-CMP-Cron-Generation: $digest\r\n\r\nHTTP/2 200\r\nServer: fixture\r\n\r\n") === null,
        'missing web runtime acknowledgement cannot be replaced by a proxy header');
    verify(webGenerationHeader("HTTP/2 200\r\nX-CMP-Cron-Generation: $digest\r\nX-CMP-Cron-Generation: $digest\r\n\r\n") === null,
        'duplicate runtime acknowledgements are ambiguous');
    $pathsToReject = ['../example.php','/example.php','example.php.','example.php:stream','CON.php','a//file.php','a\\file.php'];
    foreach ($pathsToReject as $path) {
        verify(Sources::read($temp,$path) === null, "ambiguous path is rejected: $path");
    }
    verify(Sources::fingerprint('<?php echo 1 . 2;') !== Sources::fingerprint('<?php echo 1.2;'), 'different token boundaries remain significant');
    verify(Sources::fingerprint("A<?php echo 1;?>") !== Sources::fingerprint("B<?php echo 1;?>"), 'inline output remains significant');
    verify(Sources::fingerprint("<?php __halt_compiler();A") !== Sources::fingerprint("<?php __halt_compiler();B"),
        'halt compiler payload remains byte exact');
    verify(Sources::fingerprint('<?php return 1 /* ordinary */;') === Sources::fingerprint("<?php\nreturn 1;"),
        'ordinary trivia stays compatible with reviewed fingerprints');

    $pending = $temp.'/pending-request.json';
    $now = strtotime('2026-12-01T00:00:00Z');
    $row = ['id'=>1,'type'=>'session.gc','state'=>1,'cli_exclusive'=>0,'created_by'=>1,
        'params'=>'{}','execution_rules'=>'{}','cron_rules'=>'{}','locked'=>null,
        'last_execution'=>null,'next_execution'=>'2026-11-30 00:00:00','last_exit_code'=>0,'times_executed'=>0,'times_failed'=>0];

    $notificationFlags=['success_mail'=>0,'failure_mail'=>0,'orphan_mail'=>0,'fatal_failure_mail'=>0];
    $notificationsOff=array_replace($row,['params'=>$json(['notifications'=>$notificationFlags])]);
    verify(!taskInventory([$notificationsOff],$now,false)['tasks'][1]['uses_notification_mail'],
        'all four explicitly disabled native notifications allow mail-independent admission');
    foreach ($notificationFlags as $flag => $disabled) {
        $enabled=array_replace($notificationFlags,[$flag=>1]);
        $notificationRow=array_replace($row,['params'=>$json(['notifications'=>$enabled])]);
        verify(taskInventory([$notificationRow],$now,false)['tasks'][1]['uses_notification_mail'],
            "native $flag requires a qualified mail path");
    }
    verify(taskInventory([$row],$now,false)['tasks'][1]['uses_notification_mail'],
        'absent notification options retain native mail defaults');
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


    $beforeDispatch = $attempts;
    $preDispatch = static function() use ($temp, $tasks, $recorded): void {
        $marker = $temp.'/.cmp-update-in-progress';
        file_put_contents($marker, 'synthetic');
        try {
            if (compatibilityInventory($temp,$tasks,$recorded)['state'] === 'maintenance') {
                throw new RuntimeException('dispatch_changed');
            }
        } finally {
            unlink($marker);
        }
    };
    verify(runCycle(static fn()=>$initial, static function() use (&$attempts): void {++$attempts;},
        $emit, static fn()=>0.0, static function(): void {}, 0, 210, 6, ['general'=>45,'payment'=>90],
        static fn()=>pendingExists($pending), static fn($s,$id)=>recordPending($pending,$s,$id),
        static fn()=>unlink($pending), $preDispatch) === 22 && $attempts === $beforeDispatch && !is_file($pending),
        'update before intent prevents both dispatch and creation of pending evidence');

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
