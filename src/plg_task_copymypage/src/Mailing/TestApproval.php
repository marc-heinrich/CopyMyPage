<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Plugin\System\CopyMyPage\Extension\CopyMyPage as SystemPlugin;

final class TestApproval
{
    public const HOST = 'test.copymypage.de';
    public const PARAMETER = 'mailing_approval_dir';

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

    public static function address(CMSApplicationInterface $app, int $taskId, array $params, string $path): ?string
    {
        try {
            $directory = ApprovalDirectory::resolve($path, JPATH_ROOT);

            return self::verify($directory->read(), $directory->root, (string) $app->get('secret'), $taskId, $params);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Administrative preflight only. Never return the address, file contents or a filesystem path. */
    public static function diagnose(string $path, string $secret, int $taskId, array $params): array
    {
        try {
            $directory = ApprovalDirectory::resolve($path, JPATH_ROOT);
        } catch (\RuntimeException $error) {
            return ['approval_directory' => $error->getMessage(), 'approval' => 'unchecked'];
        }

        return ['approval_directory' => 'accessible', 'approval' => self::status($directory, $secret, $taskId, $params)];
    }

    public static function status(ApprovalDirectory $directory, string $secret, int $taskId, array $params): string
    {
        try {
            $approval = $directory->read();
            if ($approval === null) {
                return 'absent';
            }
            if (($params['mode'] ?? '') !== 'test_send') {
                return 'test_send_required';
            }
            if (($params['notifications'] ?? null) !== Campaign::NOTIFICATIONS) {
                return 'mismatch';
            }

            return self::verify($approval, $directory->root, $secret, $taskId, $params) !== null ? 'valid' : 'mismatch';
        } catch (\RuntimeException $error) {
            return $error->getMessage();
        }
    }

    public static function signature(string $root, string $secret, int $taskId, array $params, string $address): string
    {
        $data = [self::HOST, $root, $taskId, $params['test_run_id'], $address, Campaign::serialize($params)];

        return hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), $secret);
    }

    public static function verify(mixed $approval, string $root, string $secret, int $taskId, array $params): ?string
    {
        if (!is_array($approval) || count($approval) !== 6 || $secret === '' || $taskId < 1
            || ($approval['site'] ?? null) !== self::HOST || ($approval['root'] ?? null) !== $root
            || ($approval['task_id'] ?? null) !== $taskId || ($approval['run_id'] ?? null) !== ($params['test_run_id'] ?? null)
            || !is_string($approval['run_id'] ?? null) || !is_string($approval['recipient'] ?? null)
            || !is_string($approval['signature'] ?? null)
            || !self::validAddress($approval['recipient'])
        ) {
            return null;
        }
        $signature = self::signature($root, $secret, $taskId, $params, $approval['recipient']);

        return hash_equals($signature, $approval['signature']) ? $approval['recipient'] : null;
    }

    public static function validAddress(string $address): bool
    {
        return strlen($address) <= 254 && preg_match('/^[\x21-\x7e]+$/D', $address) === 1
            && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
    }
}
