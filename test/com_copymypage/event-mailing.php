<?php
declare(strict_types=1);

/** #207. Installed DEV plugin with TEST Joomla and disposable, randomly prefixed MySQL tables. */
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Component\ComponentRecord;
use Joomla\CMS\Editor\EditorsRegistry;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Language;
use Joomla\CMS\MVC\Factory\MVCFactory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactory;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Component\Scheduler\Administrator\Helper\SchedulerHelper;
use Joomla\Component\Scheduler\Administrator\Model\TaskModel;
use Joomla\Component\Scheduler\Administrator\Task\Task;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\Mysqli\MysqliDriver;
use Joomla\DI\Container;
use Joomla\Event\Dispatcher;
use Joomla\Event\DispatcherInterface;
use Joomla\Event\Event;
use Joomla\Plugin\Editors\Codemirror\Provider\CodeMirrorProvider;
use Joomla\Plugin\Task\CopyMyPage\Mailing\Campaign;
use Joomla\Plugin\Task\CopyMyPage\Mailing\Recipients;
use Joomla\Plugin\Task\CopyMyPage\Mailing\Templates;
use Joomla\Plugin\Task\CopyMyPage\Mailing\EventImages;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestApproval;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestMailer;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestRun;
use Joomla\CMS\Mail\MailerFactory;
use Joomla\Registry\Registry;

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    $GLOBALS['checks'] = ($GLOBALS['checks'] ?? 0) + 1;
}

function path207(string $path): string
{
    return strtolower(str_replace('\\', '/', realpath($path) ?: ''));
}

check(PHP_SAPI === 'cli' && PHP_VERSION === '8.4.28', 'CLI 8.4.28 required');
check(path207(sys_get_temp_dir()) === 'c:/wamp/copymypage-test-runtime/cli/tmp'
    && path207(dirname(ini_get('error_log'))) === 'c:/wamp/copymypage-test-runtime/cli/log'
    && str_contains((string) php_ini_scanned_files(), '99-test-runtime.ini'), 'TEST runtime required');
foreach (['mail', 'curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client'] as $function) {
    check(!function_exists($function), 'External I/O must be disabled');
}
check(!ini_get('allow_url_fopen'), 'URL streams must be disabled');
$root = realpath('C:/wamp/www/joomla6_test');
$dev = realpath('C:/wamp/www/joomla6');
check(path207($root) === 'c:/wamp/www/joomla6_test' && path207($dev) === 'c:/wamp/www/joomla6', 'Wrong roots');
define('_JEXEC', 1);
define('JDEBUG', false);
define('JPATH_BASE', $root);
$approvalHome = null;
if (($argv[1] ?? '') === '--approval') {
    $approvalHome = str_replace('\\', '/', $argv[2] ?? '');
    check(preg_match('~^C:/wamp/copymypage-test-runtime/cli/tmp/cmp207-approval-[0-9a-f]{32}$~Di', $approvalHome)
        && path207($approvalHome . '/www/test-copymypage') === strtolower($approvalHome . '/www/test-copymypage'),
        'Synthetic Joomla root');
    define('JPATH_ROOT', $approvalHome . '/www/test-copymypage');
    define('JPATH_SITE', $root);
    define('JPATH_ADMINISTRATOR', $root . '/administrator');
    define('JPATH_LIBRARIES', $root . '/libraries');
    define('JPATH_CACHE', $root . '/administrator/cache');
}
$installed = getenv('CMP207_INSTALLED_SITE');
$pluginRoot = $dev . '/plugins';
if ($installed !== false) {
    check(preg_match('~^c:/wamp/www/joomla6_test/tmp/cmp207-install-[0-9a-f]{24}$~D', path207($installed))
        && path207($installed . '/plugins') === path207($installed) . '/plugins', 'Installed fixture path');
    $pluginRoot = $installed . '/plugins';
}
define('JPATH_PLUGINS', $approvalHome !== null ? JPATH_ROOT . '/plugins' : ($installed === false ? $root . '/plugins' : $pluginRoot));
require $root . '/includes/defines.php';
define('JPATH_COMPONENT', JPATH_ADMINISTRATOR . '/components/com_scheduler');
define('JPATH_COMPONENT_ADMINISTRATOR', JPATH_COMPONENT);
require $root . '/configuration.php';
$loader = require JPATH_LIBRARIES . '/vendor/autoload.php';
foreach ([
    'Joomla\\Component\\Scheduler\\Administrator\\' => JPATH_ADMINISTRATOR . '/components/com_scheduler/src',
    'Joomla\\Component\\CopyMyPage\\Site\\' => $dev . '/components/com_copymypage/src',
    'Joomla\\Plugin\\Task\\CopyMyPage\\' => $pluginRoot . '/task/copymypage/src',
    'Joomla\\Plugin\\System\\CopyMyPage\\' => $pluginRoot . '/system/copymypage/src',
    'Joomla\\Plugin\\System\\TaskNotification\\' => $root . '/plugins/system/tasknotification/src',
    'Joomla\\Plugin\\System\\ScheduleRunner\\' => $root . '/plugins/system/schedulerunner/src',
    'Joomla\\Plugin\\Editors\\Codemirror\\' => $root . '/plugins/editors/codemirror/src',
] as $ns => $path) {
    $loader->addPsr4($ns, $path);
}

final class SimulatedSmtp207 extends PHPMailer\PHPMailer\SMTP
{
    public array $recipients = [];
    public array $messages = [];
    public bool $uncertain = false;

    public function connect($host, $port = null, $timeout = 30, $options = [])
    {
        throw new RuntimeException('Unexpected network request');
    }

    public function connected() { return true; }
    public function mail($from) { return true; }
    public function recipient($address, $dsn = '') { $this->recipients[] = $address; return true; }
    public function data($msg_data) { $this->messages[] = $msg_data; return !$this->uncertain; }
    public function quit($close_on_error = true) { return true; }
    public function close() {}
}

final class FixtureDb extends MysqliDriver
{
    public bool $sampleOnly = false;
    public int $buyerReads = 0;

    public function setQuery($query, $offset = 0, $limit = 0)
    {
        if (str_contains((string) $query, 'dpcalendar_bookings')) {
            ++$this->buyerReads;
        }
        if ($this->sampleOnly) {
            check(!preg_match('/dpcalendar_bookings|dpcalendar_tickets|copymypage_ticket_carts|users|extensions|payment_attempts/i',
                (string) $query), 'Sample must not read account, booking, ticket or payment data');
        }
        preg_match_all('/\b(?:FROM|JOIN|UPDATE|INTO|TABLE(?: IF (?:NOT )?EXISTS)?)\s+([#A-Za-z0-9_.]+)/i',
            str_replace(chr(96), '', preg_replace("/'([^'\\\\]++|\\\\.)*+'/", "''", (string) $query)), $matches);
        foreach ($matches[1] as $table) {
            check(str_starts_with($table, '#__') || str_starts_with($table, $this->getPrefix())
                || in_array(strtolower($table), ['information_schema.tables', 'information_schema.columns'], true),
                'Unexpected fixture table ' . $table);
        }

        return parent::setQuery($query, $offset, $limit);
    }
}

$config = new JConfig();
check($config->db === 'joomla_db_test' && in_array($config->host, ['localhost', '127.0.0.1'], true)
    && $config->dbprefix === 'cmp_' && !$config->mailonline, 'TEST configuration changed');
$prefix = 'cmp207_' . bin2hex(random_bytes(6)) . '_';
$db = new FixtureDb(['host' => $config->host, 'user' => $config->user, 'password' => $config->password,
    'database' => $config->db, 'prefix' => $prefix, 'driver' => 'mysqli', 'utf8mb4' => true]);
$db->connect();
$connection = $db->getConnection();
foreach ($connection->query('SHOW GRANTS')->fetch_all() as [$grant]) {
    check((bool) preg_match('/^GRANT (?:USAGE ON \*\.\*|.* ON \x60joomla_db_test\x60\.\*) TO .+@[\x60\x27](?:localhost|127\.0\.0\.1)[\x60\x27]$/D', $grant)
        && !str_contains($grant, 'GRANT OPTION'), 'Unexpected DB grants');
}
check($connection->query('SELECT DATABASE()')->fetch_row()[0] === 'joomla_db_test', 'Wrong schema');
$tables = [];
$testForm = JPATH_PLUGINS . '/task/copymypage/forms/eventMailing.xml';
$sourceForm = $dev . '/plugins/task/copymypage/forms/eventMailing.xml';
$createdForm = false;
$mediaDir = null;
$createdImages = false;
$mediaFiles = [];
$fixtureFiles = $fixtureDirs = [];
try {
    if ($approvalHome !== null) {
        // Joomla verifies the form paths against JPATH_ROOT. Copy only the needed fixtures into the synthetic root.
        foreach (['task/copymypage/forms/eventMailing.xml', 'task/copymypage/forms/releaseReservations.xml',
            'task/copymypage/forms/reconcilePayments.xml', 'system/tasknotification/forms/task_notification.xml',
            'editors/codemirror/layouts/editors/codemirror/codemirror.php', 'layouts/joomla/form/field/list.php',
            'layouts/joomla/form/field/textarea.php', 'layouts/joomla/form/field/text.php',
            'layouts/joomla/form/renderlabel.php', 'layouts/joomla/form/renderfield.php',
            'media/system/joomla.asset.json', 'media/plg_editors_codemirror/joomla.asset.json'] as $relative) {
            $siteAsset = str_starts_with($relative, 'layouts/') || str_starts_with($relative, 'media/');
            $source = ($siteAsset ? $root : (str_starts_with($relative, 'task/') ? $pluginRoot : $root . '/plugins')) . '/' . $relative;
            $target = ($siteAsset ? JPATH_ROOT : JPATH_PLUGINS) . '/' . $relative;
            for ($dir = dirname($target); !is_dir($dir); $dir = dirname($dir)) {
                $fixtureDirs[$dir] = $dir;
            }
            check(!file_exists($target) && (is_dir(dirname($target)) || mkdir(dirname($target), 0700, true))
                && copy($source, $target), 'Synthetic Joomla form or layout');
            $fixtureFiles[] = $target;
        }
    }
    if (!is_file($testForm)) {
        check(path207(dirname($testForm)) === 'c:/wamp/www/joomla6_test/plugins/task/copymypage/forms', 'Form directory');
        $handle = fopen($testForm, 'xb');
        check(is_resource($handle), 'Fixture form');
        $createdForm = true;
        fwrite($handle, file_get_contents($sourceForm));
        fclose($handle);
    }
    check(hash_file('sha256', $sourceForm) === hash_file('sha256', $testForm), 'Form differs from DEV');
    foreach (['scheduler_tasks', 'scheduler_logs', 'assets', 'extensions', 'users', 'dpcalendar_bookings', 'dpcalendar_tickets',
        'dpcalendar_events', 'copymypage_ticket_carts', 'categories'] as $table) {
        $connection->query("CREATE TABLE $prefix$table LIKE cmp_$table");
        $tables[] = $table;
    }
    $db->setQuery("INSERT INTO #__assets (id,parent_id,lft,rgt,level,name,title,rules)
        VALUES (1,0,0,3,0,'root.1','Root','{}'),(2,1,1,2,1,'com_scheduler','Tasks','{}')")->execute();
    $db->setQuery("INSERT INTO #__extensions (name,type,element,folder,client_id,enabled,params,custom_data,manifest_cache)
        VALUES ('CodeMirror','plugin','codemirror','editors',0,1,'{}','',''),
        ('PayPal','plugin','paypal','dpcalendarpay',0,1,'{\"providers\":[{\"id\":1,\"sandbox\":0},{\"id\":2,\"sandbox\":1}]}','','')")->execute();

    $container = new Container();
    $container->registerServiceProvider(new Joomla\CMS\Service\Provider\HTMLRegistry());
    $dispatcher = new Dispatcher();
    $settings = new Registry(['session' => false, 'mailonline' => false, 'offset' => 'UTC',
        'secret' => 'fixture207', 'log_path' => JPATH_ADMINISTRATOR . '/logs']);
    $container->share('config', $settings, true);
    $container->share(DatabaseInterface::class, $db, true);
    $container->share(DispatcherInterface::class, $dispatcher, true);
    $forms = new FormFactory();
    $forms->setDatabase($db);
    $container->share(FormFactoryInterface::class, $forms, true);
    $container->share(UserFactoryInterface::class, new UserFactory($db), true);
    $container->share(Joomla\CMS\Cache\CacheControllerFactoryInterface::class, new Joomla\CMS\Cache\CacheControllerFactory(), true);
    Factory::$container = $container;
    $_SERVER['HTTP_HOST'] = 'joomla6-test.localhost';
    $_SERVER['SERVER_PORT'] = 80;
    $_SERVER['REQUEST_URI'] = '/fixture207';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $app = new SiteApplication(new Joomla\Input\Input(), $settings, null, $container);
    $app->setDispatcher($dispatcher);
    $app->setSession(new Joomla\CMS\Session\Session(new Joomla\Session\Storage\RuntimeStorage()));
    // The synthetic root and TEST language files use different Windows paths. Avoid a second drive prefix in the cache.
    $language = $approvalHome === null ? new Language('de-DE') : new class ('de-DE') extends Language {
        protected function parse($fileName)
        {
            return is_file($fileName) ? parse_ini_file($fileName, false, INI_SCANNER_RAW) : [];
        }
    };
    $app->loadLanguage($language);
    (new ReflectionProperty($app, 'template'))->setValue($app, (object) ['template' => 'cassiopeia', 'parent' => '', 'params' => new Registry()]);
    $app->loadDocument(new Joomla\CMS\Document\HtmlDocument([
        'webAssetManager' => new Joomla\CMS\WebAsset\WebAssetManager(new Joomla\CMS\WebAsset\WebAssetRegistry()),
    ]));
    $user = new class extends User {
        public function authorise($action, $assetname = null) { return true; }
    };
    $user->id = 207;
    $user->guest = 0;
    $app->loadIdentity($user);
    Factory::$application = $app;
    Factory::$language = $app->getLanguage();
    $editors = new EditorsRegistry();
    $editors->add(new CodeMirrorProvider(new Registry(), $app, $dispatcher));
    $container->share(EditorsRegistry::class, $editors, true);
    (new ReflectionProperty(PluginHelper::class, 'plugins'))->setValue(null, []);
    (new ReflectionProperty(ComponentHelper::class, 'components'))->setValue(null, [
        'com_scheduler' => new ComponentRecord(['option' => 'com_scheduler', 'enabled' => 1,
            'params' => '{"webcron":{"enabled":1},"lazy_scheduler":{"enabled":0}}']),
    ]);

    $service = new Joomla\Component\CopyMyPage\Site\Service\PaymentReconciliationService($db);
    $plugin = new Joomla\Plugin\Task\CopyMyPage\Extension\CopyMyPage(['name' => 'copymypage', 'type' => 'task'], $service);
    $system = new Joomla\Plugin\System\CopyMyPage\Extension\CopyMyPage(['name' => 'copymypage', 'type' => 'system']);
    $notifications = new Joomla\Plugin\System\TaskNotification\Extension\TaskNotification(['name' => 'tasknotification', 'type' => 'system']);
    foreach ([$notifications, $plugin, $system] as $subscriber) {
        $subscriber->setApplication($app);
        $subscriber->setDispatcher($dispatcher);
        $dispatcher->addSubscriber($subscriber);
    }

    $app->getLanguage()->load('plg_task_copymypage', $pluginRoot . '/task/copymypage', 'de-DE', true);
    $options = SchedulerHelper::getTaskOptions();
    foreach (['copymypage.release_reservations', 'copymypage.reconcile_payments', Campaign::TYPE] as $routine) {
        check($options->findOption($routine) !== null, 'Routine ' . $routine);
    }
    check($options->findOption(Campaign::TYPE)->getTitle() === 'CopyMyPage – Personalisiertes Veranstaltungsmailing', 'Task title');
    foreach (['copymypage.release_reservations' => 'max_seconds', 'copymypage.reconcile_payments' => 'timeout_minutes'] as $type => $field) {
        $otherForm = $forms->createForm('com_scheduler.task', ['control' => 'jform']);
        $otherForm->loadFile(JPATH_COMPONENT . '/forms/task.xml');
        $dispatcher->dispatch('onContentPrepareForm', new Joomla\CMS\Event\Model\PrepareFormEvent('onContentPrepareForm',
            ['subject' => $otherForm, 'data' => ['type' => $type]]));
        check($otherForm->getField($field, 'params') && !$otherForm->getField('main', 'params'), 'Existing form');
        check($otherForm->getFieldAttribute('failure_mail', 'default', '', 'params.notifications') === '1', 'Other task notification');
    }
    echo "PASS registration and existing routines\n";

    $factory = new MVCFactory('Joomla\\Component\\Scheduler');
    $factory->setDatabase($db);
    $factory->setUserFactory($container->get(UserFactoryInterface::class));
    $model = new TaskModel(['ignore_request' => true], $factory, $forms);
    $model->setDatabase($db);
    $model->setCurrentUser($user);
    $app->setUserState('com_scheduler.add.task.task_type', Campaign::TYPE);
    $model->getState();
    $model->setState('task.type', Campaign::TYPE);
    $model->setState('task.id', 0);
    $form = $model->getForm();
    check((int) $form->getValue('state') === 0 && $form->getFieldAttribute('state', 'default') === '0', 'Initial state');
    check(substr_count($form->getField('mailing_preview', 'params')->input, '<iframe ') === 2, 'Initial previews');
    $params = ['mode' => 'preview', 'event_ids' => '', 'individual_log' => '0', 'log_file' => ''];
    $editorMarkup = '';
    $sourceField = $form->getField('test_source', 'params');
    check($sourceField && $sourceField->value === 'bookings'
        && $sourceField->showon === 'mode:test_preflight,test_send'
        && $form->getField('booking_ids', 'params')->showon === 'mode:test_preflight,test_send[AND]test_source:bookings',
        'Test-only source and booking toggle');
    check(str_contains($sourceField->input, 'Testbuchungen') && str_contains($sourceField->input, 'Mustermail'),
        'German source options');
    foreach (Templates::defaults() as $name => $html) {
        $field = $form->getField($name, 'params');

        check($field && $field->value === $html, 'Default HTML ' . $name);
        $markup = $field->input;
        $editorMarkup .= $markup;
        check(str_contains($markup, '<joomla-editor-codemirror'), 'CodeMirror ' . $name);
        preg_match('/<textarea[^>]*>(.*?)<\/textarea>/s', $markup, $match);
        check(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') === $html, 'Editor text ' . $name);
        $params[$name] = str_replace("\n", "\r\n", $html);
    }
    if (in_array('--source-ui', $argv, true)) {
        $app->getDocument()->getWebAssetManager()->getRegistry()->addRegistryFile('media/system/joomla.asset.json');
        $markup = $form->renderField('mode', 'params') . $form->renderField('test_source', 'params')
            . $form->renderField('booking_ids', 'params');
        $path = sys_get_temp_dir() . '/cmp207-source.html';
        check(!file_exists($path) && file_put_contents($path, $markup) === strlen($markup), 'Source form fixture');
    }
    if (in_array('--editor', $argv, true)) {
        $path = sys_get_temp_dir() . '/cmp207-editors.html';
        check(!file_exists($path) && file_put_contents($path, $editorMarkup) === strlen($editorMarkup), 'Editor fixture');
    }
    if (in_array('--roundtrip', $argv, true)) {
        $path = sys_get_temp_dir() . '/cmp207-edited.json';
        $edited = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        foreach (Templates::defaults() as $name => $html) {
            $expected = str_replace('Helau!', 'Helau! 🎉', $params[$name]) . "\r\n<!-- Test -->";
            check($edited[$name] === $expected, 'Editor change ' . $name);
            $params[$name] = $edited[$name];
        }
    }
    $params['notifications'] = array_fill_keys(array_keys(Campaign::NOTIFICATIONS), 1);
    $filtered = $form->filter(['type' => Campaign::TYPE, 'state' => 1, 'params' => $params]);
    check($filtered['params']['individual_log'] === false && $filtered['params']['log_file'] === '', 'Native logging fields');
    foreach (Templates::defaults() as $name => $html) {
        check($filtered['params'][$name] === $params[$name], 'Filter ' . $name);
    }
    echo "PASS editors\n";

    $data = ['title' => 'FCV 207', 'type' => Campaign::TYPE, 'state' => 1, 'created_by' => 207,
        'execution_rules' => ['rule-type' => 'manual', 'exec-day' => '1', 'exec-time' => '00:01'],
        'params' => $filtered['params']];
    check($model->save($data), 'Native save ' . $model->getError());
    $record = $db->setQuery('SELECT * FROM #__scheduler_tasks')->loadObject();
    check((int) $record->state === 0, 'Server default disabled');
    $stored = json_decode($record->params, true, 512, JSON_THROW_ON_ERROR);
    check($stored['notifications'] === Campaign::NOTIFICATIONS, 'Notifications disabled');
    foreach (Templates::defaults() as $name => $html) {
        check($stored[$name] === $params[$name], 'Stored ' . $name);
    }
    echo 'PASS saved bytes ', strlen($record->params), "\n";
    $data['id'] = (int) $record->id;
    $model->setState('task.id', $data['id']);
    $reopened = $model->getItem($data['id']);
    check($reopened->params === $stored, 'Native reload');
    $edit = new TaskModel(['ignore_request' => true], $factory, $forms);
    $edit->setDatabase($db);
    $edit->setCurrentUser($user);
    $edit->getState();
    $edit->setState('task.id', $data['id']);
    $form = $edit->getForm();
    foreach (Campaign::NOTIFICATIONS as $name => $value) {
        check((int) $form->getValue($name, 'params.notifications') === 0
            && $form->getFieldAttribute($name, 'disabled', '', 'params.notifications') === 'true', 'Notification field');
    }
    foreach (Templates::defaults() as $name => $html) {
        check($form->getField($name, 'params')->value === $stored[$name], 'Reopened ' . $name);
    }
    $preview = $form->getField('mailing_preview', 'params')->input;

    check(substr_count($preview, '<iframe ') === 2 && substr_count($preview, 'sandbox=""') === 2, 'Synthetic previews');

    foreach (['<script>alert(1)</script>', '<img src="https://example.invalid/x">', '{{unknown}}'] as $invalid) {
        $broken = $data;
        $broken['params']['main'] .= $invalid;
        check(!$model->save($broken), 'Invalid template');
    }
    $excess = $data;
    $excess['params']['main'] .= str_repeat('ä', 10000);
    check(!$model->save($excess), 'Oversize must be rejected');
    check($db->setQuery('SELECT params FROM #__scheduler_tasks')->loadResult() === $record->params, 'No truncation');
    $size = strlen(Campaign::serialize($data['params']));
    $limit = $data['params'];
    $limit['main'] .= str_repeat(' ', 65535 - $size);
    check(strlen(Campaign::serialize($limit)) === 65535, 'TEXT maximum');
    $limit['main'] .= ' ';
    try {
        Campaign::serialize($limit);
        check(false, 'TEXT overflow');
    } catch (InvalidArgumentException $exception) {
        check($exception->getMessage() === 'SIZE', 'TEXT validation message');
    }
    echo "PASS reload and size\n";
    $component = new Joomla\CMS\Extension\MVCComponent(
        new Joomla\CMS\Dispatcher\ComponentDispatcherFactory('Joomla\\Component\\Scheduler', $factory)
    );
    $factory->setFormFactory($forms);
    $factory->setDispatcher($dispatcher);
    $component->setMVCFactory($factory);
    Joomla\CMS\Extension\ExtensionHelper::$extensions[Joomla\CMS\Extension\ComponentInterface::class]['scheduler'] = $component;
    $scheduler = new Joomla\Component\Scheduler\Administrator\Scheduler\Scheduler();
    $task = $scheduler->getTask(['id' => $data['id'], 'allowDisabled' => true, 'bypassScheduling' => true]);
    check($task instanceof Task, 'Native manual lock');
    check($task->run(), 'Manual preview run');
    $logCount = $db->setQuery('SELECT COUNT(*) FROM #__scheduler_logs')->loadResult();
    check((int) $logCount === 1, 'Native success log');
    foreach (['onTaskExecuteFailure', 'onTaskRecoverFailure', 'onTaskRoutineNotFound'] as $name) {
        $dispatcher->dispatch($name, new Event($name, ['subject' => $task]));
    }
    check((int) $db->setQuery('SELECT COUNT(*) FROM #__scheduler_logs')->loadResult() === 2, 'Native failure log');
    $webcron = new Event('onAjaxRunSchedulerWebcron');
    $db->setQuery('UPDATE #__scheduler_tasks SET state=1')->execute();
    $system->requireExclusiveWebcron($webcron);
    $db->setQuery("UPDATE #__scheduler_tasks SET type='unknown.type'")->execute();
    try {
        $system->requireExclusiveWebcron($webcron);
        check(false, 'Unknown task was allowed');
    } catch (RuntimeException $error) {
        check($error->getCode() === 503, 'Webcron blocked unknown task');
    }
    echo "PASS native preview, notifications and allowlist\n";
    $db->setQuery('UPDATE #__scheduler_tasks SET type=' . $db->quote(Campaign::TYPE)
        . ", next_execution='2026-01-01 00:00:00'")->execute();
    $auto = $scheduler->getTask(['includeCliExclusive' => false]);
    check($auto instanceof Task && $auto->run(), 'Automatic preview');
    check((int) $db->setQuery('SELECT state FROM #__scheduler_tasks')->loadResult() === 1, 'Preview keeps schedule');
    $data['params']['mode'] = 'dry_run';
    $data['params']['event_ids'] = '1, 2, 3, 4, 5, 6, 7';
    $data['params']['notifications'] = array_fill_keys(array_keys(Campaign::NOTIFICATIONS), 1);
    check($model->save($data), 'Dry run configuration');
    $saved = $db->setQuery('SELECT params FROM #__scheduler_tasks')->loadResult();
    $dry = json_decode($saved, true, 512, JSON_THROW_ON_ERROR);
    check($dry['notifications'] === Campaign::NOTIFICATIONS, 'Notifications after edit');
    echo 'PASS dry run bytes ', strlen($saved), "\n";

    $cases = [
        '2027-01-01 00:00:00' => 'early', '2027-01-01 00:01:00' => 'open',
        '2027-01-01 00:05:00' => 'open', '2027-01-01 23:59:59' => 'open',
        '2027-01-02 00:00:00' => 'expired', '2028-01-01 00:05:00' => 'expired',
    ];
    $zone = new DateTimeZone('Europe/Berlin');
    foreach (['UTC', 'America/New_York', 'Asia/Tokyo'] as $serverZone) {
        date_default_timezone_set($serverZone);
        foreach ($cases as $local => $result) {
            $time = new DateTimeImmutable($local, $zone);
            check(Campaign::window($time->setTimezone(new DateTimeZone($serverZone))) === $result, 'Window ' . $local);
        }
    }
    date_default_timezone_set('UTC');
    $now = new DateTimeImmutable('2026-12-31 23:05:00 UTC');
    $templates = new Templates($dry);
    $previews = $templates->previews();
    check($templates->render('', []) === null, 'No greeting without tickets');
    foreach ($previews as $variant => $mail) {
        check(str_contains($mail['html'], 'max-width:620px') && str_contains($mail['html'], '<!--[if mso]>')
            && str_contains($mail['html'], 'prefers-reduced-motion') && !str_contains($mail['html'], 'Vorschau anpassen'), 'Layout');
        check(substr_count($mail['html'], 'data:image/gif;base64,') === 2, 'Animated fireworks');
        foreach (['Hallo Anna,', 'Eröffnungssitzung', '19:30 Uhr', '14:00 Uhr', 'Helau!'] as $text) {
            check(str_contains($mail['html'], $text) && str_contains($mail['text'], $text), 'Parity ' . $text);
        }
        check(str_contains($mail['text'], 'Ein Tipp von uns') === ($variant === 'account'), 'Dashboard tip');
    }
    check(!Campaign::finished(['window' => 'open', 'complete' => false]), 'Incomplete batch');
    check(Campaign::finished(['window' => 'expired']) && !Campaign::finished(['window' => 'early']), 'Expiry');
    echo "PASS time, preview and parity\n";

    $db->setQuery("INSERT INTO #__users (id,name,username,email,block,params,registerDate) VALUES
        (11,'Anna','anna','account@example.invalid',0,'{}','2026-12-01'),
        (12,'Max','max','mixed@example.invalid',0,'{}','2026-12-01'),
        (13,'Alex','alex','registration@example.invalid',0,'{}','2026-12-01'),
        (14,'Lin','lin','blocked@example.invalid',1,'{}','2026-12-01')")->execute();
    $db->setQuery("INSERT INTO #__dpcalendar_events (id,title,start_date,end_date,state,all_day) VALUES
        (1,'Eröffnungssitzung','2027-01-23 18:30:00','2027-01-23 22:30:00',1,0),
        (2,'Karneval Alt & Jung','2027-01-31 13:00:00','2027-01-31 17:00:00',1,0),
        (3,'Canceled','2027-01-30 10:00:00','2027-01-30 11:00:00',3,0),
        (4,'Past','2026-12-31 23:00:00','2027-01-01 03:00:00',1,0),
        (5,'Wrong year','2028-01-01 00:00:00','2028-01-02 00:00:00',1,0),
        (6,'All day','2027-02-01 00:00:00','2027-02-02 00:00:00',1,1),
        (7,'Broken','2027-01-31 17:00:00','2027-01-31 13:00:00',1,0),
        (8,'Outside campaign','2027-01-31 13:00:00','2027-01-31 17:00:00',1,0)")->execute();

    // Select before seeding any buyers, bookings or tickets. Only public calendar rows are eligible.
    $db->setQuery("INSERT INTO #__categories (id,parent_id,lft,rgt,level,extension,title,alias,published,access,created_time,modified_time)
        VALUES (201,1,1,4,1,'com_dpcalendar','FCV','fcv',1,1,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
        (202,201,2,3,2,'com_dpcalendar','FCV 2027','season',1,1,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
        (203,1,5,6,1,'com_dpcalendar','Private','private',1,2,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
        (204,1,7,8,1,'com_dpcalendar','Hidden','hidden',0,1,UTC_TIMESTAMP(),UTC_TIMESTAMP())")->execute();
    $db->setQuery("UPDATE #__dpcalendar_events SET catid='202' WHERE id BETWEEN 1 AND 8")->execute();
    $db->setQuery("INSERT INTO #__dpcalendar_events (id,catid,title,start_date,end_date,state,all_day,original_id)
        VALUES (201,202,'Zweiter Termin','2027-01-31 13:00:00','2027-01-31 17:00:00',1,0,0),
        (202,202,'Erster Termin','2027-01-23 18:30:00','2027-01-23 22:30:00',1,0,0),
        (203,202,'Cancelled','2027-01-30 10:00:00','2027-01-30 11:00:00',3,0,0),
        (204,202,'Series','2027-02-01 10:00:00','2027-02-01 11:00:00',1,0,-1),
        (205,202,'All day','2027-02-02 00:00:00','2027-02-02 23:59:59',1,1,204),
        (206,203,'Private','2027-01-23 19:00:00','2027-01-23 21:00:00',1,0,0),
        (207,204,'Hidden','2027-01-23 19:00:00','2027-01-23 21:00:00',1,0,0)")->execute();
    $sample = array_replace($dry, ['mode' => 'test_send', 'test_source' => 'sample',
        'event_ids' => '201,202,201,203', 'test_start' => '2026-12-25 16:00', 'test_end' => '2026-12-25 17:00',
        'test_run_id' => str_repeat('e', 32)]);
    unset($sample['booking_ids']);
    $time = new DateTimeImmutable('2026-12-25 15:05:00 UTC');
    $runner = new TestRun($db);
    $db->sampleOnly = true;
    $report = $runner->preflight($sample, $time);
    check($report['test_source'] === 'sample' && $report['planned'] === 1 && $report['cards'] === 2
        && $report['text_only'] === 2 && !isset($report['buyers'], $report['bookings']), 'Two sample cards without bookings');
    check($runner->preflight($sample + ['booking_ids' => 'invalid'], $time) === $report, 'Hidden booking values ignored');
    check(Campaign::run(array_replace($sample, ['mode' => 'test_preflight']), $time, $db) === $report
        && Campaign::run($sample, $time, $db) === $report, 'Shared selection of sample cards');
    $emptySample = array_replace($sample, ['event_ids' => '203,204,206,207,999']);
    check($runner->preflight($emptySample, $time)['planned'] === 0
        && $runner->preflight($emptySample, $time)['cards'] === 0, 'No public event');
    check($runner->preflight(array_replace($sample, ['event_ids' => '205']), $time)['cards'] === 1, 'Series occurrence');
    check($runner->preflight($sample, new DateTimeImmutable('2027-01-31 13:00:00 UTC'))['planned'] === 0,
        'Only future events');
    $db->sampleOnly = false;
    foreach (['access=2', 'access_content=-1', 'state=0', "publish_up='2026-12-26 00:00:00'",
        "publish_down='2026-12-25 15:04:59'", "start_date='2028-01-23 18:30:00'", "title=''"] as $change) {
        $db->setQuery("UPDATE #__dpcalendar_events SET $change WHERE id=202")->execute();
        check($runner->preflight($sample, $time)['cards'] === 1, 'Excluded sample event ' . $change);
        $db->setQuery("UPDATE #__dpcalendar_events SET access=1,access_content=1,state=1,publish_up=NULL,publish_down=NULL,
            start_date='2027-01-23 18:30:00',title='Erster Termin' WHERE id=202")->execute();
    }
    $db->setQuery('UPDATE #__categories SET access=2 WHERE id=201')->execute();
    check($runner->preflight($sample, $time)['planned'] === 0, 'Restricted calendar parent');
    $db->setQuery('UPDATE #__categories SET access=1 WHERE id=201')->execute();
    foreach (['', null, 'other', 1, ['sample']] as $invalidSource) {
        try {
            Campaign::serialize(array_replace($sample, ['test_source' => $invalidSource]));
            check(false, 'Invalid source');
        } catch (InvalidArgumentException $error) {
            check($error->getMessage() === 'TEST_SOURCE', 'Invalid source rejected');
        }
    }
    foreach ([['event_ids' => ''], ['test_source' => 'bookings']] as $invalid) {
        try {
            Campaign::serialize(array_replace($sample, $invalid));
            check(false, 'Missing required IDs');
        } catch (InvalidArgumentException $error) {
            check(in_array($error->getMessage(), ['EVENT_IDS', 'BOOKING_IDS'], true), 'Required IDs by source');
        }
    }
    check(Campaign::serialize($sample + ['booking_ids' => 'invalid']) !== '', 'Hidden values do not prevent saving');
    echo "PASS sample selection without bookings, public calendar, event and source checks\n";

    $seed = static function (int $id, string $address, int $event, string $name = 'Anna', int $owner = 0,
        string $source = 'guest', string $payment = 'paid', int $ticketState = 1) use ($db): void {
        $uid = 'fixture-' . $id;
        $capture = ['id' => 'cap' . $id, 'status' => 'COMPLETED', 'final_capture' => true,
            'amount' => ['value' => '12.00', 'currency_code' => 'EUR'],
            'links' => [['href' => 'https://api-m.paypal.com/v2/payments/captures/cap' . $id]]];
        if ($payment === 'partial') {
            $capture['status'] = 'PARTIALLY_REFUNDED';
        }
        if ($payment === 'mismatch') {
            $capture['amount']['value'] = '1.00';
        }
        $order = ['status' => 'COMPLETED', 'intent' => 'CAPTURE',
            'purchase_units' => [['invoice_number' => $uid, 'payments' => ['captures' => [$capture]]]]];
        if ($payment === 'sandbox_valid') {
            $capture['links'][0]['href'] = 'https://api-m.sandbox.paypal.com/v2/payments/captures/cap' . $id;
            $capture['seller_receivable_breakdown'] = ['gross_amount' => $capture['amount']];
            $order['id'] = 'order' . $id;
            $order['purchase_units'][0] = ['invoice_number' => (string) (910000 + $id),
                'description' => '[' . $id . '] Fixture', 'payments' => ['captures' => [$capture]]];
        }
        $raw = $payment === 'transaction_only' ? '' : json_encode($order, JSON_THROW_ON_ERROR);
        $state = match ($payment) { 'pending' => 3, 'cancelled' => 6, 'refund' => 7, default => 1 };
        $provider = in_array($payment, ['sandbox', 'sandbox_valid'], true) ? 'paypal-2' : 'paypal-1';
        $db->setQuery('INSERT INTO #__dpcalendar_bookings (id,uid,email,first_name,name,user_id,state,price,currency,'
            . 'payment_provider,transaction_id,txn_type,txn_currency,gross_amount,raw_data) VALUES ('
            . implode(',', [$id, $db->quote($uid), $db->quote($address . '@example.invalid'), $db->quote($name),
                "'Test'", $owner, $state, "12,'EUR'", $db->quote($provider), $db->quote($capture['id']),
                "'paypal','EUR',12", $db->quote($raw)]) . ')')->execute();
        $db->setQuery("INSERT INTO #__dpcalendar_tickets (booking_id,event_id,uid,user_id,price,state,email)
            VALUES ($id,$event,'ticket$id',$owner,12,$ticketState,'holder@example.invalid')")->execute();
        $actor = $source === 'authenticated' ? $owner : 0;
        $proof = ['version' => 2, 'acceptedAt' => '2026-12-20 12:00:00', 'eventIds' => [$event],
            'cartRevision' => 1, 'provider' => ['id' => $provider, 'currency' => 'EUR', 'total' => 12],
            'bookingOwner' => ['source' => $source, 'actorId' => $actor, 'userId' => $source === 'guest' ? 0 : $owner]];
        $snapshot = $source === 'missing' ? '' : json_encode($proof, JSON_THROW_ON_ERROR);
        $db->setQuery("INSERT INTO #__copymypage_ticket_carts (booking_id,user_id,status,token_hash,created,modified,expires_at,terms_accepted_at,terms_snapshot,revision,payment_provider)
            VALUES ($id,$actor,1,'fixture$id','2026-12-20','2026-12-20','2026-12-21','2026-12-20 12:00:00',"
            . $db->quote($snapshot) . ",2,'$provider')")->execute();
    };
    $seed(1, 'guest', 2);
    $seed(2, 'GUEST', 1);
    $seed(3, 'guest', 1);
    $seed(4, 'account', 1, 'Anna', 11, 'authenticated');
    $seed(5, 'mixed', 1, 'Max', 12, 'authenticated');
    $seed(6, 'mixed', 2, 'Max');
    $seed(7, 'registration', 2, 'Alex', 13, 'checkout-registration');
    $seed(8, 'later', 1, 'Anna', 11, 'guest');
    $seed(9, 'missing', 1, 'Anna', 11, 'missing');
    $seed(10, 'blocked', 1, 'Lin', 14, 'authenticated');
    $seed(11, 'nameless', 6, '');
    $seed(12, 'special', 1, 'Änne & <Test>');
    $seed(13, 'conflict', 1, 'Anna');
    $seed(14, 'conflict', 2, 'Max');
    $seed(15, 'invalid address', 1);
    foreach (['pending', 'cancelled', 'refund', 'partial', 'sandbox', 'transaction_only', 'mismatch'] as $n => $payment) {
        $seed(16 + $n, $payment, 1, 'Anna', 0, 'guest', $payment);
    }
    foreach ([3, 4, 5, 7, 8] as $n => $event) {
        $seed(23 + $n, 'event' . $event, $event);
    }
    $seed(28, 'cancelled-ticket', 1, 'Anna', 0, 'guest', 'paid', 6);
    $db->setQuery("INSERT INTO #__dpcalendar_tickets (booking_id,event_id,uid,user_id,price,state)
        VALUES (1,2,'second',0,12,1), (1,1,'invalid',0,12,7)")->execute();
    $selection = new Recipients($db);
    $ids = Campaign::eventIds($dry);
    $result = $selection->collect($ids, $now);
    check($result['counts'] === ['eligible' => 9, 'approved' => 0, 'missing' => 9, 'revoked' => 0,
        'unsubscribed' => 0, 'ambiguous' => 1, 'invalid_address' => 1, 'invalid_ticket_or_event' => 5,
        'unpaid' => 2, 'refunded' => 2, 'test' => 1, 'unclear_payment' => 2], 'Selection ' . json_encode($result['counts']));
    $buyers = $result['buyers'];
    $render = static function (string $key) use ($buyers, $templates): array {
        $buyer = $buyers[$key . '@example.invalid'];
        return $templates->render($buyer['firstName'], $buyer['events']);
    };
    check(count($buyers['guest@example.invalid']['events']) === 2
        && strpos($render('guest')['text'], 'Eröffnungssitzung') < strpos($render('guest')['text'], 'Karneval Alt & Jung'), 'Grouping');
    foreach (['guest', 'later', 'missing', 'blocked', 'nameless', 'special'] as $key) {
        check(!str_contains($render($key)['text'], 'Ein Tipp von uns'), 'No hint ' . $key);
    }
    foreach (['account', 'registration', 'mixed'] as $key) {
        check(str_contains($render($key)['text'], 'Ein Tipp von uns'), 'Account ' . $key);
    }
    check(substr_count($render('mixed')['text'], 'Karneval Alt & Jung') === 1
        && substr_count($render('mixed')['text'], 'Eröffnungssitzung') === 2, 'Mixed purchases');
    check($render('nameless')['subject'] === 'Frohes neues Jahr!' && str_contains($render('nameless')['text'], 'Ganztägig'), 'No name');
    check(str_contains($render('special')['html'], 'Änne &amp; &lt;Test&gt;')
        && str_contains($render('special')['text'], 'Änne & <Test>'), 'Escaping');
    $simulated = $selection->collect($ids, $now, ['account@example.invalid' => 'approved',
        'mixed@example.invalid' => 'revoked', 'guest@example.invalid' => 'unsubscribed']);
    check($simulated['counts']['approved'] === 1 && $simulated['counts']['revoked'] === 1
        && $simulated['counts']['unsubscribed'] === 1 && $simulated['counts']['missing'] === 6, 'Consent counts');
    $decisions = ['account@example.invalid' => 'approved', 'guest@example.invalid' => 'unsubscribed',
        'mixed@example.invalid' => 'revoked', 'conflict@example.invalid' => 'approved', 'special@example.invalid' => true];
    $approved = $selection->collectApproved($ids, $now, $decisions);
    check(array_keys($approved['buyers']) === ['account@example.invalid']
        && $approved['counts'] === $simulated['counts'], 'Only a valid and unambiguous approval passes');
    check($selection->collectApproved($ids, $now, [])['buyers'] === [], 'Missing approvals block all recipients');
    $decisions['account@example.invalid'] = 'revoked';
    check($selection->collectApproved($ids, $now, $decisions)['buyers'] === [], 'Revocation removes the buyer');
    foreach ([['approved', 'revoked'], 'APPROVED', true, null] as $conflict) {
        check(!$selection->collectApproved($ids, $now, ['account@example.invalid' => $conflict])['buyers'],
            'Conflicting or malformed consent');
    }
    $guest = ['guest@example.invalid' => 'approved'];
    $guestSelection = $selection->collectApproved($ids, $now, $guest);
    check(array_keys($guestSelection['buyers']) === array_keys($guest)
        && array_column($guestSelection['buyers']['guest@example.invalid']['events'], 'id') === [1, 2],
        'One buyer with repeated purchases, duplicate tickets and chronological events');
    check(!$selection->collectApproved($ids, $now, ['holder@example.invalid' => 'approved'])['buyers'],
        'A ticket holder cannot approve on behalf of a buyer');
    $db->setQuery("UPDATE #__dpcalendar_bookings SET email='guest@example.invalid' WHERE id IN (16,18,20,21,26,27)")->execute();
    $db->setQuery('UPDATE #__dpcalendar_tickets SET event_id=6 WHERE booking_id IN (16,18,20,21)')->execute();
    check($selection->collectApproved($ids, $now, $guest) == $guestSelection,
        'Unpaid, refunded, sandbox, unproven, invalid and unselected dates are excluded even for an approved buyer');
    foreach (["catid='203'", "catid='204'", "catid='999'", "catid='202x'", "access=2", "access_content=-1",
        "state=0", "publish_up='2027-01-02 00:00:00'", "publish_down='2026-12-31 00:00:00'", "original_id=-1"] as $change) {
        $db->setQuery("UPDATE #__dpcalendar_events SET $change WHERE id=2")->execute();
        check(!$selection->collectApproved([2], $now, $guest)['buyers']
            && !$selection->sampleEvents([2], $now), 'Booked event visibility ' . $change);
        $db->setQuery("UPDATE #__dpcalendar_events SET catid='202',access=1,access_content=1,state=1,
            publish_up=NULL,publish_down=NULL,original_id=0 WHERE id=2")->execute();
    }
    foreach (['access=2', 'published=0'] as $change) {
        $db->setQuery("UPDATE #__categories SET $change WHERE id=201")->execute();
        check(!$selection->collectApproved($ids, $now, $guest)['buyers'], 'Restricted parent calendar ' . $change);
        $db->setQuery('UPDATE #__categories SET access=1,published=1 WHERE id=201')->execute();
    }
    $early = new DateTimeImmutable('2026-12-29 12:00:00 UTC');
    $inspection = Campaign::buyerPreflight($dry, $early, $db);
    check($inspection['window'] === 'early' && $inspection['selection_only'] === true
        && $inspection['consent_source'] === 'unconfigured' && $inspection['eligible'] === 10
        && $inspection['approved'] === 0 && $inspection['planned'] === 0
        && $inspection['missing'] === $inspection['eligible']
        && !isset($inspection['buyers']) && !str_contains(json_encode($inspection, JSON_THROW_ON_ERROR), '@'),
        'Anonymous buyer inspection before the delivery window');
    check(Campaign::run($dry, $early, $db) === ['mode' => 'dry_run', 'window' => 'early'], 'Regular time gate');
    $forged = array_replace($dry, ['test_source' => 'sample', 'booking_ids' => '1', 'consent_source' => 'approved',
        'approved' => 1, 'planned' => 1, 'decisions' => $guest, 'recipient' => 'holder@example.invalid']);
    check(Campaign::buyerPreflight($forged, $early, $db) === $inspection, 'Task parameters cannot supply consent');
    $empty = Campaign::buyerPreflight(array_replace($forged, ['event_ids' => '201,202']), $early, $db);
    check($empty['eligible'] === 0 && $empty['planned'] === 0, 'No sample fallback for public events without bookings');
    echo "PASS explicit approvals, public calendars, buyer binding and early anonymous inspection\n";
    $report = Campaign::run($dry, $now, $db);
    check($report['messages'] === 9 && $report['cards'] === 11 && $report['approved'] === 0
        && $report['consent_source'] === 'unconfigured' && $report['planned'] === 0, 'Dry run');
    check(Campaign::run($dry, $now, $db) === $report && Campaign::finished($report), 'Repeatable dry run');
    echo 'PASS recipients ', json_encode($report), "\n";
    $before = $db->setQuery('SELECT COUNT(*) FROM #__dpcalendar_bookings')->loadResult();
    $db->setQuery("UPDATE #__scheduler_tasks SET state=1, next_execution='2026-01-01 00:00:00'")->execute();
    $openTask = $scheduler->getTask(['includeCliExclusive' => false]);
    check($openTask instanceof Task, 'Dry run lock');
    check($scheduler->getTask(['id' => $data['id'], 'bypassScheduling' => true]) === null, 'Parallel start blocked');
    check($openTask->run(), 'Automatic dry run');
    $expected = Campaign::window(new DateTimeImmutable('now')) === 'early' ? 1 : 0;
    check((int) $db->setQuery('SELECT state FROM #__scheduler_tasks')->loadResult() === $expected, 'Completion state');
    check($before === $db->setQuery('SELECT COUNT(*) FROM #__dpcalendar_bookings')->loadResult(), 'No booking changes');
    echo "PASS Joomla locking and task state\n";

    $sql = file_get_contents($pluginRoot . '/task/copymypage/src/Mailing/sql/test-runs.mysql.sql');
    check(str_contains($sql, 'CREATE TABLE IF NOT EXISTS ' . chr(96) . '#__copymypage_mailing_test_runs' . chr(96)), 'Migration');
    $db->setQuery($sql)->execute();
    $tables[] = 'copymypage_mailing_test_runs';
    $db->setQuery($sql)->execute();
    $countRuns = static fn(): int => (int) $db->setQuery('SELECT COUNT(*) FROM #__copymypage_mailing_test_runs')->loadResult();
    check($countRuns() === 0, 'Initial test ledger');

    // Use Joomla's actual administrator test endpoint with a synthetic session, user and task.
    $admin = new Joomla\CMS\Application\AdministratorApplication(new Joomla\Input\Input(), $settings, null, $container);
    $admin->setDispatcher($dispatcher);
    $admin->setSession($app->getSession());
    $admin->loadLanguage($language);
    $admin->loadIdentity($user);
    $admin->getInput()->set('id', $data['id']);
    $admin->getInput()->set('params', array_replace($forged, ['event_ids' => '201,202']));
    $runnerPlugin = new Joomla\Plugin\System\ScheduleRunner\Extension\ScheduleRunner(['name' => 'schedulerunner', 'type' => 'system']);
    $runnerPlugin->setApplication($admin);
    $runnerPlugin->setDispatcher($dispatcher);
    $mailRequests = 0;
    $container->share(Joomla\CMS\Mail\MailerFactoryInterface::class, static function () use (&$mailRequests): never {
        ++$mailRequests;
        throw new RuntimeException('Unexpected mailer request');
    });
    $db->setQuery('UPDATE #__scheduler_tasks SET state=0, params=' . $db->quote(Campaign::serialize($forged)))->execute();
    $taskState = static fn() => $db->setQuery('SELECT state,params,locked FROM #__scheduler_tasks')->loadAssoc();
    $before = $taskState();
    $businessTables = ['dpcalendar_events', 'dpcalendar_bookings', 'dpcalendar_tickets', 'copymypage_ticket_carts', 'users'];
    $snapshot = static fn() => $connection->query('CHECKSUM TABLE ' . implode(', ', array_map(
        static fn(string $table): string => $prefix . $table, $businessTables
    )))->fetch_all();
    $business = $snapshot();
    $manualRun = static function (User $identity) use ($admin, $runnerPlugin): array {
        $admin->loadIdentity($identity);
        $admin->getSession()->set('user', $identity);
        $admin->getInput()->server->set('HTTP_X_CSRF_TOKEN', Joomla\CMS\Session\Session::getFormToken());
        $event = new Event('onAjaxRunSchedulerTest');
        $runnerPlugin->runTestCron($event);

        return $event->getArgument('result');
    };
    Factory::$application = $admin;
    $plugin->setApplication($admin);
    try {
        $result = $manualRun($user);
        $output = $result['output'] ?? '';
        $expected = Campaign::buyerPreflight($dry, new DateTimeImmutable('now'), $db);
        check($result['status'] === Joomla\Component\Scheduler\Administrator\Task\Status::OK
            && json_decode($output, true, 512, JSON_THROW_ON_ERROR) === $expected
            && !preg_match('/@|fixture-|holder|Anna|booking_id|event_id|ticket_id|transaction_id/', $output),
            'Anonymous disabled administrator run');
        $restricted = new class extends User {
            public function authorise($action, $assetname = null) { return $action === 'core.testrun'; }
        };
        $restricted->id = 208;
        $restricted->guest = 0;
        $reads = $db->buyerReads;
        $denied = $manualRun($restricted);
        check($denied['status'] === Joomla\Component\Scheduler\Administrator\Task\Status::KNOCKOUT
            && !isset($denied['output']), 'No buyer inspection without scheduler management permission');
        $unprivileged = new class extends User {
            public function authorise($action, $assetname = null) { return $action === 'core.manage'; }
        };
        $unprivileged->id = 209;
        $unprivileged->guest = 0;
        try {
            $manualRun($unprivileged);
            check(false, 'Joomla must reject a user without task test rights');
        } catch (Exception $error) {
            check($error->getCode() === 403, 'Missing task test rights');
        }
        $admin->loadIdentity($user);
        $admin->getSession()->set('user', $user);
        $plugin->setApplication($app);
        $siteRun = $scheduler->getTask(['id' => $data['id'], 'allowDisabled' => true, 'bypassScheduling' => true]);
        check($siteRun instanceof Task && !$siteRun->run() && !isset($siteRun->getContent()['output']),
            'No buyer inspection on the site client');
        check($db->buyerReads === $reads, 'Unauthorized starts never query buyers');
    } finally {
        $plugin->setApplication($app);
        Factory::$application = $app;
        $app->getSession()->set('user', $user);
    }
    check((int) $before['state'] === 0 && $before === $taskState() && $snapshot() === $business
        && $countRuns() === 0 && $mailRequests === 0, 'No state change, reservation, mail or buyer data mutation');
    echo 'PASS disabled scheduler, permissions, no mail or reservation ', $output, "\n";

    // Model only. A durable claim precedes the simulated delivery. An unresolved claim stays blocked.
    $connection->query("CREATE TABLE {$prefix}simulation (campaign varchar(50), address varchar(100),
        status varchar(12), PRIMARY KEY(campaign,address)) ENGINE=InnoDB");
    $tables[] = 'simulation';
    $other = new mysqli($config->host, $config->user, $config->password, $config->db);
    $claim = static function (mysqli $db, string $address) use ($prefix): bool {
        $statement = $db->prepare("INSERT IGNORE INTO {$prefix}simulation VALUES (?, ?, 'unknown')");
        $statement->execute([Campaign::ID, $address]);
        return $statement->affected_rows === 1;
    };
    $addresses = array_keys($buyers);
    check($claim($connection, $addresses[0]) && !$claim($other, $addresses[0]), 'Competing claims');
    $simulatedDeliveries = 0;
    $passes = 0;
    do {
        $processed = 0;
        ++$passes;
        foreach ($addresses as $address) {
            if (!$claim($other, $address)) {
                continue;
            }
            $statement = $other->prepare("UPDATE {$prefix}simulation SET status='done' WHERE campaign=? AND address=?");
            $statement->execute([Campaign::ID, $address]);
            ++$simulatedDeliveries;
            if (++$processed === 3) {
                break;
            }
        }
        check($passes <= 4, 'Batch did not terminate');
        check(Campaign::finished(['window' => 'open', 'complete' => $processed === 0]) === ($processed === 0),
            'Finish only after complete processing');
    } while ($processed > 0);
    check($simulatedDeliveries === 8 && $passes === 4, 'Batches and unknown status');
    foreach ($addresses as $address) {
        check(!$claim($connection, $address), 'Restart must not deliver twice');
    }
    check((int) $connection->query("SELECT COUNT(*) FROM {$prefix}simulation WHERE status='unknown'")->fetch_row()[0] === 1,
        'Unresolved status stays blocked');
    $other->close();
    echo "PASS simulated batches, parallel claims and restart\n";

    // Exercise a page boundary with a repeated address spanning two pages.
    for ($i = 29; $i <= 104; ++$i) {
        $seed($i, 'page' . $i, 1);
    }
    $seed(105, 'guest', 2);
    $paged = $selection->collect($ids, $now);
    check($paged['counts']['eligible'] === 85 && count($paged['buyers']['guest@example.invalid']['events']) === 2, 'Pagination');
    echo "PASS pagination\n";
    if ($approvalHome !== null) {
        check(mkdir(JPATH_ROOT . '/images'), 'Synthetic images directory');
        $createdImages = true;
    }
    $mediaDir = JPATH_ROOT . '/images/' . $prefix;
    check(path207(dirname($mediaDir)) === path207(JPATH_ROOT) . '/images' && mkdir($mediaDir), 'Isolated image path');
    $media = 'images/' . $prefix . '/';
    foreach (['red' => [240, 20, 20], 'blue' => [20, 20, 240], 'green' => [20, 240, 20]] as $color => $rgb) {
        $image = imagecreatetruecolor(300, 300);
        imagefill($image, 0, 0, imagecolorallocate($image, ...$rgb));
        $mediaFiles[] = $mediaDir . '/' . $color . '.png';
        check(imagepng($image, $mediaDir . '/' . $color . '.png'), 'Fixture image');
    }
    $mediaFiles[] = $mediaDir . '/broken.jpg';
    file_put_contents($mediaDir . '/broken.jpg', 'invalid image');
    $images = new EventImages();
    $red = $media . 'red.png#joomlaImage://local-images/' . $prefix . '/red.png?width=300&height=300';
    $blue = $media . 'blue.png';
    $green = $media . 'green.png';
    $bad = $media . 'broken.jpg';
    $intro = $images->resolve((object) ['image_intro' => $red, 'image_full' => $blue], 'Fallback');
    check($intro['source'] === 'intro' && $intro['alt'] === 'Fallback', 'Joomla fragment and priority');
    check($images->resolve(['image_intro' => Joomla\CMS\Uri\Uri::root() . $blue], 'Local')['source'] === 'intro', 'Local absolute URL');
    foreach (['https://example.invalid/' . $blue, '//example.invalid/' . $blue, 'images/../configuration.php',
        'images/%2e%2e/' . $blue, 'data:image/png;base64,abc', 'php://filter', 'C:/image.jpg', $bad] as $path) {
        check($images->resolve(['image_intro' => $path], 'Rejected') === null, 'Unsafe image');
    }
    $full = $images->resolve(json_encode(['image_intro' => $bad, 'image_full' => $blue]), 'Fallback');
    check($full['source'] === 'full' && $full['bytes'] !== $intro['bytes'], 'Full fallback');
    check(getimagesizefromstring($full['bytes'])[0] === 120 && getimagesizefromstring($full['bytes'])[1] === 80, 'Thumbnail');
    echo "PASS media paths and priority\n";

    $setEvent = static function (int $id, string $title, string $start, array $images) use ($db): void {
        $db->setQuery('UPDATE #__dpcalendar_events SET title=' . $db->quote($title)
            . ', start_date=' . $db->quote($start) . ', images=' . $db->quote(json_encode($images, JSON_THROW_ON_ERROR))
            . ', capacity=1 WHERE id=' . $id)->execute();
    };
    $setEvent(4, 'Past', '2026-12-24 18:30:00', []);
    $setEvent(1, 'Gleicher Titel', '2027-01-23 18:30:00', ['image_intro' => $red, 'image_intro_alt' => 'Rot "A" & B']);
    $setEvent(2, 'Gleicher Titel', '2027-01-31 13:00:00', ['image_intro' => $bad, 'image_full' => $blue, 'image_full_alt' => 'Blau']);
    $seed(110, 'sandbox', 2, 'Test', 0, 'guest', 'sandbox_valid');
    $seed(111, 'sandbox', 1, 'Test', 0, 'guest', 'sandbox_valid');
    $seed(112, 'sandbox', 1, 'Test', 0, 'guest', 'sandbox_valid');
    $seed(113, 'sandbox', 3, 'Test', 0, 'guest', 'sandbox_valid');
    $seed(114, 'sandbox', 4, 'Test', 0, 'guest', 'sandbox_valid');
    $seed(115, 'other', 1, 'Max', 0, 'guest', 'sandbox_valid');
    $seed(116, 'mixed', 1, 'Max', 12, 'authenticated', 'sandbox_valid');
    $seed(117, 'mixed', 2, 'Max', 0, 'guest', 'sandbox_valid');
    $seed(118, 'registration', 2, 'Alex', 13, 'checkout-registration', 'sandbox_valid');
    $seed(119, 'sandbox', 6, 'Test', 0, 'guest', 'sandbox_valid');
    $seed(120, 'sandbox', 1, 'Test', 0, 'guest', 'sandbox_valid', 6);
    $db->setQuery("INSERT INTO #__dpcalendar_tickets (booking_id,event_id,uid,user_id,price,state)
        VALUES (111,1,'extra',0,12,1)")->execute();

    $test = array_replace($dry, ['mode' => 'test_send', 'booking_ids' => '110, 111, 112, 113, 114, 120',
        'event_ids' => '1,2,3,4,6,8', 'test_start' => '2026-12-25 16:00', 'test_end' => '2026-12-25 17:00',
        'test_run_id' => str_repeat('a', 32)]);
    $clock = static fn() => $time;
    $preflight = $runner->preflight($test, $time);
    check($preflight['test_source'] === 'bookings' && !array_key_exists('test_source', $test)
        && $preflight['planned'] === 1 && $preflight['bookings'] === 6 && $preflight['cards'] === 2
        && $preflight['intro'] === 1 && $preflight['full'] === 1 && $preflight['invalid_ticket_or_event'] === 3,
        'Test preflight ' . json_encode($preflight));
    check($countRuns() === 0, 'Preflight writes no reservation');
    $testBuyer = $selection->testSelection([1, 2, 8], [110, 111, 112], $time)['buyers']['sandbox@example.invalid'];
    check(array_column($testBuyer['events'], 'id') === [1, 2], 'Distinct event IDs');
    $cards = $templates->render($testBuyer['firstName'], $testBuyer['events'], true);
    check(substr_count($cards['html'], 'Gleicher Titel') === 2 && str_contains($cards['html'], 'Rot &quot;A&quot; &amp; B')
        && !str_contains($cards['html'], 'Ein Tipp von uns'), 'Titles and alt escaping');
    check(strpos($cards['text'], '23. Januar') < strpos($cards['text'], '31. Januar')
        && str_contains($cards['text'], '19:30 Uhr') && str_contains($cards['text'], '14:00 Uhr'), 'Time and order');
    $matches = [];
    preg_match_all('~<tr class="event-card">.*?src="cid:([^"]+)".*?</tr>~s', $cards['html'], $matches);
    check(count($matches[1]) === 2 && $cards['parts'][$matches[1][0]]['bytes'] === $intro['bytes']
        && $cards['parts'][$matches[1][1]]['bytes'] === $full['bytes'], 'Correct image per event');
    $mixed = $selection->testSelection([1, 2], [116, 117], $time)['buyers']['mixed@example.invalid'];
    check(array_column($mixed['events'], 'account') === [true, false], 'Mixed account eligibility');
    $reg = $selection->testSelection([2], [118], $time)['buyers']['registration@example.invalid'];
    check($reg['events'][0]['account'], 'Checkout registration');
    $day = $selection->testSelection([6], [119], $time)['buyers']['sandbox@example.invalid'];
    check(str_contains($templates->render('Test', $day['events'])['text'], 'Ganztägig'), 'All-day event');
    foreach (['1', '16', '17', '18', '19', '20', '21', '22', '110, 115', '110, 1', '999', '113', '114', '120'] as $idsRejected) {
        check($runner->preflight(array_replace($test, ['booking_ids' => $idsRejected]), $time)['planned'] === 0,
            'Rejected selection ' . $idsRejected);
    }
    $setEvent(1, 'Eröffnungssitzung', '2027-01-23 18:30:00', ['image_intro' => 'https://example.invalid/image.jpg']);
    $without = $selection->testSelection([1], [111], $time)['buyers']['sandbox@example.invalid'];
    $textOnly = $templates->render('Test', $without['events'], true);
    check(!str_contains($textOnly['html'], 'class="event-photo"') && count($textOnly['parts']) === 3, 'No sample substitution');
    $setEvent(1, 'Gleicher Titel', '2027-01-23 18:30:00', ['image_intro' => $blue]);
    $shared = $selection->testSelection([1, 2], [110, 111], $time)['buyers']['sandbox@example.invalid'];
    $duplicate = $templates->render('Test', $shared['events'], true);
    check(count($duplicate['parts']) === 4 && substr_count($duplicate['html'], 'cid:' . hash('sha256', $full['bytes'])) === 2, 'Image deduplication');
    echo "PASS selected sandbox purchases, images, dates and dashboard\n";
    $proofRow = $db->setQuery('SELECT raw_data FROM #__dpcalendar_bookings WHERE id=110')->loadResult();
    $proof = json_decode($proofRow, true, 512, JSON_THROW_ON_ERROR);
    $brokenProofs = [];
    foreach (['status', 'invoice', 'capture', 'currency', 'gross', 'refund', 'environment', 'order', 'description'] as $fault) {
        $copy = $proof;
        $unit = &$copy['purchase_units'][0];
        $capture = &$unit['payments']['captures'][0];
        match ($fault) {
            'status' => $copy['status'] = 'APPROVED',
            'invoice' => $capture['invoice_id'] = 'invalid',
            'capture' => $capture['id'] = 'other',
            'currency' => $capture['amount']['currency_code'] = 'USD',
            'gross' => $capture['seller_receivable_breakdown']['gross_amount']['value'] = '13.00',
            'refund' => $unit['payments']['refunds'] = [['status' => 'COMPLETED']],
            'environment' => $capture['links'][] = ['href' => 'https://api-m.paypal.com/v2/payments/captures/cap110'],
            'order' => $copy['id'] = '',
            'description' => $unit['description'] = '[111] Fixture',
        };
        unset($capture, $unit);
        $brokenProofs[$fault] = json_encode($copy, JSON_THROW_ON_ERROR);
    }
    foreach ($brokenProofs as $fault => $raw) {
        $db->setQuery('UPDATE #__dpcalendar_bookings SET raw_data=' . $db->quote($raw) . ' WHERE id=110')->execute();
        check($runner->preflight($test, $time)['planned'] === 0, 'Contradictory sandbox proof ' . $fault);
    }
    $db->setQuery('UPDATE #__dpcalendar_bookings SET raw_data=' . $db->quote($proofRow) . ' WHERE id=110')->execute();
    foreach (['invoice', 'capture', 'description'] as $index => $fault) {
        $id = 121 + $index;
        $seed($id, 'unclear' . $id, 1, 'Test', 0, 'guest', 'sandbox_valid');
        $raw = $db->setQuery("SELECT raw_data FROM #__dpcalendar_bookings WHERE id=$id")->loadResult();
        $invalid = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $unit = &$invalid['purchase_units'][0];
        match ($fault) {
            'invoice' => $unit['payments']['captures'][0]['invoice_id'] = 'mismatch',
            'capture' => $unit['payments']['captures'][0]['id'] = 'mismatch',
            'description' => $unit['description'] = '[999] Fixture',
        };
        unset($unit);
        $db->setQuery('UPDATE #__dpcalendar_bookings SET raw_data=' . $db->quote(json_encode($invalid, JSON_THROW_ON_ERROR))
            . " WHERE id=$id")->execute();
        $rejected = $runner->preflight(array_replace($test, ['booking_ids' => (string) $id]), $time);
        check($rejected['planned'] === 0 && $rejected['unclear_payment'] === 1, 'Unresolved sandbox payment ' . $fault);
    }
    echo "PASS three unresolved synthetic sandbox cases\n";
    $route = ['option' => 'com_ajax', 'plugin' => 'RunSchedulerWebcron', 'group' => 'system', 'format' => 'json'];
    $server = ['HTTP_HOST' => 'test.copymypage.de', 'SERVER_NAME' => 'test.copymypage.de',
        'REQUEST_METHOD' => 'POST', 'HTTPS' => 'on', 'SCRIPT_NAME' => '/index.php'];
    $post = ['hash' => 'SyntheticKey207'];
    check(TestApproval::requestMatches($server, $route, $post, $post['hash']), 'Webcron request');
    foreach ([['HTTP_HOST' => 'other.invalid'], ['SERVER_NAME' => 'localhost'], ['HTTPS' => 'off'],
        ['REQUEST_METHOD' => 'GET'], ['SCRIPT_NAME' => '/administrator/index.php']] as $invalid) {
        check(!TestApproval::requestMatches(array_replace($server, $invalid), $route, $post, $post['hash']), 'Wrong context');
    }
    check(!TestApproval::requestMatches($server, $route + ['id' => 1], $post, $post['hash'])
        && !TestApproval::requestMatches($server, $route, $post + ['id' => 0], $post['hash'])
        && !TestApproval::requestMatches($server, $route, $post, 'WrongKey')
        && !TestApproval::webcron($app), 'No direct webcron or CLI');
    $address = 'mailbox@example.invalid';
    $private = ['site' => 'test.copymypage.de', 'root' => $root, 'task_id' => $data['id'],
        'run_id' => $test['test_run_id'], 'recipient' => $address];
    $private['signature'] = hash_hmac('sha256', json_encode([...array_values($private), Campaign::serialize($test)],
        JSON_THROW_ON_ERROR), 'fixture207');
    check(TestApproval::verify($private, $root, 'fixture207', $data['id'], $test) === $address, 'Test approval');
    check(TestApproval::verify($private, $dev, 'fixture207', $data['id'], $test) === null
        && TestApproval::verify($private, $root, 'other', $data['id'], $test) === null
        && TestApproval::verify($private, $root, 'fixture207', $data['id'] + 1, $test) === null
        && TestApproval::verify($private, $root, 'fixture207', $data['id'], array_replace($test, ['booking_ids' => '110'])) === null,
        'Approval bound to site, installation, task and parameters');
    foreach (['bad', 'two@example.invalid,other@example.invalid', $address . "\r\nBcc: other@example.invalid"] as $badAddress) {
        check(!TestApproval::validAddress($badAddress), 'Invalid address');
    }
    foreach (['booking_ids' => '0', 'event_ids' => '1,invalid', 'test_start' => '2026-03-29 02:30',
        'test_end' => '2026-12-25 16:00', 'test_run_id' => 'unapproved'] as $name => $value) {
        try {
            Campaign::serialize(array_replace($test, [$name => $value]));
            check(false, 'Invalid test parameters');
        } catch (InvalidArgumentException $expected) {
            check(true, 'Rejected test parameter');
        }
    }
    foreach (['test_source', 'booking_ids', 'test_start', 'test_end', 'test_run_id'] as $name) {
        check($form->getField($name, 'params') !== false, 'Test form field ' . $name);
    }
    $filteredTest = $form->filter(['type' => Campaign::TYPE, 'params' => $test]);
    check($filteredTest['params']['mode'] === 'test_send' && $filteredTest['params']['test_run_id'] === $test['test_run_id'],
        'Test mode filter');
    $sample['main'] = $test['main'];
    $sample['card'] = $test['card'];
    $sample['dashboard'] = $test['dashboard'];
    $sample['event_ids'] = '201,202,201,203';
    $changeSource = static function (array $params) use ($data, $model, $factory, $forms, $db, $user): array {
        $save = array_replace($data, ['state' => 0, 'params' => $params]);
        check($model->save($save), 'Save source');
        $reopen = new TaskModel(['ignore_request' => true], $factory, $forms);
        $reopen->setDatabase($db);
        $reopen->setCurrentUser($user);
        $reopen->getState();
        $reopen->setState('task.id', $data['id']);
        $item = $reopen->getItem($data['id']);
        $form = $reopen->getForm();
        check($item->params === json_decode(Campaign::serialize($params), true, 512, JSON_THROW_ON_ERROR)
            && $form->getField('test_source', 'params')->value === ($params['test_source'] ?? 'bookings'),
            'Reopen source and preserve parameters');

        return $item->params;
    };
    $changeSource($test);
    $changeSource(array_replace($sample, ['mode' => 'test_preflight']));
    $savedSample = $changeSource($sample);
    check(!isset($savedSample['booking_ids']) && $savedSample['notifications'] === Campaign::NOTIFICATIONS,
        'Sample without booking IDs');
    $sampleTask = $scheduler->getTask(['id' => $data['id'], 'allowDisabled' => true, 'bypassScheduling' => true]);
    check($sampleTask instanceof Task && $sampleTask->run() && $countRuns() === 0, 'Manual sample is preflight only');
    $sampleReport = json_decode($sampleTask->getContent()['output'] ?? '', true, 512, JSON_THROW_ON_ERROR);
    check($sampleReport['selection_only'] === true && $sampleReport['test_source'] === 'sample'
        && !str_contains(json_encode($sampleReport), 'Erster Termin'), 'Anonymous source and selection report');
    $changeSource($test + ['test_source' => 'bookings']);
    check(!$model->save(array_replace($data, ['params' => array_replace($sample, ['test_source' => 'other'])])),
        'Unknown source rejected on save');
    check(!$model->save(array_replace($data, ['params' => array_replace($sample, ['test_source' => 'bookings'])])),
        'Missing bookings rejected on switch');
    $data['params'] = $test;
    check($model->save($data), 'Save test mode');
    $storedTest = $db->setQuery('SELECT params FROM #__scheduler_tasks')->loadResult();
    check($storedTest === Campaign::serialize($test) && !str_contains($storedTest, 'base64,')
        && !str_contains($storedTest, $address), 'Stored test configuration');
    echo 'PASS test configuration bytes ', strlen($storedTest), "\n";
    check($model->save($data) && $storedTest === $db->setQuery('SELECT params FROM #__scheduler_tasks')->loadResult(),
        'Stable run after saving again');
    $manual = $scheduler->getTask(['id' => $data['id'], 'allowDisabled' => true, 'bypassScheduling' => true]);
    check($manual instanceof Task && $manual->run(), 'Manual test mode is preflight only');
    $publicReport = json_encode($manual->getContent(), JSON_THROW_ON_ERROR);
    check(str_contains($manual->getContent()['output'] ?? '', 'selection_only') && !str_contains($publicReport, 'approval_directory'),
        'No private diagnostics for site client');
    $plugin->setApplication($admin);
    $manual = $scheduler->getTask(['id' => $data['id'], 'allowDisabled' => true, 'bypassScheduling' => true]);
    check($manual instanceof Task && $manual->run(), 'Administrative preflight');
    $adminReport = $manual->getContent()['output'] ?? '';
    check(str_contains($adminReport, 'approval_directory') && str_contains($adminReport, 'not_configured')
        && !str_contains($adminReport, $address) && !str_contains($adminReport, 'fixture207'), 'Anonymous administrator report');
    $plugin->setApplication($app);
    check($countRuns() === 0 && (int) $db->setQuery('SELECT state FROM #__scheduler_tasks')->loadResult() === 1,
        'No consumption or deactivation by manual start');
    check(Campaign::run(array_replace($test, ['mode' => 'test_preflight']), $time, $db)['planned'] === 1
        && $countRuns() === 0, 'Preflight of the same selection');
    echo "PASS test configuration, webcron provenance and manual execution\n";
    if (($argv[1] ?? '') === '--approval') {
        require __DIR__ . '/event-mailing-approval.php';
        approval207($db, $data['id'], $test, $time, $approvalHome, $sample, $scheduler, $plugin, $admin, $app);
    }

    $mailer = new TestMailer(new MailerFactory(new Registry([
        'mailer' => 'smtp', 'smtpsecure' => 'tls', 'smtphost' => 'smtp.example.invalid', 'smtpport' => 587,
        'mailfrom' => 'sender@example.invalid', 'fromname' => 'FCV Fixture', 'smtpauth' => false,
    ])));
    $mailWithCc = $mailer->prepare($address, $cards);
    $mailWithCc->addCC('other@example.invalid');
    try {
        TestMailer::checkRecipient($mailWithCc, $address);
        check(false, 'CC should block the handoff');
    } catch (RuntimeException $error) {
        check($error->getMessage() === 'Unexpected mail envelope.', 'CC rejected');
    }
    $smtp = new SimulatedSmtp207();
    $send = static function (Joomla\CMS\Mail\Mail $mail) use ($smtp): bool {
        $mail->setSMTPInstance($smtp);
        return $mail->preSend() && $mail->postSend();
    };
    $before = static fn() => new DateTimeImmutable('2026-12-25 14:59:59 UTC');
    $end = static fn() => new DateTimeImmutable('2026-12-25 16:00:00 UTC');
    $start = static fn() => new DateTimeImmutable('2026-12-25 15:00:00 UTC');
    check(Campaign::testWindow($test, $before()) === 'early' && Campaign::testWindow($test, $start()) === 'open'
        && Campaign::testWindow($test, $end()) === 'expired', 'Test window');
    check($runner->execute($test, $data['id'], $address, $mailer, $before, $send)['window'] === 'early', 'Too early');
    foreach ([null, 'bad', 'two@example.invalid,other@example.invalid'] as $rejected) {
        check($runner->execute($test, $data['id'], $rejected, $mailer, $clock, $send)['handoff'] === 'approval_missing',
            'Rejected target');
    }
    check($runner->execute(array_replace($test, ['booking_ids' => '110, 115']), $data['id'], $address, $mailer, $clock, $send)
        ['handoff'] === 'selection_rejected', 'Multiple buyers');
    check($countRuns() === 0 && !$smtp->messages, 'No handoff for rejected scenarios');
    $expired = array_replace($test, ['test_run_id' => str_repeat('b', 32)]);
    check($runner->execute($expired, $data['id'], $address, $mailer, $end, $send)['handoff'] === 'expired'
        && $runner->execute($expired, $data['id'], $address, $mailer, $clock, $send)['handoff'] === 'expired'
        && !$smtp->messages, 'Expired test is closed');

    $lockTask = static function () use ($db, $scheduler, $data): Task {
        $db->setQuery("UPDATE #__scheduler_tasks SET state=1, next_execution='2026-01-01 00:00:00'")->execute();
        $task = $scheduler->getTask(['id' => $data['id'], 'bypassScheduling' => true]);
        check($task instanceof Task && $task->get('locked') !== null, 'Native task lock');
        return $task;
    };
    $closed = $lockTask();
    Campaign::finishTask($db, $closed, ['mode' => 'test_preflight', 'window' => 'expired']);
    check((int) $db->setQuery('SELECT state FROM #__scheduler_tasks')->loadResult() === 1, 'Manual expired run leaves task active');
    Campaign::finishTask($db, $closed, ['mode' => 'test_send', 'window' => 'expired', 'complete' => true]);
    check((int) $db->setQuery('SELECT state FROM #__scheduler_tasks')->loadResult() === 0, 'Deactivate expired task');
    $closed->releaseLock(false);
    $activeTask = $lockTask();
    $setEvent(1, 'Aktueller Titel', '2027-01-23 19:45:00', ['image_intro' => $green, 'image_intro_alt' => 'Grün']);
    $db2 = new FixtureDb(['host' => $config->host, 'user' => $config->user, 'password' => $config->password,
        'database' => $config->db, 'prefix' => $prefix, 'driver' => 'mysqli', 'utf8mb4' => true]);
    $db2->connect();
    $competing = new TestRun($db2);
    $duringHandoff = static function (Joomla\CMS\Mail\Mail $mail) use ($competing, $test, $data, $address, $mailer, $clock, $send): bool {
        $again = $competing->execute($test, $data['id'], $address, $mailer, $clock, $send);
        check($again['handoff'] === 'reserved', 'Parallel attempt held before SMTP');
        return $send($mail);
    };
    $result = $runner->execute($test, $data['id'], $address, $mailer, $clock, $duringHandoff);
    check($result['handoff'] === 'accepted' && $result['complete'], 'Simulated SMTP acceptance');
    Campaign::finishTask($db, $activeTask, $result);
    check((int) $db->setQuery('SELECT state FROM #__scheduler_tasks')->loadResult() === 0, 'Deactivate accepted task');
    $activeTask->releaseLock(false);
    check($competing->execute($test, $data['id'], $address, $mailer, $clock, $send)['handoff'] === 'accepted'
        && $smtp->recipients === [$address] && count($smtp->messages) === 1, 'Exactly one envelope');
    $mime = $smtp->messages[0];
    check(str_contains($mime, 'To: ' . $address) && str_contains($mime, 'Subject: [TEST] ')
        && !preg_match('/^(?:Cc|Bcc):/mi', $mime)
        && !str_contains($mime, 'sandbox@example.invalid') && !str_contains($mime, 'holder@example.invalid')
        && str_contains($mime, 'multipart/alternative') && str_contains($mime, 'multipart/related')
        && !str_contains($mime, 'Content-Disposition: attachment'), 'MIME envelope and alternatives');
    $parts = [];
    $inline = [];
    foreach (preg_split('/^--[^\r\n]+$/m', str_replace("\r\n", "\n", $mime)) as $part) {
        if (!preg_match('~Content-Type: (text/plain|text/html|image/(?:jpeg|png|gif))~i', $part, $match)) {
            continue;
        }
        [$header, $body] = explode("\n\n", trim($part), 2);
        $bytes = base64_decode($body, true);
        check($bytes !== false, 'Base64 MIME');
        if (str_starts_with($match[1], 'image/')) {
            preg_match('/Content-ID: <([^>]+)>/', $header, $id);
            check(!isset($inline[$id[1]]) && str_contains($header, 'Content-Disposition: inline'), 'Unique CID');
            $inline[$id[1]] = [$match[1], $bytes];
        } else {
            $parts[$match[1]] = $bytes;
        }
    }
    check(count($inline) === 5 && count($parts) === 2, 'MIME part count');
    foreach (['Aktueller Titel', '20:45 Uhr', 'Gleicher Titel', '14:00 Uhr', 'Hallo Test,'] as $value) {
        check(str_contains($parts['text/plain'], $value) && str_contains($parts['text/html'], $value), 'MIME parity');
    }
    check(!str_contains($parts['text/html'], 'data:image') && !str_contains($parts['text/html'], 'Rot &quot;A&quot;'), 'Current image');
    preg_match_all('~<tr class="event-card">.*?src="cid:([^"]+)".*?</tr>~s', $parts['text/html'], $matches);
    $greenBytes = $images->resolve(['image_intro' => $green], 'Green')['bytes'];
    check($inline[$matches[1][0]][1] === $greenBytes && $inline[$matches[1][1]][1] === $full['bytes'], 'Current MIME images');
    foreach ($inline as $cid => [$type, $bytes]) {
        check(str_contains($parts['text/html'], 'cid:' . $cid), 'CID referenced');
    }
    if (in_array('--editor', $argv, true)) {
        $view = $parts['text/html'];
        foreach ($inline as $cid => [$type, $bytes]) {
            $view = str_replace('cid:' . $cid, 'data:' . $type . ';base64,' . base64_encode($bytes), $view);
        }
        $file = sys_get_temp_dir() . '/cmp207-cards.html';
        check(!file_exists($file) && file_put_contents($file, $view) === strlen($view), 'Synthetic browser fixture');
    }
    $smtp->uncertain = true;
    $retry = array_replace($test, ['test_run_id' => str_repeat('c', 32)]);
    check($runner->execute($retry, $data['id'], $address, $mailer, $clock, $send)['handoff'] === 'reserved'
        && $competing->execute($retry, $data['id'], $address, $mailer, $clock, $send)['handoff'] === 'reserved'
        && count($smtp->messages) === 2 && $countRuns() === 3, 'Uncertain handoff stays blocked');
    $smtp->uncertain = false;
    $race = array_replace($test, ['test_run_id' => str_repeat('d', 32)]);
    $calls = 0;
    $racingClock = static function () use (&$calls, $time, $competing, $race, $data, $address, $mailer, $clock, $send): DateTimeImmutable {
        if (++$calls === 2) {
            check($competing->execute($race, $data['id'], $address, $mailer, $clock, $send)['handoff'] === 'accepted',
                'Second DB connection won the insert');
        }
        return $time;
    };
    check($runner->execute($race, $data['id'], $address, $mailer, $racingClock, $send)['handoff'] === 'accepted'
        && count($smtp->messages) === 3 && $countRuns() === 4, 'Duplicate insert cannot send');
    echo "PASS SMTP simulation, MIME, parallel attempt, restart and uncertain response\n";

    // The sample handoff uses the same transport, without any booking rows or ticket reads.
    foreach (['dpcalendar_tickets', 'dpcalendar_bookings', 'copymypage_ticket_carts'] as $table) {
        $db->setQuery('DELETE FROM #__' . $table)->execute();
    }
    $setEvent(202, 'Erster & aktueller Termin', '2027-01-23 18:30:00', ['image_intro' => $red]);
    $setEvent(201, 'Zweiter Termin', '2027-01-31 13:00:00', ['image_intro' => 'https://example.invalid/blocked.jpg']);
    $db->sampleOnly = $db2->sampleOnly = true;
    $report = $runner->preflight($sample, $time);
    check($report['cards'] === 2 && $report['intro'] === 1 && $report['text_only'] === 1 && $report['planned'] === 1,
        'One local image and one text card');
    $sampleSmtp = new SimulatedSmtp207();
    $handoff = static function (Joomla\CMS\Mail\Mail $mail) use ($sampleSmtp, $competing, $sample, $data, $address, $mailer, $clock): bool {
        $again = $competing->execute($sample, $data['id'], $address, $mailer, $clock, static fn() => false);
        check($again['handoff'] === 'reserved', 'Concurrent sample blocked');
        check(str_starts_with($mail->Subject, '[TEST] ') && str_contains($mail->Subject, 'Anna')
            && substr_count($mail->Body, 'class="event-card"') === 2 && substr_count($mail->Body, 'class="event-photo"') === 1
            && !str_contains($mail->Body, 'example.invalid/blocked.jpg') && !str_contains($mail->Body, 'Ein Tipp von uns'),
            'Sample HTML and subject');
        foreach ([$mail->Body, $mail->AltBody] as $body) {
            check(str_contains($body, 'Hallo Anna,') && str_contains($body, '19:30 Uhr') && str_contains($body, '14:00 Uhr')
                && strpos($body, 'Erster') < strpos($body, 'Zweiter') && !str_contains($body, 'Cancelled')
                && !str_contains($body, 'Ein Tipp von uns'), 'Chronological sample alternatives');
        }
        check(count($mail->getAttachments()) === 4 && !$mail->getCcAddresses() && !$mail->getBccAddresses(),
            'Only inline assets and no additional recipients');
        $mail->setSMTPInstance($sampleSmtp);

        return $mail->preSend() && $mail->postSend();
    };
    check($runner->execute($sample, $data['id'], null, $mailer, $clock, $handoff)['handoff'] === 'approval_missing'
        && $runner->execute($sample, $data['id'], $address, $mailer, $before, $handoff)['window'] === 'early'
        && $runner->execute($emptySample, $data['id'], $address, $mailer, $clock, $handoff)['handoff'] === 'selection_rejected'
        && $countRuns() === 4 && !$sampleSmtp->messages, 'Blocked sample handoffs');
    $result = $runner->execute($sample, $data['id'], $address, $mailer, $clock, $handoff);
    check($result['handoff'] === 'accepted' && $result['test_source'] === 'sample' && $result['cards'] === 2
        && $result['planned'] === 1 && $result['complete'], 'Sample delivered to simulator');
    check($competing->execute($sample, $data['id'], $address, $mailer, $clock, $handoff)['handoff'] === 'accepted'
        && $sampleSmtp->recipients === [$address] && count($sampleSmtp->messages) === 1 && $countRuns() === 5,
        'Exactly one simulated sample message');
    $db->sampleOnly = $db2->sampleOnly = false;
    $db2->disconnect();
    echo "PASS one sample handoff without bookings, concurrent attempt and restart\n";

    // FCV #207: invented cohort with the same aggregate counts, no real buyer or payment data.
    check($db instanceof FixtureDb && preg_match('/^cmp207_[0-9a-f]{12}_$/D', $db->getPrefix()) === 1
        && (int) $db->setQuery('SELECT COUNT(*) FROM #__dpcalendar_bookings')->loadResult() === 0,
        'Expected empty isolated booking fixtures after the sample');
    $db->setQuery("INSERT INTO #__dpcalendar_events (id,catid,title,start_date,end_date,state,all_day,original_id)
        VALUES (301,202,'A','2027-01-23 18:30:00','2027-01-23 22:30:00',1,0,0),
        (302,202,'B','2027-01-30 18:30:00','2027-01-30 22:30:00',1,0,0),
        (303,202,'C','2027-01-31 13:00:00','2027-01-31 17:00:00',1,0,0),
        (304,202,'D','2027-02-06 18:30:00','2027-02-06 22:30:00',1,0,0)")->execute();
    $fcvGroups = [
        [[301, 302], [303]], [[301], [302, 304]], [[301], [302], [302]], [[301], [303], [303]],
        [[301], [304]], [[302], [303]], [[302], [304]], [[303, 304]],
    ];
    foreach ([301 => 9, 302 => 6, 303 => 10, 304 => 4] as $eid => $singles) {
        for ($i = 0; $i < $singles; ++$i) {
            $fcvGroups[] = [[$eid]];
        }
    }
    $fcvId = 500;
    $fcvDecisions = $fcvExpected = [];
    foreach ($fcvGroups as $i => $bundle) {
        $local = 'shape' . $i;
        $mailKey = $local . '@example.invalid';
        $fcvDecisions[$mailKey] = 'approved';
        $fcvExpected[$mailKey] = array_values(array_unique(array_merge(...$bundle)));
        sort($fcvExpected[$mailKey], SORT_NUMERIC);
        foreach ($bundle as $terms) {
            $seed(++$fcvId, $local, $terms[0]);
            if (count($terms) === 2) {
                $db->setQuery("UPDATE #__dpcalendar_tickets SET price=6 WHERE booking_id=$fcvId")->execute();
                $db->setQuery("INSERT INTO #__dpcalendar_tickets (booking_id,event_id,uid,user_id,price,state,email)
                    VALUES ($fcvId,$terms[1],'second$fcvId',0,6,1,'holder@example.invalid')")->execute();
                $db->setQuery("UPDATE #__copymypage_ticket_carts SET terms_snapshot=JSON_SET(terms_snapshot,
                    '$.eventIds',JSON_ARRAY($terms[0],$terms[1])) WHERE booking_id=$fcvId")->execute();
            }
        }
    }
    $distribution = $db->setQuery('SELECT t.event_id, COUNT(DISTINCT b.id) AS bookings, COUNT(DISTINCT b.email) AS buyers
        FROM #__dpcalendar_tickets AS t JOIN #__dpcalendar_bookings AS b ON b.id=t.booking_id
        GROUP BY t.event_id ORDER BY t.event_id')->loadAssocList('event_id');
    $fcvIds = [301, 302, 303, 304];
    check(array_keys($distribution) === $fcvIds
        && array_map('intval', array_column($distribution, 'bookings')) === [14, 12, 15, 8]
        && array_map('intval', array_column($distribution, 'buyers')) === [14, 11, 14, 8]
        && count(array_filter($fcvGroups, static fn(array $group): bool => count($group) > 1)) === 7
        && count(array_filter($fcvExpected, static fn(array $events): bool => count($events) > 1)) === 8,
        'Synthetic distribution of bookings, buyers and dates');
    $fcvSelect = new Recipients($db);
    $fcvDry = array_replace($dry, ['mode' => 'dry_run', 'event_ids' => implode(',', $fcvIds)]);
    $fcvOk = $fcvSelect->collectApproved($fcvIds, $now, $fcvDecisions);
    check($fcvId === 546 && count($fcvOk['buyers']) === 37, 'Synthetic control: 46 bookings, 37 addresses');
    $fcvCards = 0;
    foreach ($fcvExpected as $key => $wanted) {
        $actualIds = array_column($fcvOk['buyers'][$key]['events'] ?? [], 'id');
        check($actualIds === $wanted, 'Exactly the dates of the matching synthetic buyer');
        $fcvCards += count($actualIds);
    }
    check($fcvCards === 47, 'Synthetic control: 47 unique cards');
    $fcvReport = Campaign::buyerPreflight($fcvDry, $now, $db);
    check($fcvReport['eligible'] === 37 && $fcvReport['missing'] === 37 && $fcvReport['unclear_payment'] === 0
        && $fcvReport['consent_source'] === 'unconfigured' && $fcvReport['planned'] === 0 && $fcvReport['selection_only'] === true,
        'No implicit consent from a matching synthetic receipt');
    echo 'PASS FCV synthetic 46/37/47 control ', json_encode($fcvReport, JSON_THROW_ON_ERROR), "\n";
    // Each variant starts from the same untouched fixture payments. The links are data only.
    $fcvRows = $db->setQuery('SELECT id,price,transaction_id,raw_data FROM #__dpcalendar_bookings'
        . ' WHERE id BETWEEN 501 AND 546 ORDER BY id')->loadAssocList('id');
    check(count($fcvRows) === 46 && $fcvRows[501]['transaction_id'] === 'cap501'
        && $fcvRows[503]['transaction_id'] === 'cap503' && $fcvRows[501]['price'] === $fcvRows[503]['price'],
        'Two different payments of the same amount');
    $fcvRunsBefore = $countRuns();
    $fcvPatterns = [
        // Host, intent present, invoice number present, expected payment exclusions.
        'control' => ['api-m.paypal.com', true, true, 0],
        'host' => ['api.paypal.com', true, true, 46],
        'no_intent' => ['api-m.paypal.com', false, true, 46],
        'no_invoice' => ['api-m.paypal.com', true, false, 46],
        'both_missing' => ['api-m.paypal.com', false, false, 46],
        'fcv_shape' => ['api.paypal.com', false, false, 46],
        'swapped_pair' => ['api.paypal.com', false, false, 46],
        'swapped_receipt' => ['api-m.paypal.com', true, true, 2],
        'swapped_with_invoice' => ['api-m.paypal.com', true, true, 2],
        'reused_payment' => ['api-m.paypal.com', true, true, 1],
        'wrong_currency' => ['api-m.paypal.com', true, true, 1],
        'wrong_amount' => ['api-m.paypal.com', true, true, 1],
        'missing_capture' => ['api-m.paypal.com', true, true, 1],
        'invalid_json' => ['api-m.paypal.com', true, true, 1],
        'foreign_link' => ['example.invalid', true, true, 46],
    ];
    $db->transactionStart();
    try {
        foreach ($fcvPatterns as $label => [$host, $keepIntent, $keepInvoice, $excluded]) {
            $swap = in_array($label, ['swapped_pair', 'swapped_receipt', 'swapped_with_invoice'], true);
            if ($swap) {
                // Keep the two transaction keys distinct during a swap.
                $db->setQuery("UPDATE #__dpcalendar_bookings SET transaction_id=CONCAT('tmpfcv',id) WHERE id IN (501,503)")->execute();
            }
            foreach ($fcvRows as $row) {
                $bid = (int) $row['id'];
                $origin = $swap ? ([501 => 503, 503 => 501][$bid] ?? $bid) : $bid;
                if ($label === 'reused_payment' && $bid === 503) {
                    $origin = 501;
                }
                $receipt = json_decode($fcvRows[$origin]['raw_data'], true, 512, JSON_THROW_ON_ERROR);
                $captureId = $fcvRows[$origin]['transaction_id'];
                $orderId = 'synthetic-order-' . $origin;
                $receipt['id'] = $orderId;
                if (!$keepIntent) {
                    unset($receipt['intent']);
                }
                if (!$keepInvoice) {
                    unset($receipt['purchase_units'][0]['invoice_number']);
                }
                $capture = &$receipt['purchase_units'][0]['payments']['captures'][0];
                $capture['links'] = [
                    ['rel' => 'self', 'href' => "https://$host/v2/payments/captures/$captureId", 'method' => 'GET'],
                    ['rel' => 'up', 'href' => "https://$host/v2/checkout/orders/$orderId", 'method' => 'GET'],
                ];
                if ($label === 'wrong_currency' && $bid === 503) {
                    $capture['amount']['currency_code'] = 'USD';
                }
                if ($label === 'wrong_amount' && $bid === 503) {
                    $capture['amount']['value'] = '11.00';
                }
                $storedId = $label === 'swapped_receipt' ? $row['transaction_id'] : $captureId;
                if ($swap && $origin !== $bid) {
                    check(($capture['id'] === $storedId) === ($label !== 'swapped_receipt'), 'Capture binding ' . $label);
                }
                unset($capture);
                if ($label === 'missing_capture' && $bid === 503) {
                    unset($receipt['purchase_units'][0]['payments']['captures']);
                }
                $raw = $label === 'invalid_json' && $bid === 503 ? '{' : json_encode($receipt, JSON_THROW_ON_ERROR);
                $db->setQuery('UPDATE #__dpcalendar_bookings SET raw_data='
                    . $db->quote($raw) . ', transaction_id=' . $db->quote($storedId) . ' WHERE id=' . $bid)->execute();
            }
            $inspection = Campaign::buyerPreflight($fcvDry, $now, $db);
            $trial = $fcvSelect->collectApproved($fcvIds, $now, $fcvDecisions);
            $expectedDates = $excluded === 46 ? [] : $fcvExpected;
            if ($excluded === 2) {
                $expectedDates['shape0@example.invalid'] = [303];
            }
            if ($excluded === 1 || $excluded === 2) {
                $expectedDates['shape1@example.invalid'] = [302, 304];
            }
            $dates = array_map(static fn(array $buyer): array => array_column($buyer['events'], 'id'), $trial['buyers']);
            check($dates === $expectedDates && $trial['counts']['approved'] === count($expectedDates)
                && $trial['counts']['unclear_payment'] === $excluded, 'Synthetic recipients and dates ' . $label);
            $cards = array_sum(array_map('count', $dates));
            check($inspection['eligible'] === count($dates) && $inspection['missing'] === count($dates)
                && $inspection['unclear_payment'] === $excluded && $inspection['approved'] === 0
                && $inspection['planned'] === 0 && $inspection['selection_only'] === true
                && $inspection['consent_source'] === 'unconfigured' && $countRuns() === $fcvRunsBefore
                && !str_contains(json_encode($inspection, JSON_THROW_ON_ERROR), '@'), 'Private dry run ' . $label);
            printf("FCV %s eligible=%d unclear_payment=%d cards_with_simulated_consent=%d planned=%d\n",
                $label, $inspection['eligible'], $inspection['unclear_payment'], $cards, $inspection['planned']);
            if ($label === 'fcv_shape') {
                $db->setQuery('UPDATE #__scheduler_tasks SET state=0, params=' . $db->quote(Campaign::serialize($fcvDry)))->execute();
                $before = $taskState();
                $business = $snapshot();
                Factory::$application = $admin;
                $plugin->setApplication($admin);
                try {
                    $result = $manualRun($user);
                    $expected = Campaign::buyerPreflight($fcvDry, new DateTimeImmutable('now'), $db);
                    check($result['status'] === Joomla\Component\Scheduler\Administrator\Task\Status::OK
                        && json_decode($result['output'], true, 512, JSON_THROW_ON_ERROR) === $expected
                        && $expected['eligible'] === 0 && $expected['unclear_payment'] === 46
                        && $expected['planned'] === 0 && $expected['selection_only'] === true
                        && $expected['consent_source'] === 'unconfigured', 'Disabled scheduler with FCV shape');
                } finally {
                    $plugin->setApplication($app);
                    Factory::$application = $app;
                    $app->getSession()->set('user', $user);
                }
                check((int) $before['state'] === 0 && $before === $taskState() && $business === $snapshot()
                    && $mailRequests === 0 && $countRuns() === $fcvRunsBefore, 'No handoff or reservation for FCV shape');
                echo 'PASS FCV disabled scheduler ', json_encode($expected, JSON_THROW_ON_ERROR), "\n";
            }
        }
    } finally {
        $db->transactionRollback();
    }
    echo 'PASS all checks ', $GLOBALS['checks'], "\n";
} finally {
    foreach ($tables as $table) {
        $connection->query("DROP TABLE $prefix$table");
    }
    if ($createdForm) {
        unlink($testForm);
    }
    foreach ($mediaFiles as $file) {
        unlink($file);
    }
    if ($mediaDir !== null) {
        rmdir($mediaDir);
    }
    if ($createdImages) {
        rmdir(JPATH_ROOT . '/images');
    }
    foreach ($fixtureFiles as $file) {
        unlink($file);
    }
    rsort($fixtureDirs);
    foreach ($fixtureDirs as $dir) {
        rmdir($dir);
    }
}
