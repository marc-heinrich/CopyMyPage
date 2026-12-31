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
if (in_array('--editor', $argv, true)) {
    define('JPATH_THEMES', $root . '/administrator/templates');
}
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

// Offline browser fixture. The real authenticated Joomla event is exercised below in the integration test.
if (($argv[1] ?? '') === '--preview-fixture') {
    $payload = json_decode(stream_get_contents(STDIN), true, 8, JSON_THROW_ON_ERROR);
    try {
        $preview = (new Templates($payload))->preview($payload['account'], $payload['multiple'], $payload['several'],
            new DateTimeImmutable('2027-01-16 10:00:00', new DateTimeZone('Europe/Berlin')));
        unset($preview['parts']);
    } catch (InvalidArgumentException $error) {
        $preview = ['error' => $error->getMessage()];
    }
    echo json_encode(['success' => true, 'data' => [$preview]], JSON_THROW_ON_ERROR);
    exit;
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
    public int $paymentReads = 0;

    public function setQuery($query, $offset = 0, $limit = 0)
    {
        $sql = (string) $query;
        if (preg_match('/^\s*SELECT\b/i', $sql)
            && preg_match('/\b(?:raw_data|transaction_id|payment_provider|native_payment_phase|txn_type|txn_currency|'
                . 'currency|price|gross_amount|payment_attempts|dpcalendarpay|provider|paypal)\b/i', $sql)
        ) {
            ++$this->paymentReads;
            throw new LogicException('Mailing queried payment fields');
        }
        if (str_contains($sql, 'dpcalendar_bookings')) {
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
    foreach (['scheduler_tasks', 'scheduler_logs', 'assets', 'extensions', 'users', 'usergroups', 'dpcalendar_bookings', 'dpcalendar_tickets',
        'dpcalendar_events', 'copymypage_ticket_carts', 'categories'] as $table) {
        $connection->query("CREATE TABLE $prefix$table LIKE cmp_$table");
        $tables[] = $table;
    }
    $db->setQuery("INSERT INTO #__assets (id,parent_id,lft,rgt,level,name,title,rules)
        VALUES (1,0,0,3,0,'root.1','Root','{}'),(2,1,1,2,1,'com_scheduler','Tasks','{}')")->execute();
    $db->setQuery("INSERT INTO #__extensions (name,type,element,folder,client_id,enabled,params,custom_data,manifest_cache)
        VALUES ('CodeMirror','plugin','codemirror','editors',0,1,'{}','','')")->execute();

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
    (new ReflectionProperty($app, 'template'))->setValue($app, (object) ['template' => in_array('--editor', $argv, true) ? 'atum' : 'cassiopeia', 'parent' => '', 'params' => new Registry()]);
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
    check($options->findOption(Campaign::TYPE)->getTitle() === 'CopyMyPage – FCV-Terminerinnerung', 'Task title');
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
    $initial = $form->getField('mailing_preview', 'params')->input;
    check(substr_count($initial, '<iframe ') === 1 && substr_count($initial, 'role="switch"') === 3, 'Initial preview');
    check($form->getField('subject', 'params')->value === Templates::SUBJECT
        && (int) $form->getField('lead_days', 'params')->value === 7, 'Initial subject and lead');
    check($form->getField('event_ids', 'params')->multiple && $form->getField('event_ids', 'params')->value === [],
        'Empty multiple selection');
    check(count($form->getFieldset('mailing_reports')) === 2, 'Separate addresses in advanced settings');
    $params = ['mode' => 'preview', 'event_ids' => '', 'individual_log' => '0', 'log_file' => '',
        'lead_days' => '7', 'subject' => Templates::SUBJECT, 'success_email' => '', 'failure_email' => ''];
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

    if (in_array('--roundtrip', $argv, true)) {
        $path = sys_get_temp_dir() . '/cmp207-edited.json';
        $edited = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        foreach (Templates::defaults() as $name => $html) {
            $expected = $params[$name] . "\r\n<p>Änderung " . $name . "</p>";
            check($edited[$name] === $expected, 'Editor change ' . $name);
            $params[$name] = $edited[$name];
        }
        $params['subject'] = $edited['subject'];
        $params['lead_days'] = $edited['lead_days'];
        $params['event_ids'] = $edited['event_ids'];
        check($params['subject'] === 'Vorschau {{salutation}}{{subjectUntil}}' && $params['lead_days'] === '3',
            'Subject and lead time round trip');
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
    if (in_array('--roundtrip', $argv, true)) {
        check($form->getField('event_ids', 'params')->value === ['1', '2']
            && $form->getField('subject', 'params')->value === $edited['subject']
            && $form->getField('lead_days', 'params')->value === '3', 'Reopen browser changes');
        $savedPreview = (new Templates($stored))->preview(true, true, true);
        check($savedPreview['subject'] === 'Vorschau Helau Anna! Noch drei Tage'
            && str_contains($savedPreview['text'], 'Änderung dashboard') && str_contains($savedPreview['text'], 'Noch 3 Tage!'),
            'Reopened task renders saved preview');
        echo 'PASS CodeMirror save and reopen ', $GLOBALS['checks'], PHP_EOL;
        return;
    }
    $preview = $form->getField('mailing_preview', 'params')->input;

    check(substr_count($preview, '<iframe ') === 1 && substr_count($preview, 'sandbox=""') === 1, 'Sandboxed preview');

    foreach (['<script>alert(1)</script>', '<img src="https://example.invalid/x">', '{{unknown}}'] as $invalid) {
        $broken = $data;
        $broken['params']['main'] .= $invalid;
        check(!$model->save($broken), 'Invalid template');
    }
    foreach (['success_email', 'failure_email'] as $name) {
        foreach (['bad', 'two@example.invalid,other@example.invalid', "one@example.invalid\r\nCc: other@example.invalid"] as $invalid) {
            $broken = $data;
            $broken['params'][$name] = $invalid;
            check(!$model->save($broken), 'Reject invalid report address ' . $name);
        }
    }
    $same = array_replace($params, ['success_email' => 'report@example.invalid', 'failure_email' => 'report@example.invalid']);
    $separate = array_replace($same, ['failure_email' => 'errors@example.invalid']);
    $reports = json_decode(Campaign::serialize($separate), true, 512, JSON_THROW_ON_ERROR);
    check($reports['success_email'] === 'report@example.invalid' && $reports['failure_email'] === 'errors@example.invalid',
        'Separate report addresses');
    check(json_decode(Campaign::serialize($same), true)['success_email'] === 'report@example.invalid', 'Same report address');
    foreach (['subject' => "New\r\nBcc: other@example.invalid", 'guest' => '<a href="https://invalid">X</a>',
        'card' => '<p style="color:red">X</p>', 'dashboard' => '<img src="https://invalid">', 'admission' => '<script>X</script>'] as $name => $invalid) {
        $broken = $data;
        $broken['params'][$name] .= $invalid;
        check(!$model->save($broken), 'Reject unsafe ' . $name);
    }
    $hidden = $data;
    $hidden['params']['admission'] = str_replace('jeder QR-Code nur einmal gültig ist',
        '<!-- jeder QR-Code nur einmal gültig ist -->', $params['admission']);
    check(!$model->save($hidden), 'The single-use notice must be visible');
    $legacy = $data;
    $legacy['params']['main'] = '<html><body>Eigener Text</body></html>';
    check(!$model->save($legacy), 'Obsolete template requires explicit replacement');
    $form->setValue('main', 'params', $legacy['params']['main']);
    check($form->getField('main', 'params')->value === $legacy['params']['main'], 'Keep the stored custom template on edit');
    $form->setValue('main', 'params', $params['main']);
    $excess = $data;
    $excess['params']['main'] .= str_repeat('ä', 35000);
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
    $data['params']['event_ids'] = ['1', '2', '3', '4', '5', '6', '7'];
    check(Campaign::eventIds($data['params']) === [1, 2, 3, 4, 5, 6, 7]
        && Campaign::eventIds(['event_ids' => '1, 2, 3, 4, 5, 6, 7']) === [1, 2, 3, 4, 5, 6, 7],
        'Multiple selection and existing CSV values');
    $data['params']['notifications'] = array_fill_keys(array_keys(Campaign::NOTIFICATIONS), 1);
    check($model->save($data), 'Dry run configuration');
    $saved = $db->setQuery('SELECT params FROM #__scheduler_tasks')->loadResult();
    $dry = json_decode($saved, true, 512, JSON_THROW_ON_ERROR);
    check($dry['notifications'] === Campaign::NOTIFICATIONS, 'Notifications after edit');
    echo 'PASS dry run bytes ', strlen($saved), "\n";

    $cases = [
        '2027-01-16 09:59:59' => 'early', '2027-01-16 10:00:00' => 'open',
        '2027-01-16 23:59:59' => 'open', '2027-01-17 00:00:00' => 'early',
        '2028-03-26 10:00:00' => 'open',
    ];
    check(Campaign::leadDays($dry) === 7 && Campaign::leadDays(['lead_days' => '25']) === 25, 'Lead time');
    foreach ([0, -1, 1.5, '1.5', '0', 'two', ['7'], null, true] as $wrong) {
        try {
            Campaign::serialize(array_replace($dry, ['lead_days' => $wrong]));
            check(false, 'Invalid lead time');
        } catch (InvalidArgumentException $exception) {
            check($exception->getMessage() === 'LEAD_DAYS', 'Reject invalid lead time');
        }
    }
    $zone = new DateTimeZone('Europe/Berlin');
    foreach (['UTC', 'America/New_York', 'Asia/Tokyo'] as $serverZone) {
        date_default_timezone_set($serverZone);
        foreach ($cases as $local => $result) {
            $time = new DateTimeImmutable($local, $zone);
            check(Campaign::window($time->setTimezone(new DateTimeZone($serverZone))) === $result, 'Window ' . $local);
        }
    }
    date_default_timezone_set('UTC');
    $now = new DateTimeImmutable('2027-01-16 10:00:00', $zone);
    $templates = new Templates($dry);
    $previews = $templates->previews();
    check($templates->render('', []) === null, 'No greeting without tickets');
    foreach ($previews as $variant => $mail) {
        check(str_contains($mail['html'], 'max-width:620px') && str_contains($mail['html'], '<!--[if mso]>')
            && str_contains($mail['html'], 'prefers-reduced-motion') && !str_contains($mail['html'], 'Vorschau anpassen'), 'Layout');
        check(substr_count($mail['html'], 'data:image/gif;base64,') === 2, 'Animated fireworks');
        foreach (['Helau Anna!', 'Eröffnungssitzung', '19:30 Uhr', 'Helau!', 'Noch 7 Tage!', 'jeder QR-Code nur einmal gültig ist'] as $text) {
            check(str_contains($mail['html'], $text) && str_contains($mail['text'], $text), 'Parity ' . $text);
        }
        check(str_contains($mail['text'], 'Du möchtest deine Tickets weitergeben?') === ($variant === 'account')
            && str_contains($mail['text'], 'Wo finde ich meine Tickets?') === ($variant === 'guest'), 'Matching service hint');
    }
    $sampleDate = new DateTimeImmutable('2027-01-16 10:00', $zone);
    foreach ([1 => ['Morgen', 'Noch ein Tag'], 3 => ['In drei Tagen', 'Noch drei Tage'],
        7 => ['In einer Woche', 'Noch eine Woche'], 25 => ['In 25 Tagen', 'Noch 25 Tage']] as $lead => [$until, $subject]) {
        $design = array_replace($dry, ['lead_days' => $lead, 'card' => $dry['card'] . "\n<p>{{days}}</p>"]);
        $renderer = new Templates($design);
        $example = $renderer->preview(false, false, false, $sampleDate);
        $title = $subject . ' bis zum Karneval beim FCV';
        check($example['subject'] === '🎉 Helau Anna! ' . $title, 'Subject with first name ' . $lead);
        $unnamed = $renderer->render('', [['account' => false, 'allDay' => false, 'start' => $sampleDate, 'title' => 'Test']]);
        check($unnamed['subject'] === '🎉 ' . $title && str_contains($unnamed['text'], 'Fernbreitenbach Helau!'), 'Nameless ' . $lead);
        foreach (['html', 'text'] as $format) {
            check(str_contains($example[$format], 'Noch ' . $lead . ($lead === 1 ? ' Tag!' : ' Tage!'))
                && str_contains($example[$format], $until . ' ist es endlich so weit!')
                && str_contains($example[$format], $format === 'html' ? "<p>$lead</p>" : "\n$lead\n"), 'Countdown ' . $format . ' ' . $lead);
        }
    }
    foreach ([false, true] as $account) {
        foreach ([false, true] as $multiple) {
            foreach ([false, true] as $several) {
                $mail = $templates->preview($account, $multiple, $several, $sampleDate);
                check(substr_count($mail['html'], 'class="event-card"') === ($several ? 2 : 1)
                    && substr_count($mail['html'], 'Ihr kommt als Gruppe?') === (int) $multiple
                    && substr_count($mail['text'], 'Ihr kommt als Gruppe?') === (int) $multiple
                    && str_contains($mail['text'], 'Teilen-Pfeil') === $account
                    && str_contains($mail['text'], 'PDF herunterladen') === $account
                    && str_contains($mail['text'], 'jeder QR-Code nur einmal gültig ist'), 'Preview combination');
                foreach (['mailto:info@fernbreitenbacher-carneval.de', 'https://fernbreitenbacher-carneval.de/de/section/contact.html'] as $url) {
                    check(str_contains($mail['html'], 'href="' . $url . '"') === !$account
                        && str_contains($mail['text'], str_replace('mailto:', '', $url)) === !$account, 'Guest contact');
                }
            }
        }
    }
    if (in_array('--editor', $argv, true)) {
        foreach (['guest' => [false, false, false], 'account' => [true, true, true]] as $variant => $flags) {
            $mail = $templates->preview(...[...$flags, $sampleDate]);
            foreach (['html', 'text'] as $format) {
                $path = sys_get_temp_dir() . '/cmp207-' . $variant . '.' . ($format === 'text' ? 'txt' : 'html');
                check(!file_exists($path) && file_put_contents($path, $mail[$format]) === strlen($mail[$format]), 'Preview fixture');
            }
        }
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
        (5,'Unpublished','2028-01-01 00:00:00','2028-01-02 00:00:00',0,0),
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
    $available = (new Recipients($db))->availableEvents(new DateTimeImmutable('2027-01-16 10:00', new DateTimeZone('Europe/Berlin')));
    check(array_keys($available) === [1, 202, 2, 8, 201, 6, 205], 'Chronological public event options');
    $field = $form->getField('event_ids', 'params', '202, 201, 999');
    check($field->value === ['202', '201', '999'], 'Read legacy event selection');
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
    $db->setQuery("UPDATE #__dpcalendar_events SET start_date='2028-01-23 18:30:00',end_date='2028-01-23 22:30:00' WHERE id=202")->execute();
    check($runner->preflight($sample, $time)['cards'] === 2, 'No hard-coded season year');
    $db->setQuery("UPDATE #__dpcalendar_events SET start_date='2027-01-23 18:30:00',end_date='2027-01-23 22:30:00' WHERE id=202")->execute();
    foreach (['access=2', 'access_content=-1', 'state=0', "publish_up='2026-12-26 00:00:00'",
        "publish_down='2026-12-25 15:04:59'", "start_date='2026-01-23 18:30:00'", "title=''"] as $change) {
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
        string $source = 'guest', int $state = 1, int $ticketState = 1) use ($db): void {
        $email = $address === '' ? '' : $address . '@example.invalid';
        $db->setQuery('INSERT INTO #__dpcalendar_bookings (id,uid,email,first_name,name,user_id,state) VALUES ('
            . implode(',', [$id, $db->quote('fixture-' . $id), $db->quote($email), $db->quote($name),
                "'Test'", $owner, $state]) . ')')->execute();
        $db->setQuery("INSERT INTO #__dpcalendar_tickets (booking_id,event_id,uid,user_id,state,email)
            VALUES ($id,$event,'ticket$id',$owner,$ticketState,'holder@example.invalid')")->execute();
        $actor = $source === 'authenticated' ? $owner : 0;
        $proof = ['version' => 2, 'acceptedAt' => '2026-12-20 12:00:00', 'eventIds' => [$event],
            'cartRevision' => 1,
            'bookingOwner' => ['source' => $source, 'actorId' => $actor, 'userId' => $source === 'guest' ? 0 : $owner]];
        $snapshot = $source === 'missing' ? '' : json_encode($proof, JSON_THROW_ON_ERROR);
        $db->setQuery("INSERT INTO #__copymypage_ticket_carts (booking_id,user_id,status,token_hash,created,modified,expires_at,terms_accepted_at,terms_snapshot,revision)
            VALUES ($id,$actor,1,'fixture$id','2026-12-20','2026-12-20','2026-12-21','2026-12-20 12:00:00',"
            . $db->quote($snapshot) . ",2)")->execute();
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
    foreach ([3, 6, 7, 4, 10] as $n => $state) {
        $seed(16 + $n, 'inactive' . $n, 1, 'Anna', 0, 'guest', $state);
    }
    $seed(21, '', 1);
    $seed(22, 'checked-in', 1, 'Anna', 0, 'guest', 1, 9);
    foreach ([3, 4, 5, 7, 8] as $n => $event) {
        $seed(23 + $n, 'event' . $event, $event);
    }
    $seed(28, 'cancelled-ticket', 1, 'Anna', 0, 'guest', 1, 6);
    $db->setQuery("INSERT INTO #__dpcalendar_tickets (booking_id,event_id,uid,user_id,state)
        VALUES (1,2,'second',0,1), (1,1,'invalid',0,7)")->execute();
    $selection = new Recipients($db);
    $ids = Campaign::eventIds($dry);
    $result = $selection->collect($ids, $now);
    check($result['counts'] === ['eligible' => 9, 'ambiguous' => 1, 'empty_address' => 1, 'invalid_address' => 1,
        'inactive_booking' => 5, 'inactive_ticket' => 3, 'invalid_ticket_or_event' => 6, 'excluded_events' => 4],
        'Selection ' . json_encode($result['counts']));
    $buyers = $result['buyers'];
    $render = static function (string $key) use ($buyers, $templates): array {
        $buyer = $buyers[$key . '@example.invalid'];
        return $templates->render($buyer['firstName'], $buyer['events']);
    };
    check(count($buyers['guest@example.invalid']['events']) === 2
        && strpos($render('guest')['text'], 'Eröffnungssitzung') < strpos($render('guest')['text'], 'Karneval Alt & Jung'), 'Grouping');
    foreach (['guest', 'later', 'missing', 'blocked', 'nameless', 'special'] as $key) {
        check(!str_contains($render($key)['text'], 'Du möchtest deine Tickets weitergeben?'), 'No hint ' . $key);
    }
    foreach (['account', 'registration', 'mixed'] as $key) {
        check(str_contains($render($key)['text'], 'Du möchtest deine Tickets weitergeben?'), 'Account ' . $key);
    }
    check(substr_count($render('mixed')['text'], 'Karneval Alt & Jung') === 2
        && substr_count($render('mixed')['text'], 'Eröffnungssitzung') === 2, 'Mixed purchases');
    $mixedHtml = $render('mixed')['html'];
    $dashboardPart = explode('<tr class="guest">', explode('<tr class="dashboard">', $mixedHtml)[1])[0];
    $guestPart = explode('<tr class="admission">', explode('<tr class="guest">', $mixedHtml)[1])[0];
    check(str_contains($dashboardPart, 'Eröffnungssitzung') && !str_contains($dashboardPart, 'Karneval Alt')
        && !str_contains($guestPart, 'Eröffnungssitzung') && str_contains($guestPart, 'Karneval Alt')
        && !str_contains($mixedHtml, 'Ihr kommt als Gruppe?'), 'Mixed service hints and separate single tickets');
    check(substr_count($render('guest')['text'], 'Ihr kommt als Gruppe?') === 1, 'One group hint for multiple tickets');
    check($render('nameless')['subject'] === '🎉 Noch eine Woche bis zum Karneval beim FCV' && str_contains($render('nameless')['text'], 'Ganztägig'), 'No name');
    check(str_contains($render('special')['html'], 'Änne &amp; &lt;Test&gt;')
        && str_contains($render('special')['text'], 'Änne & <Test>'), 'Escaping');
    check(array_column($buyers['guest@example.invalid']['events'], 'ticketCount') === [2, 2]
        && !isset($buyers['holder@example.invalid'], $buyers['conflict@example.invalid']), 'Distinct active tickets and buyer identity');
    check(array_column($buyers['mixed@example.invalid']['events'], 'account') === [true, false]
        && array_column($buyers['mixed@example.invalid']['events'], 'guest') === [false, true], 'Service hints per event');
    $db->setQuery("UPDATE #__dpcalendar_bookings SET raw_data='changed', payment_provider='other', price=0 WHERE id=4")->execute();
    $db->setQuery("UPDATE #__copymypage_ticket_carts SET payment_provider='other',native_payment_phase=5,
        terms_snapshot=JSON_SET(terms_snapshot,'$.provider',JSON_OBJECT('total',99)) WHERE booking_id=4")->execute();
    check($selection->collect($ids, $now) == $result, 'Account binding does not depend on unrelated fields');
    $db->setQuery("UPDATE #__dpcalendar_bookings SET email='guest@example.invalid' WHERE id IN (16,18,20,26,27)")->execute();
    $db->setQuery('UPDATE #__dpcalendar_tickets SET event_id=6 WHERE booking_id IN (16,18,20)')->execute();
    check($selection->collect($ids, $now)['buyers'] == $buyers, 'Inactive bookings and unselected dates cannot add a card');
    foreach (["catid='203'", "catid='204'", "catid='999'", "catid='202x'", "access=2", "access_content=-1",
        "state=0", "publish_up='2027-01-17 00:00:00'", "publish_down='2026-12-31 00:00:00'", "original_id=-1"] as $change) {
        $db->setQuery("UPDATE #__dpcalendar_events SET $change WHERE id=2")->execute();
        check(!$selection->collect([2], $now)['buyers']
            && !$selection->sampleEvents([2], $now), 'Booked event visibility ' . $change);
        $db->setQuery("UPDATE #__dpcalendar_events SET catid='202',access=1,access_content=1,state=1,
            publish_up=NULL,publish_down=NULL,original_id=0 WHERE id=2")->execute();
    }
    foreach (['access=2', 'published=0'] as $change) {
        $db->setQuery("UPDATE #__categories SET $change WHERE id=201")->execute();
        check(!$selection->collect($ids, $now)['buyers'], 'Restricted parent calendar ' . $change);
        $db->setQuery('UPDATE #__categories SET access=1,published=1 WHERE id=201')->execute();
    }
    $early = new DateTimeImmutable('2026-12-29 12:00:00 UTC');
    $inspection = Campaign::buyerPreflight($dry, $early, $db);
    check($inspection['schedule']['2027-01-16']['exclusions'] == [
        'ambiguous' => 1, 'invalid_address' => 1, 'inactive_booking' => 2, 'empty_address' => 1, 'inactive_ticket' => 3,
    ], 'Exclusion reasons by day');
    check($inspection['selection_only'] === true && $inspection['eligible'] === 10
        && $inspection['totals']['reminders'] === 9 && $inspection['totals']['cards'] === 11
        && !isset($inspection['buyers']) && !str_contains(json_encode($inspection, JSON_THROW_ON_ERROR), '@'),
        'Anonymous forecast before first due date');
    $forged = array_replace($dry, ['test_source' => 'sample', 'booking_ids' => '1', 'recipient' => 'holder@example.invalid',
        'considered' => ['guest@example.invalid' => true], 'planned' => 1]);
    check(Campaign::buyerPreflight($forged, $early, $db) === $inspection, 'Task parameters cannot supply recipients or history');
    $empty = Campaign::buyerPreflight(array_replace($forged, ['event_ids' => '201,202']), $early, $db);
    check($empty['eligible'] === 0 && $empty['totals']['reminders'] === 0, 'No sample fallback for public events without bookings');
    $empty = Campaign::buyerPreflight(array_replace($dry, ['event_ids' => '']), $early, $db);
    check($empty['schedule'] === [] && $empty['eligible'] === 0 && !$selection->sampleEvents([], $early),
        'Empty selection never includes all dates');
    $report = Campaign::run($dry, $now, $db);
    check($report['totals']['reminders'] === 9 && $report['totals']['cards'] === 11
        && Campaign::run($dry, $now, $db) === $report, 'Repeatable dry run');
    echo "PASS active buyers, calendar, account binding and anonymous forecast\n";
    $before = $db->setQuery('SELECT COUNT(*) FROM #__dpcalendar_bookings')->loadResult();
    $db->setQuery("UPDATE #__scheduler_tasks SET state=1, next_execution='2026-01-01 00:00:00'")->execute();
    $openTask = $scheduler->getTask(['includeCliExclusive' => false]);
    check($openTask instanceof Task, 'Dry run lock');
    check($scheduler->getTask(['id' => $data['id'], 'bypassScheduling' => true]) === null, 'Parallel start blocked');
    check($openTask->run(), 'Automatic dry run');
    check((int) $db->setQuery('SELECT state FROM #__scheduler_tasks')->loadResult() === 1, 'Dry run keeps the schedule');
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
    $admin->getInput()->server->set('REQUEST_METHOD', 'POST');
    $admin->getInput()->set('option', 'com_scheduler');
    $admin->getInput()->set('view', 'task');
    $container->share('AdministratorRouter', new Joomla\CMS\Router\AdministratorRouter());
    $admin->loadDocument($app->getDocument());
    (new ReflectionProperty($admin, 'template'))->setValue($admin, (object) [
        'template' => 'atum', 'parent' => '', 'params' => new Registry(),
    ]);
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
        $ajax = static function (array $values) use ($admin, $dispatcher): array {
            $input = $admin->getInput();
            $input->post->set('mailing', json_encode($values, JSON_THROW_ON_ERROR));
            $event = new Joomla\CMS\Event\Plugin\AjaxEvent('onAjaxCopymypagemailingpreview', ['subject' => $admin]);
            $dispatcher->dispatch($event->getName(), $event);

            return $event->getArgument('result')[0];
        };
        $admin->getInput()->server->set('HTTP_X_CSRF_TOKEN', Joomla\CMS\Session\Session::getFormToken());
        if (in_array('--editor', $argv, true)) {
            $admin->getLanguage()->load('joomla', JPATH_ADMINISTRATOR, 'de-DE', true);
            $admin->getLanguage()->load('com_scheduler', JPATH_ADMINISTRATOR, 'de-DE', true);
            $admin->getLanguage()->load('plg_editors_codemirror', JPATH_ADMINISTRATOR, 'de-DE', true);
            Factory::$document = $admin->getDocument();
            $manager = $admin->getDocument()->getWebAssetManager();
            foreach (['vendor', 'system', 'com_scheduler'] as $name) {
                $manager->getRegistry()->addRegistryFile('media/' . $name . '/joomla.asset.json');
            }
            $form->setValue('event_ids', 'params', '1,2');
            $form->setValue('title', null, 'FCV-Terminerinnerung');
            $form->setValue('mode', 'params', 'dry_run');
            $form->setValue('state', null, 0);
            $form->addControlField('task');
            $view = new class extends Joomla\Component\Scheduler\Administrator\View\Task\HtmlView {
                public $useCoreUI;
                public $fieldset;
                public $showOptions;

                public function editForm($form, $item): string
                {
                    $this->form = $form;
                    $this->item = $item;
                    $this->canDo = new Registry(['core.admin' => false]);
                    $this->setDocument($this->app->getDocument());
                    $this->setLayout('edit');
                    $this->addTemplatePath(JPATH_COMPONENT . '/tmpl/task');

                    return $this->loadTemplate();
                }
            };
            $item = clone $reopened;
            $item->taskOption = $options->findOption(Campaign::TYPE);
            $markup = $view->editForm($form, $item);
            check(str_contains($markup, 'id="task-form"') && str_contains($markup, 'id="jform_params_success_email"') && str_contains($markup, 'id="jform_params_failure_email"')
                && substr_count($markup, 'class="cmp-mail-template"') === 5, 'Native scheduler task markup');
            $path = sys_get_temp_dir() . '/cmp207-editors.html';
            check(!file_exists($path) && file_put_contents($path, $markup) === strlen($markup), 'Joomla task fixture');
        }
        $samplePreview = $ajax(array_replace($dry, ['account' => true, 'multiple' => true, 'several' => true, 'lead_days' => 3]));
        check(!isset($samplePreview['parts']) && str_contains($samplePreview['text'], 'In drei Tagen')
            && str_contains($samplePreview['text'], 'Ihr kommt als Gruppe?'), 'Preview event uses the shared renderer');
        check($ajax(array_replace($dry, ['main' => '<html><body>Alter Text</body></html>'])) === ['error' => 'MAIN'],
            'Old template flagged in preview');
        check($ajax(array_replace($dry, ['guest' => '<script>alert(1)</script>'])) === ['error' => 'GUEST'],
            'Preview rejects unsafe content and identifies field');
        $admin->getInput()->server->set('REQUEST_METHOD', 'GET');
        try {
            $ajax($dry);
            check(false, 'GET preview must fail');
        } catch (RuntimeException $error) {
            check($error->getCode() === 403, 'Preview requires POST');
        }
        $admin->getInput()->server->set('REQUEST_METHOD', 'POST');
        // An established session rejects a bad token without the new-session login redirect.
        $admin->getSession()->set('session.counter', 2);
        $admin->getInput()->server->set('HTTP_X_CSRF_TOKEN', 'invalid');
        try {
            $ajax($dry);
            check(false, 'Preview requires a token');
        } catch (RuntimeException $error) {
            check($error->getCode() === 403, 'Invalid preview token');
        }
        check($taskState() === $before && $snapshot() === $business && $mailRequests === 0 && $countRuns() === 0,
            'Preview does not write or send');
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
        try {
            $ajax($dry);
            check(false, 'Unauthorized user must not preview');
        } catch (RuntimeException $error) {
            check($error->getCode() === 403, 'Preview checks edit permission');
        }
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

    // Exercise a page boundary with a repeated address spanning two pages.
    for ($i = 29; $i <= 104; ++$i) {
        $seed($i, 'page' . $i, 1);
    }
    $seed(105, 'guest', 2);
    $seed(106, 'page29', 1, 'Different');
    $seed(107, 'mixed', 1, 'Max');
    $paged = $selection->collect($ids, $now);
    check($paged['counts']['eligible'] === 84 && $paged['counts']['ambiguous'] === 2
        && array_column($paged['buyers']['guest@example.invalid']['events'], 'ticketCount') === [2, 3]
        && $paged['buyers']['mixed@example.invalid']['events'][0]['account']
        && $paged['buyers']['mixed@example.invalid']['events'][0]['guest'], 'Pagination, identity and mixed hints');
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
    $seed(110, 'testbuyer', 2, 'Test', 0, 'guest');
    $seed(111, 'testbuyer', 1, 'Test', 0, 'guest');
    $seed(112, 'testbuyer', 1, 'Test', 0, 'guest');
    $seed(113, 'testbuyer', 3, 'Test', 0, 'guest');
    $seed(114, 'testbuyer', 4, 'Test', 0, 'guest');
    $seed(115, 'other', 1, 'Max', 0, 'guest');
    $seed(116, 'mixed', 1, 'Max', 12, 'authenticated');
    $seed(117, 'mixed', 2, 'Max', 0, 'guest');
    $seed(118, 'registration', 2, 'Alex', 13, 'checkout-registration');
    $seed(119, 'testbuyer', 6, 'Test', 0, 'guest');
    $seed(120, 'testbuyer', 1, 'Test', 0, 'guest', 1, 6);
    $db->setQuery("INSERT INTO #__dpcalendar_tickets (booking_id,event_id,uid,user_id,state)
        VALUES (111,1,'extra',0,1)")->execute();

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
    $testBuyer = $selection->testSelection([1, 2, 8], [110, 111, 112], $time)['buyers']['testbuyer@example.invalid'];
    check(array_column($testBuyer['events'], 'id') === [1, 2], 'Distinct event IDs');
    $cards = $templates->render($testBuyer['firstName'], $testBuyer['events'], true);
    check(substr_count($cards['html'], 'Gleicher Titel') === 2 && str_contains($cards['html'], 'Rot &quot;A&quot; &amp; B')
        && !str_contains($cards['html'], 'Du möchtest deine Tickets weitergeben?'), 'Titles and alt escaping');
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
    $day = $selection->testSelection([6], [119], $time)['buyers']['testbuyer@example.invalid'];
    check(str_contains($templates->render('Test', $day['events'])['text'], 'Ganztägig'), 'All-day event');
    foreach (['16', '17', '18', '19', '20', '21', '22', '110, 115', '110, 1', '999', '113', '114', '120'] as $idsRejected) {
        check($runner->preflight(array_replace($test, ['booking_ids' => $idsRejected]), $time)['planned'] === 0,
            'Rejected selection ' . $idsRejected);
    }
    $setEvent(1, 'Eröffnungssitzung', '2027-01-23 18:30:00', ['image_intro' => 'https://example.invalid/image.jpg']);
    $without = $selection->testSelection([1], [111], $time)['buyers']['testbuyer@example.invalid'];
    $textOnly = $templates->render('Test', $without['events'], true);
    check(!str_contains($textOnly['html'], 'class="event-photo"') && count($textOnly['parts']) === 3, 'No sample substitution');
    $setEvent(1, 'Gleicher Titel', '2027-01-23 18:30:00', ['image_intro' => $blue]);
    $shared = $selection->testSelection([1, 2], [110, 111], $time)['buyers']['testbuyer@example.invalid'];
    $duplicate = $templates->render('Test', $shared['events'], true);
    check(count($duplicate['parts']) === 4 && substr_count($duplicate['html'], 'cid:' . hash('sha256', $full['bytes'])) === 2, 'Image deduplication');
    echo "PASS selected test bookings, images, dates and dashboard\n";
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
    check(TestApproval::verify($private, $root, 'fixture207', $data['id'], $test) === null, 'Legacy approval is invalid');
    $private['signature'] = TestApproval::signature($root, 'fixture207', $data['id'], $test, $address);
    check(TestApproval::verify($private, $root, 'fixture207', $data['id'], $test) === $address, 'Test approval');
    check(TestApproval::verify($private, $dev, 'fixture207', $data['id'], $test) === null
        && TestApproval::verify($private, $root, 'other', $data['id'], $test) === null
        && TestApproval::verify($private, $root, 'fixture207', $data['id'] + 1, $test) === null
        && TestApproval::verify($private, $root, 'fixture207', $data['id'], array_replace($test, ['lead_days' => 25])) === null
        && TestApproval::verify($private, $root, 'fixture207', $data['id'], array_replace($test, ['event_ids' => ['1', '2']])) === null
        && TestApproval::verify($private, $root, 'fixture207', $data['id'], array_replace($test, ['subject' => 'Andere Vorschau'])) === null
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
    $sample = array_replace($sample, array_intersect_key($test, Templates::defaults()));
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
    check(str_contains($mime, 'To: ' . $address) && str_contains(mb_decode_mimeheader($mime), 'Subject: [TEST] ')
        && !preg_match('/^(?:Cc|Bcc):/mi', $mime)
        && !str_contains($mime, 'testbuyer@example.invalid') && !str_contains($mime, 'holder@example.invalid')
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
    foreach (['Aktueller Titel', '20:45 Uhr', 'Gleicher Titel', '14:00 Uhr', 'Helau Test!'] as $value) {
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
            && !str_contains($mail->Body, 'example.invalid/blocked.jpg') && !str_contains($mail->Body, 'Du möchtest deine Tickets weitergeben?'),
            'Sample HTML and subject');
        foreach ([$mail->Body, $mail->AltBody] as $body) {
            check(str_contains($body, 'Helau Anna!') && str_contains($body, '19:30 Uhr') && str_contains($body, '14:00 Uhr')
                && strpos($body, 'Erster') < strpos($body, 'Zweiter') && !str_contains($body, 'Cancelled')
                && !str_contains($body, 'Du möchtest deine Tickets weitergeben?'), 'Chronological sample alternatives');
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
    $fcvExpected = [];
    foreach ($fcvGroups as $i => $bundle) {
        $local = 'shape' . $i;
        $mailKey = $local . '@example.invalid';
        $fcvExpected[$mailKey] = array_values(array_unique(array_merge(...$bundle)));
        sort($fcvExpected[$mailKey], SORT_NUMERIC);
        foreach ($bundle as $terms) {
            $seed(++$fcvId, $local, $terms[0]);
            if (count($terms) === 2) {
                $db->setQuery("INSERT INTO #__dpcalendar_tickets (booking_id,event_id,uid,user_id,state,email)
                    VALUES ($fcvId,$terms[1],'second$fcvId',0,1,'holder@example.invalid')")->execute();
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
    $fcvOk = $fcvSelect->collect($fcvIds, $early);
    check($fcvId === 546 && count($fcvOk['buyers']) === 37, 'Synthetic control: 46 bookings, 37 addresses');
    $fcvCards = 0;
    foreach ($fcvExpected as $key => $wanted) {
        $actualIds = array_column($fcvOk['buyers'][$key]['events'] ?? [], 'id');
        check($actualIds === $wanted, 'Exactly the dates of the matching synthetic buyer');
        $fcvCards += count($actualIds);
    }
    check($fcvCards === 47, 'Synthetic control: 47 unique cards');
    $expectedSchedule = [
        '2027-01-16' => ['due' => 14, 'already_considered' => 0, 'reminders' => 14, 'cards' => 21, 'exclusions' => []],
        '2027-01-23' => ['due' => 11, 'already_considered' => 3, 'reminders' => 8, 'cards' => 10, 'exclusions' => []],
        '2027-01-24' => ['due' => 14, 'already_considered' => 3, 'reminders' => 11, 'cards' => 12, 'exclusions' => []],
        '2027-01-30' => ['due' => 8, 'already_considered' => 4, 'reminders' => 4, 'cards' => 4, 'exclusions' => []],
    ];
    $expectedTotals = ['due' => 47, 'already_considered' => 10, 'reminders' => 37, 'cards' => 47];
    $fcvRunsBefore = $countRuns();
    $fcvMailBefore = [count($smtp->messages), count($sampleSmtp->messages)];
    $fcvReport = Campaign::buyerPreflight($fcvDry, $early, $db);
    check($fcvReport['eligible'] === 37 && $fcvReport['selection_only'] === true && $fcvReport['lead_days'] === 7
        && $fcvReport['schedule'] === $expectedSchedule && $fcvReport['totals'] === $expectedTotals
        && !str_contains(json_encode($fcvReport, JSON_THROW_ON_ERROR), '@'), 'FCV season forecast');
    $considered = [];
    foreach ($expectedSchedule as $date => $expectedDay) {
        $at = new DateTimeImmutable($date . ' 10:00:00', $zone);
        $day = Campaign::dayPlan($fcvOk['buyers'], $at, 7, $considered);
        check(count($day['reminders']) === $expectedDay['reminders'] && $day['due'] === $expectedDay['due']
            && $day['already_considered'] === $expectedDay['already_considered'], 'Daily counts ' . $date);
        foreach ($day['reminders'] as $address => $reminder) {
            $wanted = $fcvExpected[$address];
            check(!isset($considered[$address]) && $reminder['trigger']['id'] === $wanted[0]
                && array_column($reminder['events'], 'id') === $wanted, 'Exactly the dates of the matching buyer');
            $considered[$address] = true;
        }
    }
    check(count($considered) === 37, 'One reminder per buyer and season');
    echo 'PASS FCV schedule ', json_encode($fcvReport, JSON_THROW_ON_ERROR), "\n";

    foreach (['UTC', 'America/New_York', 'Asia/Tokyo'] as $serverZone) {
        date_default_timezone_set($serverZone);
        foreach (['09:59:59' => 0, '10:00:00' => 14, '23:59:59' => 14] as $timeOfDay => $due) {
            $at = new DateTimeImmutable('2027-01-16 ' . $timeOfDay, $zone);
            $plan = Campaign::dayPlan($fcvOk['buyers'], $at->setTimezone(new DateTimeZone($serverZone)), 7);
            check($plan['due'] === $due, 'Berlin day boundary ' . $timeOfDay);
        }
        foreach (['2027-01-17 00:00:00', '2027-01-17 10:00:00'] as $next) {
            check(!Campaign::dayPlan($fcvOk['buyers'], new DateTimeImmutable($next, $zone), 7)['reminders'],
                'No catch-up on the following day');
        }
        check(Campaign::buyerPreflight($fcvDry, $early, $db) === $fcvReport, 'Server timezone independent forecast');
    }
    date_default_timezone_set('UTC');
    $missed = Campaign::buyerPreflight($fcvDry, new DateTimeImmutable('2027-01-17 10:00', $zone), $db);
    check(!isset($missed['schedule']['2027-01-16']) && $missed['schedule']['2027-01-23']['reminders'] === 11
        && $missed['totals']['reminders'] === 28, 'A missed day permits only later, regularly due dates');
    $testDates = array_replace($fcvDry, ['event_ids' => '302,303', 'lead_days' => 25]);
    $testDays = Campaign::buyerPreflight($testDates, $early, $db)['schedule'];
    check(array_keys($testDays) === ['2027-01-05', '2027-01-06']
        && $testDays['2027-01-05']['reminders'] === 11 && $testDays['2027-01-06']['already_considered'] === 2,
        'Custom lead time and next-day overlap');
    $sameDay = ['buyer' => ['firstName' => 'A', 'events' => [
        ['id' => 1, 'start' => new DateTimeImmutable('2027-01-23 09:00:00', $zone)],
        ['id' => 2, 'start' => new DateTimeImmutable('2027-01-23 19:00:00', $zone)],
    ]]];
    $day = Campaign::dayPlan($sameDay, $now, 7);
    check($day['due'] === 1 && $day['reminders']['buyer']['trigger']['id'] === 1
        && array_column($day['reminders']['buyer']['events'], 'id') === [1, 2], 'One trigger per address and day');
    $dst = ['a' => ['firstName' => 'A', 'events' => [
        ['id' => 1, 'start' => new DateTimeImmutable('2028-03-26 00:30:00', $zone)],
    ]]];
    check(Campaign::dayPlan($dst, new DateTimeImmutable('2028-03-19 10:00:00', $zone), 7)['due'] === 1,
        'Local date across a UTC day boundary');
    $dst['a']['events'][0]['start'] = new DateTimeImmutable('2028-04-01 19:30:00', $zone);
    check(Campaign::dayPlan($dst, new DateTimeImmutable('2028-03-25 10:00:00', $zone), 7)['due'] === 1,
        'Calendar days across Berlin daylight saving time');

    // Changing unrelated fixture columns must never affect the selection or the account hint.
    $db->setQuery("UPDATE #__dpcalendar_bookings SET raw_data='not-json', transaction_id='different',
        payment_provider='unknown', price=0, currency='XXX' WHERE id BETWEEN 501 AND 546")->execute();
    check($fcvSelect->collect($fcvIds, $early) == $fcvOk && Campaign::buyerPreflight($fcvDry, $early, $db) === $fcvReport,
        'Identical cards and forecast with different unrelated fields');
    $db->setQuery('UPDATE #__scheduler_tasks SET state=0, params=' . $db->quote(Campaign::serialize($fcvDry)))->execute();
    $before = $taskState();
    $business = $snapshot();
    Factory::$application = $admin;
    $plugin->setApplication($admin);
    try {
        $result = $manualRun($user);
        $actual = json_decode($result['output'], true, 512, JSON_THROW_ON_ERROR);
        $expected = Campaign::buyerPreflight($fcvDry, new DateTimeImmutable('now'), $db);
        check($result['status'] === Joomla\Component\Scheduler\Administrator\Task\Status::OK
            && $actual === $expected && !preg_match('/@|shape\d|fixture-|holder|Anna|booking_id|event_id|ticket_id/', $result['output']),
            'Disabled scheduler delivers only the anonymous season forecast');
    } finally {
        $plugin->setApplication($app);
        Factory::$application = $app;
        $app->getSession()->set('user', $user);
    }
    check((int) $before['state'] === 0 && $before === $taskState() && $business === $snapshot()
        && $mailRequests === 0 && $countRuns() === $fcvRunsBefore && $db->paymentReads === 0
        && $fcvMailBefore === [count($smtp->messages), count($sampleSmtp->messages)],
        'Forecast writes no business data, mail or reservations and never queries payment fields');
    echo 'PASS FCV disabled scheduler ', json_encode($actual, JSON_THROW_ON_ERROR), "\n";

    $seed(547, 'late', 301);
    $seed(548, 'late', 304);
    $seed(549, 'shape0', 304);
    $lateBuyers = $fcvSelect->collect($fcvIds, new DateTimeImmutable('2027-01-17 10:00:00', $zone))['buyers'];
    $run = Campaign::dayPlan($lateBuyers, new DateTimeImmutable('2027-01-17 10:00:00', $zone), 7);
    check(!$run['reminders'], 'A short-notice booking cannot trigger a late reminder');
    $run = Campaign::dayPlan($lateBuyers, new DateTimeImmutable('2027-01-30 10:00:00', $zone), 7, $considered);
    check(array_keys($run['reminders']) === ['late@example.invalid']
        && array_column($run['reminders']['late@example.invalid']['events'], 'id') === [304]
        && !isset($run['reminders']['shape0@example.invalid']), 'Later regular date and existing season history');
    echo "PASS Berlin day boundaries, missed days, short-notice bookings and season history\n";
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
