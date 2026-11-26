<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
use Joomla\Component\CopyMyPage\Site\Service\PaymentIntegrationContract;
const RUNNER = __DIR__ . '/../scheduler-central.php';
const CONTRACT = 'components/com_copymypage/src/Service/PaymentIntegrationContract.php';
const DELTAS = [
    'administrator/components/com_scheduler/src/Model/TaskModel.php',
    'administrator/components/com_scheduler/src/Task/Task.php',
    'libraries/src/Mail/MailTemplate.php',
    'libraries/src/Mail/Mail.php',
];

if (($argv[1] ?? '') === '--child') {
    [$root, $mode] = [$argv[2], $argv[3]];
    require RUNNER;
    try {
        if ($mode === 'contract' || $mode === 'installer') {
            define('_JEXEC', 1);
            define('JPATH_ROOT', $root);
            require $root . '/libraries/src/Version.php';
            if ($mode === 'contract') {
                require $root . '/' . CONTRACT;
                PaymentIntegrationContract::assertQualified();
                echo '{"outcome":"pass"}';
            } else {
                define('JPATH_SITE', $root);
                define('JPATH_ADMINISTRATOR', $root . '/administrator');
                require __DIR__ . '/installer-double.php';
                require $argv[4];
                $script = new PlgDpcalendarpayCopymypagepaypalInstallerScript();
                $properties = [];
                foreach (['install','update','discover_install','uninstall'] as $operation) {
                    $properties[$operation] = [$script->preflight($operation, null), $script->postflight($operation, null)];
                }
                echo json_encode(['outcome'=>'pass','hooks'=>$properties,'schema'=>$GLOBALS['installer_schema_checks']??0,
                    'messages'=>$GLOBALS['installer_errors']??0], JSON_THROW_ON_ERROR);
            }
        } else {
            qualifySources($root);
            echo '{"outcome":"pass"}';
        }
    } catch (Throwable $e) {
        echo json_encode(['outcome'=>safeReason($e), 'type'=>get_class($e)], JSON_THROW_ON_ERROR);
    }
    exit;
}

define('_JEXEC', 1);
require RUNNER;

function verifyCase(bool $test, string $name): void {
    if (!$test) throw new RuntimeException($name);
    echo 'PASS ', $name, PHP_EOL;
    $GLOBALS['passes'] = ($GLOBALS['passes'] ?? 0) + 1;
}
function copySource(string $source, string $dest): void {
    if (!is_dir(dirname($dest)) && !mkdir(dirname($dest), 0700, true)) throw new RuntimeException('fixture directory');
    if (!copy($source, $dest)) throw new RuntimeException('fixture copy');
}
function worker(string $root, string $mode, ?string $installer = null): array {
    $p = proc_open([PHP_BINARY,'-d','xdebug.mode=off','-d','allow_url_fopen=0','-d',
        'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail',
        ...($mode === 'preflight' ? [$root.'/preflight-fixture.php', '--qualified'] : [__FILE__, '--child', $root, $mode, $installer ?? ''])],
        [1=>['pipe','w'],2=>['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('worker unavailable');
    $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
    $status = proc_close($p);
    if (!in_array($status, $mode === 'preflight' ? [0,22] : [0], true) || $err !== '') {
        throw new RuntimeException('Worker failed '.$mode.' '.$err);
    }
    $result = json_decode($out, true, 32, JSON_THROW_ON_ERROR);
    if ($mode === 'preflight' && $status === 22) {
        return ['outcome'=>$result['error']];
    }
    if ($mode === 'preflight') {
        return ['outcome'=>'pass', 'guards'=>$result['source_guards'], 'ready'=>$result['scheduler']['scheduler']['ready'],
            'pending'=>$result['pending_request'], 'offline'=>$result['site_offline'], 'writes'=>$result['fixture_writes']];
    }
    return $result;
}
$options = getopt('', ['joomla-620:', 'joomla-621:', 'previous-contract:', 'alternate-task-plugin:']);
$oldCore = realpath($options['joomla-620'] ?? '');
$newCore = realpath($options['joomla-621'] ?? '');
if (!$oldCore || !$newCore || $oldCore === $newCore || !isset($options['joomla-620'], $options['joomla-621'])) {
    throw new RuntimeException('Supply two distinct qualified source trees via --joomla-620 and --joomla-621.');
}
require $newCore . '/' . CONTRACT;
$installer = $newCore . '/plugins/dpcalendarpay/copymypagepaypal/script.php';
$paths = array_merge(array_keys(sourceGuards()), array_keys((new ReflectionClass(PaymentIntegrationContract::class))->getConstant('QUALIFIED')));
verifyCase(count(array_unique($paths))===21, '21 unique paths');
foreach ([$newCore,$oldCore] as $root) {
    verifyCase(worker($root,'runner')['outcome']==='pass', 'complete qualification of '.$root);
    verifyCase(worker($root,'contract')['outcome']==='pass', 'native PHP Version selects correct standalone contract '.$root);
}
$fixture = sys_get_temp_dir().'/cmp-webcron-qualification-'.bin2hex(random_bytes(8));
if (!mkdir($fixture, 0700)) throw new RuntimeException('Cannot create temporary fixture.');
try {
    foreach ($paths as $p) copySource($newCore.'/'.$p,$fixture.'/'.$p);
    $manifest='administrator/manifests/files/joomla.xml';
    for ($bits=0; $bits<16; $bits++) {
        foreach(DELTAS as $i=>$p) copySource((($bits >> $i) & 1 ? $newCore : $oldCore).'/'.$p,$fixture.'/'.$p);
        copySource((($bits&1)===1?$newCore:$oldCore).'/'.$manifest,$fixture.'/'.$manifest);
        $actual=worker($fixture,'runner')['outcome'];
        $expected = in_array($bits,[0,15],true) ? 'pass' : (
            ($bits & 1) !== (($bits >> 1) & 1) ? 'qualified_source' : 'audit_unavailable'
        );
        verifyCase($actual===$expected,'four-file combination '.str_pad(decbin($bits),4,'0',STR_PAD_LEFT).' '.$expected);
    }
    copySource($oldCore.'/'.$manifest,$fixture.'/'.$manifest);
    verifyCase(worker($fixture,'runner')['outcome']==='qualified_source','runner rejects old manifest with four new source files');
    file_put_contents($fixture.'/'.$manifest,'<extension><version>6.2.2</version></extension>');
    verifyCase(worker($fixture,'runner')['outcome']==='qualified_source','runner rejects unknown Joomla release even when four source files match');
    copySource($newCore.'/'.$manifest,$fixture.'/'.$manifest);
    $oldTask='plugins/task/copymypage/src/Extension/CopyMyPage.php';
    if (isset($options['alternate-task-plugin'])) {
        copySource($options['alternate-task-plugin'], $fixture.'/'.$oldTask);
        verifyCase(worker($fixture,'runner')['outcome']==='pass','historically approved alternate CopyMyPage task bytes with 6.2.1');
        copySource($newCore.'/'.$oldTask, $fixture.'/'.$oldTask);
    }
    foreach ($paths as $i=>$p) {
        $destination=$fixture.'/'.$p;
        unlink($destination);
        $expected=$i<count(sourceGuards())?'qualified_source':'audit_unavailable';
        verifyCase(worker($fixture,'runner')['outcome']===$expected,'missing '.$p);
        file_put_contents($destination,"<?php /* synthetic nonqualified bytes */\n");
        verifyCase(worker($fixture,'runner')['outcome']===$expected,'unknown '.$p);
        copySource($newCore.'/'.$p,$destination);
    }
    if (isset($options['previous-contract'])) {
        copySource($options['previous-contract'], $fixture.'/'.CONTRACT);
        verifyCase(worker($fixture,'runner')['outcome']==='qualified_source','old contract refused by new runner');
        copySource($newCore.'/'.CONTRACT, $fixture.'/'.CONTRACT);
    }
    copySource($newCore.'/libraries/src/Version.php', $fixture.'/libraries/src/Version.php');
    copySource($oldCore.'/'.DELTAS[2],$fixture.'/'.DELTAS[2]);
    verifyCase(worker($fixture,'contract')['outcome']==='audit_unavailable','standalone mail contract refuses mixed pair');
    copySource($oldCore.'/'.DELTAS[3],$fixture.'/'.DELTAS[3]);
    verifyCase(worker($fixture,'contract')['outcome']==='audit_unavailable','standalone contract refuses old mail pair on Joomla 6.2.1');
    copySource($newCore.'/'.DELTAS[2],$fixture.'/'.DELTAS[2]);
    copySource($newCore.'/'.DELTAS[3],$fixture.'/'.DELTAS[3]);
    $schema=$fixture.'/administrator/components/com_copymypage/src/Service/PaymentSchema.php';
    copySource(__DIR__.'/installer-schema-double.php',$schema);
    $accepted=worker($fixture,'installer',$installer);
    verifyCase($accepted['schema']===3 && $accepted['messages']===0 && count(array_filter($accepted['hooks'],static fn($r)=>$r===[true,true]))===4,
        'installer install/update/discover qualified, uninstall bypass');
    copySource($oldCore.'/'.DELTAS[2],$fixture.'/'.DELTAS[2]);
    $rejected=worker($fixture,'installer',$installer);
    verifyCase($rejected['schema']===0 && $rejected['messages']===3 && $rejected['hooks']['uninstall']===[true,true]
        && $rejected['hooks']['install']===[true,false] && $rejected['hooks']['update']===[true,false] && $rejected['hooks']['discover_install']===[true,false],
        'installer blocks schema setup on mismatched mail profile');
    copySource($newCore.'/'.DELTAS[2],$fixture.'/'.DELTAS[2]);
    $runner = file_get_contents(RUNNER);
    // Keep the real qualification guard and replace only the configuration and DB boundaries.
    foreach ([
        ['function config(): array {','function unchangedConfig()', 'function config(): array { return $GLOBALS["fixture_config"]; }'.PHP_EOL],
        ['function database(): mysqli {','function rows(', 'function database(): mysqli { siteConfig($GLOBALS["fixture_root"]); return new FixtureDatabase(); }'.PHP_EOL],
    ] as [$start,$end,$stub]) {
        $from = strpos($runner,$start);
        $to = $from === false ? false : strpos($runner,$end,$from);
        if ($to === false || substr_count($runner,$start)!==1) throw new RuntimeException('Unrecognised fixture boundary '.$start);
        $runner = substr_replace($runner,$stub,$from,$to-$from);
    }
    file_put_contents($fixture.'/runner.php',$runner);
    copySource(__DIR__.'/../cron-operations.php',$fixture.'/cron-operations.php');
    copySource(__DIR__.'/preflight-fixture.php',$fixture.'/preflight-fixture.php');
    file_put_contents($fixture.'/cron-config.json','synthetic config');
    file_put_contents($fixture.'/webcron.key','synthetic');
    foreach ([false,true,false] as $i=>$offline) {
        file_put_contents($fixture.'/configuration.php', "<?php class JConfig { public \$dbprefix='syn_'; public \$db='fixture'; public \$dbtype='mysqli'; public \$host='localhost'; public \$user='fixture'; public \$password=''; public \$offline=".($offline?'true':'false')."; }");
        if ($i===1) file_put_contents($fixture.'/pending-request.json','synthetic unresolved intent');
        $result=worker($fixture,'preflight');
        verifyCase($result===['outcome'=>'pass','guards'=>21,'ready'=>true,'pending'=>$i!==0,'offline'=>$offline,'writes'=>0],
            'preflight with actual 21-byte-guard profile and simulated DB, offline='.($offline?'yes':'no').', pending='.($i===0?'no':'yes'));
        if ($i>0) verifyCase(file_get_contents($fixture.'/pending-request.json')==='synthetic unresolved intent','preflight preserved pending bytes');
    }
    copySource($oldCore.'/'.DELTAS[3],$fixture.'/'.DELTAS[3]);
    verifyCase(worker($fixture,'preflight')['outcome']==='audit_unavailable','preflight rejects mixed inner sources with pending present');
    verifyCase(file_get_contents($fixture.'/pending-request.json')==='synthetic unresolved intent','rejected preflight preserved pending bytes');
} finally {
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fixture, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($entries as $entry) {
        if ($entry->isDir() && !$entry->isLink()) rmdir($entry->getPathname());
        else unlink($entry->getPathname());
    }
    rmdir($fixture);
}
echo 'RESULT qualification: ', $GLOBALS['passes'], ' cases passed', PHP_EOL;
