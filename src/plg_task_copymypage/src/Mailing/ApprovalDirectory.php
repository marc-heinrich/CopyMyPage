<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use RuntimeException;

/** The account is identified by the explicit plugin setting, never by climbing out of JPATH_ROOT. */
class ApprovalDirectory
{
    public const FILE = '.copymypage-event-mailing-test.json';
    public const LIMIT = 4096;
    private const PRIVATE_DIR = '/private/copymypage-mailing';
    private const SITE_DIR = '/public_html/test-copymypage';

    private function __construct(
        public readonly string $path,
        public readonly string $root,
        public readonly string $home,
        private readonly int $owner
    ) {
    }

    public static function forCli(string $joomla, string $tool): static
    {
        if (!str_ends_with($joomla, self::SITE_DIR)) {
            throw new RuntimeException('invalid_installation');
        }
        $home = substr($joomla, 0, -strlen(self::SITE_DIR));
        $directory = static::resolve($home . self::PRIVATE_DIR, $joomla);
        if ($directory->path !== $tool) {
            throw new RuntimeException('tool_directory_mismatch');
        }

        return $directory;
    }

    public static function resolve(string $path, string $joomla): static
    {
        if ($path === '') {
            throw new RuntimeException('not_configured');
        }
        if (!str_ends_with($path, self::PRIVATE_DIR) || str_contains($path, "\0")) {
            throw new RuntimeException('invalid_directory');
        }
        $home = substr($path, 0, -strlen(self::PRIVATE_DIR));
        $web = $home . '/public_html';
        $site = $home . self::SITE_DIR;
        clearstatcache(true);
        $webRoot = self::canonical($web);
        $root = self::canonical($site);
        if (self::canonical($home) !== $home || self::canonical($path) !== $path
            || @is_link($home . '/private') || @is_link($path) || @is_link($site)
            || $root !== $webRoot . '/test-copymypage' || self::canonical($joomla) !== $root
            || ($joomla !== $site && $joomla !== $root)
            || $path === $webRoot || str_starts_with($path, $webRoot . '/')
            || str_starts_with($webRoot, $path . '/')
        ) {
            throw new RuntimeException('invalid_directory');
        }
        $owner = @fileowner($root . '/configuration.php');
        if ($owner === false || (function_exists('posix_geteuid') && posix_geteuid() !== $owner)) {
            throw new RuntimeException('invalid_owner');
        }
        $directory = new static($path, $root, $home, $owner);
        $directory->validate($path, 0040700);
        if (!$directory->readable($path)) {
            throw new RuntimeException('inaccessible_or_open_basedir');
        }

        return $directory;
    }

    private static function canonical(string $path): string
    {
        $resolved = @realpath($path);
        if ($resolved === false) {
            throw new RuntimeException('inaccessible_or_open_basedir');
        }

        return str_replace('\\', '/', $resolved);
    }

    protected function readable(string $path): bool
    {
        return @is_readable($path) && @is_executable($path);
    }

    protected function attributes(string $path): array|false
    {
        return @lstat($path);
    }

    /** Reject links, extra hard links, foreign owners and any permission bits beyond the exact mode. */
    public function validate(string $path, int $mode = 0100600): array
    {
        clearstatcache(true, $path);
        $stat = $this->attributes($path);
        if (!$stat || @is_link($path) || ($stat['mode'] & 0177777) !== $mode || $stat['uid'] !== $this->owner
            || ($mode === 0100600 && $stat['nlink'] !== 1) || self::canonical($path) !== $path
        ) {
            throw new RuntimeException('invalid_permissions_or_type');
        }

        return $stat;
    }

    public function read(): ?array
    {
        $file = $this->path . '/' . self::FILE;
        clearstatcache(true, $file);
        if (!@file_exists($file) && !@is_link($file)) {
            $entries = @scandir($this->path);
            if ($entries === false || in_array(self::FILE, $entries, true)) {
                throw new RuntimeException('inaccessible_or_open_basedir');
            }

            return null;
        }
        $stat = $this->validate($file);
        if ($stat['size'] > self::LIMIT) {
            throw new RuntimeException('invalid_file');
        }
        $raw = @file_get_contents($file, false, null, 0, self::LIMIT + 1);
        if ($raw === false) {
            throw new RuntimeException('inaccessible_or_open_basedir');
        }
        $approval = json_decode($raw, true);
        if (strlen($raw) !== $stat['size'] || !is_array($approval) || count($approval) !== 6) {
            throw new RuntimeException('invalid_file');
        }

        return $approval;
    }
}
