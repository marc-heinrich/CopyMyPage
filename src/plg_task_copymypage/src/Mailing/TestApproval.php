<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Plugin\System\CopyMyPage\Extension\CopyMyPage as SystemPlugin;

final class TestApproval
{
    private const HOST = 'test.copymypage.de';
    private const FILE = '.copymypage-event-mailing-test.json';

    public static function webcron(CMSApplicationInterface $app): bool
    {
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg' || !$app->isClient('site')
            || !class_exists(SystemPlugin::class) || !SystemPlugin::consumeMailingWebcron($app)
        ) {
            return false;
        }
        $config = ComponentHelper::getParams('com_scheduler');
        $key = $config->get('webcron.key');
        $input = $app->getInput();

        return $config->get('webcron.enabled') && !$config->get('lazy_scheduler.enabled', true)
            && is_string($key) && self::requestMatches($_SERVER, $_GET, $_POST, $key)
            && $input->get('hash') === $key && $input->getInt('id', 0) === 0;
    }

    public static function requestMatches(array $server, array $get, array $post, string $key): bool
    {
        $route = ['option' => 'com_ajax', 'plugin' => 'RunSchedulerWebcron', 'group' => 'system', 'format' => 'json'];

        return ($server['REQUEST_METHOD'] ?? '') === 'POST'
            && ($server['HTTP_HOST'] ?? '') === self::HOST && ($server['SERVER_NAME'] ?? '') === self::HOST
            && ($server['SCRIPT_NAME'] ?? '') === '/index.php'
            && in_array($server['HTTPS'] ?? '', ['on', '1'], true)
            && $get == $route && array_keys($post) === ['hash']
            && is_string($post['hash']) && $key !== '' && hash_equals($key, $post['hash']);
    }

    public static function address(CMSApplicationInterface $app, int $taskId, array $params): ?string
    {
        $root = realpath(JPATH_ROOT);
        if (!$root || !is_readable(dirname($root) . '/' . self::FILE)) {
            return null;
        }
        $path = dirname($root) . '/' . self::FILE;
        if (realpath($path) !== $path || !is_file($path) || (fileperms($path) & 0077) !== 0) {
            return null;
        }
        $raw = @file_get_contents($path, false, null, 0, 4097);
        if ($raw === false || strlen($raw) > 4096) {
            return null;
        }

        return self::verify(json_decode($raw, true), $root, (string) $app->get('secret'), $taskId, $params);
    }

    public static function verify(mixed $approval, string $root, string $secret, int $taskId, array $params): ?string
    {
        if (!is_array($approval) || count($approval) !== 6 || $secret === '' || $taskId < 1
            || ($approval['site'] ?? null) !== self::HOST || ($approval['root'] ?? null) !== $root
            || ($approval['task_id'] ?? null) !== $taskId || ($approval['run_id'] ?? null) !== ($params['test_run_id'] ?? null)
            || !is_string($approval['recipient'] ?? null) || !is_string($approval['signature'] ?? null)
            || !self::validAddress($approval['recipient'])
        ) {
            return null;
        }
        $data = [self::HOST, $root, $taskId, $approval['run_id'], $approval['recipient'], Campaign::serialize($params)];
        $signature = hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), $secret);

        return hash_equals($signature, $approval['signature']) ? $approval['recipient'] : null;
    }

    public static function validAddress(string $address): bool
    {
        return strlen($address) <= 254 && preg_match('/^[\x21-\x7e]+$/D', $address) === 1
            && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
    }
}
