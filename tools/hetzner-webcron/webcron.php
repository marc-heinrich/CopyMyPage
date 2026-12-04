<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

umask(0077);

function schedulerReady(string $root, string $key): bool
{
    $file = $root . '/configuration.php';
    if (!is_file($file)
        || !is_readable($root . '/plugins/system/copymypage/services/provider.php')
        || !is_readable($root . '/plugins/system/copymypage/src/Extension/CopyMyPage.php')) {
        throw new RuntimeException('Joomla or the CopyMyPage system plugin is missing.');
    }
    require_once $file;
    $site = new JConfig();
    if ($site->offline || is_file($root . '/.cmp-update-in-progress')
        || is_file($root . '/administrator/components/com_joomlaupdate/update.php')) {
        return false;
    }
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $site->dbprefix) || !empty($site->dbencryption)) {
        throw new RuntimeException('Joomla database configuration is unsupported.');
    }
    $db = mysqli_init();
    $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    $db->options(MYSQLI_OPT_READ_TIMEOUT, 5);
    $db->real_connect($site->host, $site->user, $site->password, $site->db);
    $extensions = $db->query("SELECT element, params FROM `{$site->dbprefix}extensions` WHERE enabled=1 AND (
        (type='component' AND element='com_scheduler') OR
        (type='plugin' AND folder='system' AND element IN ('copymypage','schedulerunner','tasknotification'))
    )")->fetch_all(MYSQLI_ASSOC);
    $db->close();
    $enabled = array_column($extensions, 'params', 'element');
    $scheduler = json_decode($enabled['com_scheduler'] ?? '', true);
    if (!isset($enabled['copymypage'], $enabled['schedulerunner'], $enabled['tasknotification'])
        || !empty($scheduler['lazy_scheduler']['enabled'] ?? 1)
        || empty($scheduler['webcron']['enabled'])
        || !hash_equals((string) ($scheduler['webcron']['key'] ?? ''), $key)) {
        throw new RuntimeException('Scheduler configuration requires review. No HTTP request sent.');
    }
    return true;
}

try {
    $lock = fopen(__DIR__ . '/webcron.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException('lock unavailable');
    }
    if (!flock($lock, LOCK_EX | LOCK_NB, $busy)) {
        if ($busy) {
            exit(0);
        }
        throw new RuntimeException('lock failed');
    }

    $pending = __DIR__ . '/webcron.pending';
    if (file_exists($pending)) {
        throw new RuntimeException('Previous request unresolved. Check Joomla history before resuming.');
    }
    if (is_file(__DIR__ . '/webcron.pause')) {
        exit(0);
    }

    $config = require __DIR__ . '/webcron.config.php';
    $url = $config['url'];
    $key = $config['key'];
    $requests = $config['requests'] ?? 4;
    $timeout = $config['timeout'] ?? 45;
    $endpoint = parse_url($url);
    // The local HTTP exception exists for the isolated loopback test server.
    $local = ($endpoint['host'] ?? '') === '127.0.0.1';
    if (!(($endpoint['scheme'] ?? '') === 'https' || ($local && ($endpoint['scheme'] ?? '') === 'http'))
        || !filter_var($url, FILTER_VALIDATE_URL) || !str_ends_with($endpoint['path'] ?? '', '/index.php')
        || isset($endpoint['user']) || isset($endpoint['query']) || isset($endpoint['fragment'])
        || !is_string($key) || !preg_match('/^[A-Za-z0-9]+$/D', $key)
        || !is_int($requests) || $requests < 1 || $requests > 5
        || !is_int($timeout) || $timeout < 1 || $timeout * $requests > 240) {
        throw new RuntimeException('invalid Webcron configuration');
    }

    $url .= '?option=com_ajax&plugin=RunSchedulerWebcron&group=system&format=json';
    for ($request = 1; $request <= $requests; ++$request) {
        clearstatcache(true, __DIR__ . '/webcron.pause');
        if (is_file(__DIR__ . '/webcron.pause') || !schedulerReady($config['joomla_root'], $key)) {
            break;
        }

        $body = '';
        $http = curl_init($url);
        if (!curl_setopt_array($http, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['hash' => $key]),
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > 65536) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ])) {
            throw new RuntimeException('could not configure the HTTPS request');
        }

        $marker = fopen($pending, 'x');
        $record = gmdate('c') . ' request ' . $request . PHP_EOL;
        if ($marker === false || fwrite($marker, $record) !== strlen($record) || !fsync($marker)) {
            throw new RuntimeException('could not record the pending request');
        }
        fclose($marker);

        $received = curl_exec($http);
        $status = curl_getinfo($http, CURLINFO_RESPONSE_CODE);
        $response = json_decode($body, true);
        if (!$received || $status !== 200 || ($response['success'] ?? null) !== true) {
            throw new RuntimeException('Webcron request unconfirmed (HTTP ' . $status . ', curl ' . curl_errno($http) . ')');
        }
        if (!unlink($pending)) {
            throw new RuntimeException('could not clear the pending request');
        }
    }
} catch (Throwable $error) {
    $message = get_class($error) === RuntimeException::class ? $error->getMessage() : 'runner unavailable';
    fwrite(STDERR, 'Joomla Webcron: ' . $message . PHP_EOL);
    exit(1);
}
