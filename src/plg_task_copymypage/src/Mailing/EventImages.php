<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;
use Joomla\Component\CopyMyPage\Site\Helper\Helpers\ImageHelper;

final class EventImages
{
    private const MAX_BYTES = 5242880;
    private const MAX_PIXELS = 12000000;
    private array $cache = [];

    /** DPCalendar stores JSON and exposes the same fields as an object or an array. */
    public function resolve(mixed $images, string $title): ?array
    {
        if (is_string($images)) {
            $images = json_decode($images, true);
        }
        if (!is_array($images) && !$images instanceof \stdClass) {
            return null;
        }
        $images = (array) $images;
        foreach (['intro', 'full'] as $source) {
            $key = 'image_' . $source;
            $value = $images[$key] ?? null;
            if (!is_string($value) || trim($value) === '') {
                continue;
            }

            try {
                $path = $this->localPath(trim($value));
                if ($path === null) {
                    continue;
                }
                if (!array_key_exists($path, $this->cache)) {
                    $this->cache[$path] = $this->thumbnail($path);
                }
                $bytes = $this->cache[$path];
                if ($bytes === null) {
                    continue;
                }
                $alt = $images[$key . '_alt'] ?? '';
                $alt = is_string($alt) ? trim($alt) : '';

                return ['bytes' => $bytes, 'type' => 'jpeg', 'alt' => $alt !== '' ? $alt : $title, 'source' => $source];
            } catch (\Throwable) {
                // Invalid or unavailable media must not prevent use of the next local image.
                continue;
            }
        }

        return null;
    }

    private function localPath(string $value): ?string
    {
        if (strlen($value) > 2048 || preg_match('/[\x00-\x1f\x7f\\\\]/', $value)) {
            return null;
        }
        $path = explode('#', $value, 2)[0];
        if (preg_match('~^https?://~i', $path)) {
            $url = parse_url($path);
            $site = parse_url(Uri::root());
            if (!is_array($url) || !is_array($site) || isset($url['user']) || isset($url['pass'])
                || isset($url['query']) || strtolower($url['host'] ?? '') !== strtolower($site['host'] ?? '')
                || ($url['scheme'] ?? '') !== ($site['scheme'] ?? '') || ($url['port'] ?? null) !== ($site['port'] ?? null)
            ) {
                return null;
            }
            $path = $url['path'] ?? '';
            $prefix = rtrim($site['path'] ?? '', '/');
            if ($prefix !== '' && !str_starts_with($path, $prefix . '/')) {
                return null;
            }
            $path = substr($path, strlen($prefix));
        } elseif (str_starts_with($path, '//')) {
            return null;
        }

        $path = preg_replace('~^(?:joomlaImage://local-images/|local-images:/?)~', 'images/', $path);
        $path = rawurldecode(ltrim($path, '/'));
        if (!preg_match('~^(?:images|media/com_copymypage/images)/[^?#:\\\\\x00-\x1f\x7f]+\.(?:jpe?g|png|gif|webp)$~iD', $path)
            || preg_match('~(?:^|/)\.|//|%~', $path)
        ) {
            return null;
        }
        $root = realpath(JPATH_ROOT);
        $file = realpath(JPATH_ROOT . '/' . $path);
        if (!$root || !$file || !is_file($file) || !is_readable($file)
            || str_replace('\\', '/', $file) !== str_replace('\\', '/', $root) . '/' . $path
        ) {
            return null;
        }

        // Limit the helper's local dimension lookup to the already verified path.
        if (filesize($file) > self::MAX_BYTES) {
            return null;
        }
        $normalized = (new ImageHelper())->resolveMediaImage($path);
        return $normalized['src'] === $path ? $file : null;
    }

    private function thumbnail(string $path): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $bytes = @file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }
        $size = @getimagesizefromstring($bytes);
        $types = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG,
            'gif' => IMAGETYPE_GIF, 'webp' => IMAGETYPE_WEBP];
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!$size || ($types[$extension] ?? null) !== $size[2] || $size[0] < 3 || $size[1] < 2
            || $size[0] > 8192 || $size[1] > 8192 || $size[0] * $size[1] > self::MAX_PIXELS
        ) {
            return null;
        }
        $image = @imagecreatefromstring($bytes);
        if (!$image || imagesx($image) !== $size[0] || imagesy($image) !== $size[1]) {
            return null;
        }

        $width = min($size[0], (int) round($size[1] * 1.5));
        $height = min($size[1], (int) round($size[0] / 1.5));
        $small = imagecreatetruecolor(120, 80);
        imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
        if (!imagecopyresampled($small, $image, 0, 0, intdiv($size[0] - $width, 2), intdiv($size[1] - $height, 2),
            120, 80, $width, $height)) {
            return null;
        }

        ob_start();
        try {
            return imagejpeg($small, null, 85) ? ob_get_contents() : null;
        } finally {
            ob_end_clean();
        }
    }
}
