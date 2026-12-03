<?php
declare(strict_types=1);

/**
 * Exercises native Joomla update extraction, copy, schema and finalisation against
 * a separately installed synthetic site inside the Windows CopyMyPage test lab.
 */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
define('_JEXEC', 1);
$options = getopt('', ['site:', 'phase:', 'package:', 'sha256:', 'runner:']);
$site = realpath($options['site'] ?? '__missing__');
$phase = $options['phase'] ?? '';
$runner = realpath($options['runner'] ?? '__missing__');
if ($site === false || $runner === false || !in_array($phase, ['inspect','extract','finalise','install-extension'], true)
    || !preg_match('~^c:/wamp/www/joomla6_test/tmp/cmp-update-robust/core-upgrade(?:-phase2-[a-f0-9]{8})?$~D',
        strtolower(str_replace('\\', '/', $site)))) {
    throw new RuntimeException('Supply the prepared synthetic site, candidate runner and phase.');
}
if (ini_get('allow_url_fopen') || array_filter(['curl_exec','curl_multi_exec','fsockopen','pfsockopen','stream_socket_client','mail'], 'function_exists')) {
    throw new RuntimeException('Disable HTTP and mail transports before starting this fixture.');
}
require $site.'/configuration.php';
$fixtureConfig = new JConfig();
if ($fixtureConfig->db !== 'joomla_db_test' || $fixtureConfig->host !== 'localhost' || !preg_match('/^cmpup[0-9a-f]{8}_$/D', $fixtureConfig->dbprefix)
    || $fixtureConfig->mailonline || $fixtureConfig->session_handler !== 'database' || $fixtureConfig->cache_handler !== 'file') {
    throw new RuntimeException('The synthetic configuration is outside its permitted scope.');
}
foreach ([$fixtureConfig->log_path,$fixtureConfig->tmp_path,(string)ini_get('session.save_path')] as $path) {
    $real = realpath($path);
    if ($real === false || !str_starts_with(strtolower(str_replace('\\','/',$real)), strtolower(str_replace('\\','/',$site)).'/')) {
        throw new RuntimeException('Synthetic writable path outside the test site.');
    }
}
$connection = new mysqli($fixtureConfig->host,$fixtureConfig->user,$fixtureConfig->password,$fixtureConfig->db);
foreach ($connection->query('SHOW GRANTS') as $row) {
    $grant = reset($row);
    if (str_contains($grant, 'WITH GRANT OPTION')
        || !preg_match('/^GRANT (?:USAGE ON \*\.\*|.* ON \x60joomla_db_test\x60\.\*) TO /', $grant)) {
        throw new RuntimeException('Unexpected synthetic database grants.');
    }
}
require $runner;
$installed = $connection->query('SELECT e.element,e.manifest_cache,s.version_id FROM '
    .$fixtureConfig->dbprefix.'extensions e LEFT JOIN '.$fixtureConfig->dbprefix."schemas s USING(extension_id)"
    ." WHERE (e.element='joomla' AND e.type='file') OR (e.element='com_dpcalendar' AND e.type='component')");
$recorded = [];
foreach ($installed as $entry) {
    $recorded[$entry['element'] === 'joomla' ? 'joomla' : 'dpcalendar'] = [
        'version'=>json_decode($entry['manifest_cache'], true, 16, JSON_THROW_ON_ERROR)['version'], 'schema'=>$entry['version_id'],
    ];
}
$connection->close();
$routines = isset($recorded['dpcalendar']) ? ['session.gc',CMP_CARTS,CMP_NATIVE,CMP_PAYMENT] : ['session.gc'];
$tasks = array_map(static fn(string $type): array => [
    'type'=>$type,'runnable'=>true,'uses_notification_mail'=>false,
], $routines);
$state = compatibilityInventory($site, $tasks, $recorded);
$report = json_encode(['phase'=>$phase,'disk'=>$state['versions']['joomla'],'database'=>$recorded['joomla'],
    'dpcalendar'=>$recorded['dpcalendar']['version'] ?? null,'state'=>$state['state'],'global'=>$state['global'],
    'blocked'=>$state['blocked_tasks']], JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
if ($phase === 'inspect') {
    echo $report, PHP_EOL;
    exit(0);
}

$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
define('JPATH_BASE', $site);
require $site.'/includes/defines.php';
require $site.'/includes/framework.php';
$container = Joomla\CMS\Factory::getContainer();
$container->alias('session.web', 'session.web.site')
    ->alias('session', 'session.web.site')
    ->alias('JSession', 'session.web.site')
    ->alias(Joomla\CMS\Session\Session::class, 'session.web.site')
    ->alias(Joomla\Session\Session::class, 'session.web.site')
    ->alias(Joomla\Session\SessionInterface::class, 'session.web.site');
$app = $container->get(Joomla\CMS\Application\SiteApplication::class);
Joomla\CMS\Factory::$application = $app;
$app->createExtensionNamespaceMap();
$model = $app->bootComponent('com_joomlaupdate')->getMVCFactory()->createModel('Update', 'Administrator');
if (in_array($phase, ['extract','install-extension'], true)) {
    $package = realpath($options['package'] ?? '__missing__');
    $hash = $options['sha256'] ?? '';
    if ($state['state'] !== 'healthy' || $package === false || !preg_match('/^[a-f0-9]{64}$/D', $hash)
        || !hash_equals($hash, hash_file('sha256',$package))) {
        throw new RuntimeException('Unexpected pre-update state or unverifiable official package.');
    }
    $name = basename($package);
    $local = $fixtureConfig->tmp_path.'/'.$name;
    if (!copy($package,$local)) {
        throw new RuntimeException('Could not stage native update.');
    }
    if ($phase === 'install-extension') {
        $marker = fopen($site.'/.cmp-update-in-progress','x');
        if ($marker === false) {
            throw new RuntimeException('Could not set the isolated update marker.');
        }
        fclose($marker);
        $paused = compatibilityInventory($site,$tasks,$recorded);
        if ($paused['state'] !== 'maintenance') {
            throw new RuntimeException('The extension update marker failed to stop the queue.');
        }
        $unpacked = Joomla\CMS\Installer\InstallerHelper::unpack($local);
        $extracted = realpath($unpacked['extractdir'] ?? '__missing__');
        if ($extracted === false || !str_starts_with(strtolower(str_replace('\\','/',$extracted)),
            strtolower(str_replace('\\','/',realpath($fixtureConfig->tmp_path))).'/')
            || !Joomla\CMS\Installer\Installer::getInstance()->install($extracted)) {
            throw new RuntimeException('Native extension installation failed.');
        }
        Joomla\CMS\Installer\InstallerHelper::cleanupInstall($local,$extracted);
        unlink($site.'/.cmp-update-in-progress');
        echo $report, PHP_EOL, 'PASS native extension installation with maintenance gate', PHP_EOL;
        exit(0);
    }
    if (!$model->createUpdateFile($name)) {
        throw new RuntimeException('Native Joomla update marker could not be created.');
    }
    $app->setUserState('com_joomlaupdate.oldversion', $state['versions']['joomla']);
    $command = new Joomla\CMS\Console\UpdateCoreCommand($container->get(Joomla\Database\DatabaseInterface::class));
    $unpacked = $command->extractFile($local);
    $extracted = realpath($unpacked['extractdir'] ?? '__missing__');
    if ($extracted === false || !str_starts_with(strtolower(str_replace('\\','/',$extracted)),
        strtolower(str_replace('\\','/',realpath($fixtureConfig->tmp_path))).'/')) {
        throw new RuntimeException('Native extraction did not produce a local source tree.');
    }
    $command->copyFileTo($extracted, JPATH_BASE);
    echo $report, PHP_EOL, 'PASS native Joomla extract and copy', PHP_EOL;
} else {
    if ($state['state'] !== 'maintenance' || !is_file(JPATH_ADMINISTRATOR.'/components/com_joomlaupdate/update.php')) {
        throw new RuntimeException('Native update marker absent from pending update.');
    }
    if (!$model->finaliseUpgrade() || $model->getErrors()) {
        throw new RuntimeException('Native Joomla finalisation reported an error.');
    }
    $model->cleanUp();
    if (installationMarker($site) !== null || $model->getErrors()) {
        throw new RuntimeException('Native Joomla cleanup left an incomplete update.');
    }
    echo $report, PHP_EOL, 'PASS native Joomla schema and installer finalisation', PHP_EOL;
}
