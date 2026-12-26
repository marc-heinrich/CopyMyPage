<?php
declare(strict_types=1);

namespace CopyMyPage\MailingCli;

use Joomla\Plugin\Task\CopyMyPage\Mailing\ApprovalDirectory;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestApproval;
use RuntimeException;

final class WebcronTarget
{
    public static function inspect(ApprovalDirectory $directory, array $scheduler): array
    {
        $base = $directory->home . '/private/copymypage-webcron';
        $result = ['webcron_target' => 'unclear', 'pause' => 'unknown', 'pending' => 'unknown'];
        clearstatcache(true);
        if (str_replace('\\', '/', @realpath($base) ?: '') !== $base || @is_link($base) || !@is_readable($base)) {
            return $result;
        }
        $entries = @scandir($base);
        if ($entries === false) {
            return $result;
        }
        foreach (['pause', 'pending'] as $marker) {
            $result[$marker] = in_array('webcron.' . $marker, $entries, true) ? 'present' : 'absent';
        }
        $file = $base . '/webcron.config.php';
        if (!@is_file($base . '/webcron.php') || !@is_readable($base . '/webcron.php')
            || @is_link($base . '/webcron.php') || @is_link($file) || !@is_file($file)
        ) {
            return $result;
        }
        $source = @file_get_contents($file, false, null, 0, 16385);
        if ($source === false || strlen($source) > 16384) {
            return $result;
        }
        try {
            $config = self::parse($source, $base);
        } catch (\Throwable) {
            return $result;
        }
        $key = $scheduler['webcron']['key'] ?? null;
        $root = $config['joomla_root'] ?? '';
        if (!is_string($root) || !preg_match('~^(?:[A-Za-z]:)?/~D', $root) || str_contains($root, "\0")
            || str_replace('\\', '/', @realpath($root) ?: '') !== $directory->root
            || ($config['url'] ?? null) !== 'https://' . TestApproval::HOST . '/index.php'
            || !is_string($key) || !preg_match('/^[A-Za-z0-9]+$/D', $key)
            || !is_string($config['key'] ?? null) || !hash_equals($key, $config['key'])
        ) {
            $result['webcron_target'] = 'mismatch';

            return $result;
        }
        $requests = $config['requests'] ?? 4;
        $timeout = $config['timeout'] ?? 45;
        if (is_int($requests) && $requests >= 1 && $requests <= 5 && is_int($timeout)
            && $timeout >= 1 && $timeout * $requests <= 240
        ) {
            $result['webcron_target'] = 'matched';
        }

        return $result;
    }

    /** Accept a single literal return array. Never execute the wrapper, configuration or included PHP. */
    private static function parse(string $source, string $base): array
    {
        $tokens = [];
        foreach (token_get_all($source, TOKEN_PARSE) as $token) {
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $tokens[] = is_array($token) ? $token[1] : $token;
        }
        $take = static function () use (&$tokens): string {
            return array_shift($tokens) ?? '';
        };
        $literal = static function (string $token): string {
            if (!preg_match('/^([\'"])([^\'"\\\\$\x00-\x1f]*)\1$/D', $token, $match)) {
                throw new RuntimeException('unclear');
            }

            return $match[2];
        };
        if (trim($take()) !== '<?php' || $take() !== 'return') {
            throw new RuntimeException('unclear');
        }
        $start = $take();
        if ($start === 'array' && $take() === '(') {
            $end = ')';
        } elseif ($start === '[') {
            $end = ']';
        } else {
            throw new RuntimeException('unclear');
        }
        $values = [];
        while (($tokens[0] ?? '') !== $end) {
            $name = $literal($take());
            if (!in_array($name, ['url', 'key', 'joomla_root', 'requests', 'timeout'], true)
                || isset($values[$name]) || $take() !== '=>'
            ) {
                throw new RuntimeException('unclear');
            }
            $value = $take();
            if ($name === 'joomla_root' && $value === '__DIR__' && $take() === '.') {
                $values[$name] = $base . $literal($take());
            } elseif (in_array($name, ['requests', 'timeout'], true) && preg_match('/^[1-9][0-9]{0,2}$/D', $value)) {
                $values[$name] = (int) $value;
            } else {
                $values[$name] = $literal($value);
            }
            if (($tokens[0] ?? '') !== $end && $take() !== ',') {
                throw new RuntimeException('unclear');
            }
        }
        $take();
        if ($take() !== ';' || $tokens !== []) {
            throw new RuntimeException('unclear');
        }

        return $values;
    }
}
