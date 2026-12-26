<?php
declare(strict_types=1);

use CopyMyPage\MailingCli\Audit;
use CopyMyPage\MailingCli\Command;
use Joomla\CMS\Factory;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseFactory;
use Joomla\DI\Container;
use Joomla\Plugin\Task\CopyMyPage\Mailing\ApprovalDirectory;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestApproval;
use Joomla\Registry\Registry;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
ini_set('display_errors', '0');
ini_set('log_errors', '0');
ini_set('zend.exception_ignore_args', '1');
umask(0077);
date_default_timezone_set('UTC');

function terminalMode(string $mode): string
{
    $binary = is_executable('/usr/bin/stty') ? '/usr/bin/stty' : '/bin/stty';
    $process = @proc_open([$binary, $mode], [STDIN, ['pipe', 'w'], ['file', '/dev/null', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('terminal_unavailable');
    }
    $output = trim(stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    if (proc_close($process) !== 0 || ($mode === '-g' && !preg_match('/^[a-f0-9:]+$/D', $output))) {
        throw new RuntimeException('terminal_unavailable');
    }

    return $output;
}

function prompt(string $message, bool $private): string
{
    if (!stream_isatty(STDIN) || !stream_isatty(STDOUT)) {
        throw new RuntimeException('interactive_terminal_required');
    }
    $saved = null;
    if ($private) {
        $saved = terminalMode('-g');
        register_shutdown_function(static function () use (&$saved): void {
            if ($saved !== null) {
                terminalMode($saved);
            }
        });
        terminalMode('-echo');
    }
    try {
        fwrite(STDOUT, $message);
        $line = fgets(STDIN, 256);
        if ($line === false || !str_ends_with($line, "\n")) {
            throw new RuntimeException('invalid_input');
        }

        return rtrim($line, "\r\n");
    } finally {
        if ($saved !== null) {
            terminalMode($saved);
            $saved = null;
            fwrite(STDOUT, PHP_EOL);
        }
    }
}

function openInstallation(string $joomla): Command
{
    foreach (['gd', 'curl', 'mysqli', 'mbstring', 'openssl', 'tokenizer', 'simplexml', 'json'] as $module) {
        if (!extension_loaded($module)) {
            throw new RuntimeException('missing_module_' . $module);
        }
    }
    if (PHP_VERSION_ID < 80400 || PHP_OS_FAMILY !== 'Linux') {
        throw new RuntimeException('unsupported_runtime');
    }
    $home = substr($joomla, 0, -strlen('/public_html/test-copymypage'));
    if (__DIR__ !== $home . '/private/copymypage-mailing') {
        throw new RuntimeException('tool_directory_mismatch');
    }
    $root = realpath($joomla);
    if (!$root || !is_readable($root . '/configuration.php')) {
        throw new RuntimeException('installation_inaccessible');
    }
    foreach (['includes/defines.php', 'libraries/vendor/autoload.php', 'plugins/task/copymypage/copymypage.xml',
        'plugins/task/copymypage/services/provider.php', 'plugins/task/copymypage/src/Extension/CopyMyPage.php',
        'plugins/system/copymypage/services/provider.php', 'plugins/system/copymypage/src/Extension/CopyMyPage.php',
        'plugins/task/copymypage/src/Mailing/ApprovalDirectory.php', 'plugins/task/copymypage/src/Mailing/Campaign.php',
        'plugins/task/copymypage/src/Mailing/Recipients.php', 'plugins/task/copymypage/src/Mailing/TestApproval.php',
        'plugins/task/copymypage/src/Mailing/TestRun.php', 'plugins/task/copymypage/src/Mailing/Templates.php',
        'plugins/task/copymypage/src/Mailing/EventImages.php', 'plugins/task/copymypage/src/Mailing/TestMailer.php',
        'components/com_copymypage/src/Service/NativePayPalProviderRegistry.php',
        'components/com_copymypage/src/Helper/Helpers/ImageHelper.php'] as $path) {
        if (!is_file($root . '/' . $path) || !is_readable($root . '/' . $path)) {
            throw new RuntimeException('installation_incomplete');
        }
    }
    define('_JEXEC', 1);
    define('JDEBUG', false);
    define('JPATH_BASE', $root);
    require $root . '/plugins/task/copymypage/src/Mailing/ApprovalDirectory.php';
    $directory = ApprovalDirectory::forCli($joomla, __DIR__);
    require $root . '/includes/defines.php';
    $loader = require $root . '/libraries/vendor/autoload.php';
    $loader->addPsr4('Joomla\\Plugin\\Task\\CopyMyPage\\', $root . '/plugins/task/copymypage/src');
    $loader->addPsr4('Joomla\\Component\\CopyMyPage\\Site\\', $root . '/components/com_copymypage/src');
    if (realpath($root . '/configuration.php') !== $root . '/configuration.php') {
        throw new RuntimeException('installation_invalid');
    }
    require $root . '/configuration.php';
    $site = new JConfig();
    if (Version::MAJOR_VERSION !== 6 || !empty($site->offline) || !empty($site->dbencryption)
        || $site->dbtype !== 'mysqli' || !preg_match('/^[A-Za-z0-9_]{1,64}$/D', $site->dbprefix)
        || !is_string($site->secret) || $site->secret === ''
        || !in_array(rtrim($site->live_site ?? '', '/'), ['', 'https://' . TestApproval::HOST], true)
        || file_exists($root . '/.cmp-update-in-progress')
        || file_exists($root . '/administrator/components/com_joomlaupdate/update.php')
    ) {
        throw new RuntimeException('installation_invalid');
    }
    $_SERVER['HTTP_HOST'] = TestApproval::HOST;
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['REQUEST_URI'] = '/';
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'] = '/index.php';
    // Uri::root() needs only the public site URL for resolving local event images.
    Factory::$container = new Container();
    Factory::getContainer()->share('config', new Registry(['live_site' => 'https://' . TestApproval::HOST]), true);
    $db = (new DatabaseFactory())->getDriver('mysqli', [
        'host' => $site->host, 'user' => $site->user, 'password' => $site->password,
        'database' => $site->db, 'prefix' => $site->dbprefix, 'utf8mb4' => true,
    ]);
    $db->connect();
    $connection = $db->getConnection();
    // Read-only autocommit statements see fresh data after interactive confirmation.
    if (!$connection->query('SET SESSION TRANSACTION READ ONLY')) {
        throw new RuntimeException('read_only_unavailable');
    }

    return new Command($directory, new Audit($db, $directory, $site->secret), $site->secret,
        prompt(...), static fn(string $line) => fwrite(STDOUT, $line . PHP_EOL));
}

try {
    require __DIR__ . '/Command.php';
    [$action, $joomla, $id, $run] = Command::arguments(array_slice($argv, 1));
    if ($action === 'help' || $action === '--help') {
        echo "php approval.php check JOOMLA\nphp approval.php new-id\nphp approval.php status JOOMLA ID\n",
            "php approval.php create JOOMLA ID\nphp approval.php revoke JOOMLA ID RUN_ID\n",
            "JOOMLA = absoluter Pfad zu public_html/test-copymypage. ID = Joomla-Aufgaben-ID.\n",
            "create und revoke verlangen ein interaktives Terminal. Keine Adresse als Argument.\n";
        exit(0);
    }
    if ($action === 'new-id') {
        echo bin2hex(random_bytes(16)), PHP_EOL;
        exit(0);
    }
    require __DIR__ . '/WebcronTarget.php';
    require __DIR__ . '/ApprovalFiles.php';
    require __DIR__ . '/Audit.php';
    exit(openInstallation($joomla)->run($action, $id, $run));
} catch (Throwable $error) {
    $reasons = [
        'invalid_arguments', 'terminal_unavailable', 'interactive_terminal_required', 'invalid_input',
        'unsupported_runtime', 'installation_inaccessible', 'installation_incomplete', 'installation_invalid',
        'invalid_installation', 'invalid_directory', 'invalid_owner', 'invalid_permissions_or_type',
        'inaccessible_or_open_basedir', 'tool_directory_mismatch', 'plugin_directory_mismatch',
        'read_only_unavailable', 'ambiguous_extension', 'invalid_file', 'invalid_address', 'cancelled',
        'conditions_changed', 'lock_unavailable', 'approval_conflict', 'write_failed', 'publish_failed_or_conflict',
        'verification_failed', 'manual_review_required', 'approval_mismatch', 'approval_changed', 'revoke_failed',
        'missing_module_gd', 'missing_module_curl', 'missing_module_mysqli', 'missing_module_mbstring',
        'missing_module_openssl', 'missing_module_tokenizer', 'missing_module_simplexml', 'missing_module_json',
    ];
    $reason = in_array($error->getMessage(), $reasons, true) ? $error->getMessage() : 'check_failed';
    fwrite(STDERR, 'error=' . $reason . PHP_EOL);
    exit(1);
}
