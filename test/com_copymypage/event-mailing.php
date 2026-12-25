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
define('JPATH_PLUGINS', $root . '/plugins');
require $root . '/includes/defines.php';
define('JPATH_COMPONENT', JPATH_ADMINISTRATOR . '/components/com_scheduler');
define('JPATH_COMPONENT_ADMINISTRATOR', JPATH_COMPONENT);
require $root . '/configuration.php';
$loader = require JPATH_LIBRARIES . '/vendor/autoload.php';
foreach ([
    'Joomla\\Component\\Scheduler\\Administrator\\' => JPATH_ADMINISTRATOR . '/components/com_scheduler/src',
    'Joomla\\Component\\CopyMyPage\\Site\\' => $dev . '/components/com_copymypage/src',
    'Joomla\\Plugin\\Task\\CopyMyPage\\' => $dev . '/plugins/task/copymypage/src',
    'Joomla\\Plugin\\System\\CopyMyPage\\' => $dev . '/plugins/system/copymypage/src',
    'Joomla\\Plugin\\System\\TaskNotification\\' => $root . '/plugins/system/tasknotification/src',
    'Joomla\\Plugin\\Editors\\Codemirror\\' => $root . '/plugins/editors/codemirror/src',
] as $ns => $path) {
    $loader->addPsr4($ns, $path);
}

final class FixtureDb extends MysqliDriver
{
    public function setQuery($query, $offset = 0, $limit = 0)
    {
        preg_match_all('/\b(?:FROM|JOIN|UPDATE|INTO|TABLE(?: IF EXISTS)?)\s+([#A-Za-z0-9_.]+)/i',
            str_replace(chr(96), '', preg_replace("/'([^'\\\\]++|\\\\.)*+'/", "''", (string) $query)), $matches);
        foreach ($matches[1] as $table) {
            check(str_starts_with($table, '#__') || str_starts_with($table, $this->getPrefix())
                || strtolower($table) === 'information_schema.tables', 'Unexpected fixture table ' . $table);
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
try {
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
        'dpcalendar_events', 'copymypage_ticket_carts'] as $table) {
        $connection->query("CREATE TABLE $prefix$table LIKE cmp_$table");
        $tables[] = $table;
    }
    $db->setQuery("INSERT INTO #__assets (id,parent_id,lft,rgt,level,name,title,rules)
        VALUES (1,0,0,3,0,'root.1','Root','{}'),(2,1,1,2,1,'com_scheduler','Tasks','{}')")->execute();
    $db->setQuery("INSERT INTO #__extensions (name,type,element,folder,client_id,enabled,params,custom_data,manifest_cache)
        VALUES ('CodeMirror','plugin','codemirror','editors',0,1,'{}','',''),
        ('PayPal','plugin','paypal','dpcalendarpay',0,1,'{\"providers\":[{\"id\":1,\"sandbox\":0},{\"id\":2,\"sandbox\":1}]}','','')")->execute();

    $container = new Container();
    $dispatcher = new Dispatcher();
    $settings = new Registry(['session' => false, 'mailonline' => false, 'offset' => 'UTC',
        'secret' => 'fixture207', 'log_path' => JPATH_ROOT . '/administrator/logs']);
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
    (new ReflectionProperty($app, 'language'))->setValue($app, new Language('de-DE'));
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

    $app->getLanguage()->load('plg_task_copymypage', $dev . '/plugins/task/copymypage', 'de-DE', true);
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
        $raw = $payment === 'transaction_only' ? '' : json_encode($order, JSON_THROW_ON_ERROR);
        $state = match ($payment) { 'pending' => 3, 'cancelled' => 6, 'refund' => 7, default => 1 };
        $provider = $payment === 'sandbox' ? 'paypal-2' : 'paypal-1';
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
    $report = Campaign::run($dry, $now, $db);
    check($report['messages'] === 9 && $report['cards'] === 11 && $report['approved'] === 0, 'Dry run');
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
    echo 'PASS all checks ', $GLOBALS['checks'], "\n";
} finally {
    foreach ($tables as $table) {
        $connection->query("DROP TABLE $prefix$table");
    }
    if ($createdForm) {
        unlink($testForm);
    }
}
