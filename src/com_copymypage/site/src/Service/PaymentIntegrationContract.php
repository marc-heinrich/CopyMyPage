<?php
declare(strict_types=1);

namespace Joomla\Component\CopyMyPage\Site\Service;

use Joomla\CMS\Factory;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Admission checks at the actual booking, payment, mail and deletion boundaries. */
final class PaymentIntegrationContract
{
    private const GENERATION = 2;

    public static function assertQualified(?string $joomlaVersion = null): void
    {
        self::assertEntry('finalization');
    }

    public static function assertEntry(string $entry): ?string
    {
        $root = realpath(JPATH_ROOT);
        try {
            if ($root === false) {
                throw new \RuntimeException('site_root_unavailable');
            }
            $library = __DIR__ . '/IntegrationSourceProfiles.php';
            if (!class_exists(IntegrationSourceProfiles::class, false)) {
                if (!is_file($library)) {
                    throw new \RuntimeException('profile_library_missing');
                }
                require_once $library;
            }
            if ((IntegrationSourceProfiles::GENERATION ?? null) !== self::GENERATION) {
                throw new \RuntimeException('runtime_generation_mismatch');
            }
            $contracts = IntegrationSourceProfiles::ENTRIES[$entry] ?? throw new \RuntimeException('entry_unknown');
            $vendorVersion = self::assertInstallation($root, $entry);
            if ($entry === 'seat_release') {
                return null; // The service checks its own schema before touching carts.
            }
            if ($entry === 'native_manual_release' && $vendorVersion !== '10.12.4') {
                throw new \RuntimeException('manual_release_version_unqualified');
            }
            if (in_array($vendorVersion, ['11.0.0', '11.1.0'], true) && in_array($entry, ['checkout_preview', 'free_checkout', 'native_payment'], true)) {
                $contracts[] = 'native_events';
            }
            $scoped = in_array($entry, [
                'native_deletion_task', 'native_deletion', 'native_manual_release', 'native_payment',
                'checkout_preview', 'free_checkout', 'outbox',
            ], true);
            $observed = $scoped ? [] : IntegrationSourceProfiles::integrity($root)['observations'];
            $registry = IntegrationSourceProfiles::SITE_CATALOG;
            $catalog = IntegrationSourceProfiles::read($root, $registry);
            if ($catalog === null) {
                throw new \RuntimeException('profile_registry_unavailable:' . $registry);
            }
            $observed[$registry] = hash('sha256', $catalog);
            foreach ($contracts as $contract) {
                $result = IntegrationSourceProfiles::inspect(
                    $root, $registry, $contract, scopeOnly: $scoped, vendorVersion: $vendorVersion
                );
                if (($issue = $result['issue']) !== null) {
                    throw new \RuntimeException($contract . ':' . $issue['invariant'] . ':' . $issue['file']);
                }
                foreach ($result['observations'] as $path => $digest) {
                    if (isset($observed[$path]) && !hash_equals($observed[$path], $digest)) {
                        throw new \RuntimeException('files_changed_during_check:' . $path);
                    }
                    $observed[$path] = $digest;
                }
            }
            foreach ($observed as $path => $hash) {
                $source = IntegrationSourceProfiles::read($root, $path);
                if ($source === null || !hash_equals($hash, hash('sha256', $source))) {
                    throw new \RuntimeException('files_changed_during_check:' . $path);
                }
            }
            if (self::assertInstallation($root, $entry) !== $vendorVersion) {
                throw new \RuntimeException('dpcalendar_version_changed_during_check');
            }
            return $vendorVersion;
        } catch (\Throwable $error) {
            $reason = $error instanceof \UnexpectedValueException || get_class($error) === \RuntimeException::class
                ? $error->getMessage() : 'runtime_check_failed';
            // Database and parser errors can contain configuration, SQL or local data.
            if (!preg_match('~^[A-Za-z0-9_/.:-]+$~D', $reason)) {
                $reason = 'runtime_check_failed';
            }
            throw new \RuntimeException('CopyMyPage integration blocked [' . $entry . ']: ' . $reason);
        }
    }


    private static function assertInstallation(string $root, string $entry): ?string
    {
        // Only the qualified installer may set up its additive schema during a planned rollout.
        if (($marker = IntegrationSourceProfiles::updateMarker($root, $entry !== 'provider_installer')) !== null) {
            throw new \RuntimeException('update_in_progress:' . $marker);
        }
        $joomla = 'administrator/manifests/files/joomla.xml';
        $calendar = 'administrator/components/com_dpcalendar/dpcalendar.xml';
        $version = IntegrationSourceProfiles::manifestVersion($root, $joomla);
        if ($version === null || $version !== (\defined('JVERSION') ? JVERSION : (new Version())->getShortVersion())) {
            throw new \RuntimeException('joomla_runtime_manifest_mismatch:' . $joomla);
        }
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $records = $db->setQuery("SELECT e.element,e.manifest_cache,s.version_id FROM #__extensions AS e "
                . "LEFT JOIN #__schemas AS s USING(extension_id) WHERE "
                . "(e.element='joomla' AND e.type='file') OR (e.element='com_dpcalendar' AND e.type='component')")->loadAssocList();
        } catch (\Throwable) {
            throw new \RuntimeException('database_metadata_unavailable');
        }
        $registered = [];
        foreach ($records as $record) {
            $registered[$record['element']][] = [
                json_decode((string) $record['manifest_cache'], true)['version'] ?? null,
                $record['version_id'],
            ];
        }
        $schema = IntegrationSourceProfiles::coreSchema($root);
        if ($schema === null || ($registered['joomla'] ?? []) !== [[$version, $schema]]) {
            throw new \RuntimeException('core_schema_or_manifest_mismatch:' . $joomla);
        }
        if (!in_array($entry, ['outbox', 'central_webcron', 'seat_release'], true)) {
            $vendorVersion = IntegrationSourceProfiles::manifestVersion($root, $calendar);
            if ($vendorVersion === null || count($registered['com_dpcalendar'] ?? []) !== 1
                || $registered['com_dpcalendar'][0][0] !== $vendorVersion) {
                throw new \RuntimeException('dpcalendar_manifest_database_mismatch:' . $calendar);
            }
            return $vendorVersion;
        }
        return null;
    }
}
