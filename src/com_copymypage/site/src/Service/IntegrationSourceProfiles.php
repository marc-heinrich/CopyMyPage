<?php
declare(strict_types=1);

namespace Joomla\Component\CopyMyPage\Site\Service;

/** Versioned structural requirements and comparison of reviewed source tuples. */
final class IntegrationSourceProfiles
{
    public const GENERATION = 2;
    public const SITE_CATALOG = 'components/com_copymypage/src/Service/integration-profiles.json';
    public const SITE_INTEGRITY = 'components/com_copymypage/src/Service/integration-integrity.json';
    public const PRIVATE_INTEGRITY = 'runner-integrity.json';

    public const PRIVATE_FILES = [
        'scheduler-central.php', 'compatibility.php', 'IntegrationSourceProfiles.php',
        'cron-operations.php', 'hetzner-webcron.sh',
    ];

    public const SITE_FILES = [
        'components/com_copymypage/src/Service/IntegrationSourceProfiles.php',
        'components/com_copymypage/src/Service/PaymentIntegrationContract.php',
        'components/com_copymypage/src/Service/OrderCheckoutService.php',
        'components/com_copymypage/src/Service/PayPalPaymentService.php',
        'components/com_copymypage/src/Service/PaymentOutboxService.php',
        'components/com_copymypage/src/Service/PaymentMailScope.php',
        'components/com_copymypage/src/Service/PaymentReconciliationService.php',
        'components/com_copymypage/src/Service/NativeReservationService.php',
        'components/com_copymypage/src/Service/NativeCleanupTask.php',
        'components/com_copymypage/src/Service/NativeCleanupMVCFactoryProvider.php',
        'components/com_copymypage/src/Service/ReservationCleanupService.php',
        'administrator/components/com_copymypage/src/Service/PaymentSchema.php',
        'administrator/components/com_copymypage/sql/payments.mysql.utf8.sql',
        'plugins/system/copymypage/src/Extension/CopyMyPage.php',
        'plugins/task/copymypage/src/Extension/CopyMyPage.php',
        'plugins/dpcalendarpay/copymypagepaypal/services/provider.php',
        'plugins/dpcalendarpay/copymypagepaypal/script.php',
        'plugins/dpcalendarpay/copymypagepaypal/src/Extension/CopyMyPagePayPal.php',
    ];

    private const BOOKING_MAIL_SOURCES = [
        'administrator/components/com_dpcalendar/src/Model/BookingModel.php',
        'administrator/components/com_dpcalendar/src/Mail/MustacheMailTemplate.php',
        'administrator/components/com_dpcalendar/src/Mail/NotificationMailTrait.php',
        'administrator/components/com_dpcalendar/src/Booking/Stages/SendNewBookingMail.php',
        'administrator/components/com_dpcalendar/src/Booking/Stages/SendPaidBookingMail.php',
        'administrator/components/com_dpcalendar/src/Booking/Stages/SendNotificationMail.php',
    ];

    private const VERSIONED_CONTRACTS = [
        'checkout_preview' => ['10.12.4', '11.0.0', '11.1.0'],
        'native_booking_mail' => ['10.12.4', '11.0.0', '11.1.0'],
        'native_payment' => ['10.12.4', '11.0.0', '11.1.0'],
        'native_deletion' => ['10.12.4', '11.0.0', '11.1.0'],
        'native_deletion_task' => ['10.12.4', '11.0.0', '11.1.0'],
        'native_events' => ['11.0.0', '11.1.0'],
    ];

    private const REQUIRED = [
        'source-profiles.json' => [
            'scheduler' => [
                'plugins/system/schedulerunner/src/Extension/ScheduleRunner.php',
                'administrator/components/com_scheduler/src/Scheduler/Scheduler.php',
                'administrator/components/com_scheduler/src/Model/TaskModel.php',
                'administrator/components/com_scheduler/src/Task/Task.php',
                'administrator/components/com_scheduler/src/Event/ExecuteTaskEvent.php',
                'administrator/components/com_scheduler/src/Traits/TaskPluginTrait.php',
                'plugins/system/tasknotification/src/Extension/TaskNotification.php',
            ],
            'scheduler_mail_pair' => [
                'administrator/components/com_scheduler/src/Model/TaskModel.php',
                'administrator/components/com_scheduler/src/Task/Task.php',
                'libraries/src/Mail/MailTemplate.php',
                'libraries/src/Mail/Mail.php',
            ],
            'site_bridge' => [
                'plugins/system/copymypage/src/Extension/CopyMyPage.php',
            ],
            'seat_release' => [
                'plugins/task/copymypage/src/Extension/CopyMyPage.php',
                'components/com_copymypage/src/Service/ReservationCleanupService.php',
            ],
            'payment_recovery' => [
                'plugins/task/copymypage/src/Extension/CopyMyPage.php',
                'components/com_copymypage/src/Service/PaymentReconciliationService.php',
                'components/com_copymypage/src/Service/PayPalPaymentService.php',
                'components/com_copymypage/src/Service/PaymentOutboxService.php',
            ],
            'native_cleanup' => [
                'components/com_copymypage/src/Service/NativeCleanupTask.php',
                'components/com_copymypage/src/Service/NativeCleanupMVCFactoryProvider.php',
                'components/com_copymypage/src/Service/ReservationCleanupService.php',
            ],
            'integration_gate' => [
                'components/com_copymypage/src/Service/PaymentIntegrationContract.php',
                'components/com_copymypage/src/Service/IntegrationSourceProfiles.php',
            ],
            'task_checkfiles' => [
                'plugins/task/checkfiles/src/Extension/Checkfiles.php',
            ],
            'task_deleteactionlogs' => [
                'plugins/task/deleteactionlogs/src/Extension/DeleteActionLogs.php',
            ],
            'task_globalcheckin' => [
                'plugins/task/globalcheckin/src/Extension/Globalcheckin.php',
            ],
            'task_privacyconsent' => [
                'plugins/task/privacyconsent/src/Extension/PrivacyConsent.php',
            ],
            'task_requests' => [
                'plugins/task/requests/src/Extension/Requests.php',
            ],
            'task_rotatelogs' => [
                'plugins/task/rotatelogs/src/Extension/RotateLogs.php',
            ],
            'task_sessiongc' => [
                'plugins/task/sessiongc/src/Extension/SessionGC.php',
            ],
            'task_sitestatus' => [
                'plugins/task/sitestatus/src/Extension/SiteStatus.php',
            ],
            'task_updatenotification' => [
                'plugins/task/updatenotification/src/Extension/UpdateNotification.php',
            ],
        ],
        'components/com_copymypage/src/Service/integration-profiles.json' => [
            'booking_mail' => self::BOOKING_MAIL_SOURCES,
            'native_booking_mail' => [
                ...self::BOOKING_MAIL_SOURCES,
                'administrator/components/com_dpcalendar/src/Booking/Stages/SetupForMail.php',
            ],
            'checkout_preview' => [
                'administrator/components/com_dpcalendar/src/Booking/Stages/SetupForNew.php',
                'administrator/components/com_dpcalendar/src/Booking/Stages/CollectEventsAndTickets.php',
                'administrator/components/com_dpcalendar/src/Model/BookingModel.php',
                'administrator/components/com_dpcalendar/src/Plugin/PaymentPlugin.php',
                'components/com_dpcalendar/src/Controller/BookingController.php',
            ],
            'native_events' => [
                'administrator/components/com_dpcalendar/src/Event/DPCalendarEvent.php',
                'administrator/components/com_dpcalendar/src/Event/PaymentProvidersEvent.php',
                'administrator/components/com_dpcalendar/src/Event/PaymentNewEvent.php',
                'administrator/components/com_dpcalendar/src/Event/PaymentCallBackEvent.php',
                'administrator/components/com_dpcalendar/src/Event/AfterBookingFinishedEvent.php',
                'administrator/components/com_dpcalendar/src/Event/BeforeSendMailEvent.php',
                'administrator/components/com_dpcalendar/src/Event/AfterSendMailEvent.php',
            ],
            'joomla_mail' => [
                'libraries/src/Mail/MailTemplate.php',
                'libraries/src/Mail/Mail.php',
            ],
            'mail_transport' => [
                'libraries/vendor/phpmailer/phpmailer/src/PHPMailer.php',
            ],
            'outbox_transport' => [
                'libraries/src/Mail/Mail.php',
                'libraries/vendor/phpmailer/phpmailer/src/PHPMailer.php',
                'libraries/vendor/phpmailer/phpmailer/src/SMTP.php',
            ],
            'native_deletion' => [
                'administrator/components/com_dpcalendar/src/Model/BookingModel.php',
                'administrator/components/com_dpcalendar/src/Model/TicketModel.php',
                'administrator/components/com_dpcalendar/src/Model/TicketsModel.php',
                'administrator/components/com_dpcalendar/src/Table/BookingTable.php',
                'administrator/components/com_dpcalendar/src/Table/TicketTable.php',
                'administrator/components/com_dpcalendar/src/Booking/Stages/SetupForMail.php',
            ],
            'native_deletion_task' => [
                'plugins/task/dpcalendar/src/Extension/DPCalendar.php',
                'plugins/task/dpcalendar/services/provider.php',
            ],
            'owned_provider' => [
                'administrator/components/com_dpcalendar/src/Plugin/PaymentPlugin.php',
            ],
            'native_payment' => [
                'administrator/components/com_dpcalendar/src/Plugin/PaymentPlugin.php',
                'components/com_dpcalendar/src/Controller/BookingController.php',
                'plugins/dpcalendarpay/paypal/src/Extension/PayPal.php',
                'components/com_dpcalendar/src/View/Booking/HtmlView.php',
                'components/com_dpcalendar/tmpl/booking/pay.php',
                'plugins/dpcalendarpay/paypal/services/provider.php',
            ],
        ],
    ];

    public const ENTRIES = [
        'checkout_preview' => ['checkout_preview'],
        'free_checkout' => ['native_booking_mail', 'joomla_mail', 'mail_transport', 'outbox_transport'],
        'owned_checkout' => ['booking_mail', 'joomla_mail', 'mail_transport', 'owned_provider'],
        'owned_provider' => ['owned_provider'],
        'native_payment' => ['native_payment', 'native_booking_mail', 'joomla_mail', 'mail_transport'],
        'finalization' => ['booking_mail', 'joomla_mail', 'mail_transport', 'outbox_transport'],
        'outbox' => ['outbox_transport'],
        'provider_installer' => ['booking_mail', 'joomla_mail', 'mail_transport', 'owned_provider'],
        'native_deletion' => ['native_deletion'],
        'native_manual_release' => ['native_deletion', 'native_payment'],
        'native_deletion_task' => ['native_deletion', 'native_deletion_task'],
        'seat_release' => [],
        'central_webcron' => [],
        'payment_recovery' => ['booking_mail', 'joomla_mail', 'mail_transport', 'outbox_transport'],
        'owned_cleanup' => ['owned_provider', 'booking_mail'],
    ];

    /** Keep PHPDoc, inline output, literal bytes and token boundaries. */
    public static function fingerprint(string $source): string
    {
        $tokens = [];
        token_get_all($source, TOKEN_PARSE);
        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                if ($token[0] === T_LINE || $token[0] === T_HALT_COMPILER
                    || ($token[0] === T_OPEN_TAG && !str_starts_with(strtolower($token[1]), '<?php'))) {
                    return hash('sha256', "bytes\0" . $source);
                }
                if ($token[0] === T_WHITESPACE || $token[0] === T_COMMENT) {
                    continue;
                }
                $token = [token_name($token[0]), $token[0] === T_OPEN_TAG ? rtrim($token[1], " \t\r\n") : $token[1]];
            }
            $tokens[] = $token;
        }
        return hash('sha256', serialize($tokens));
    }

    /** @return array{issue: ?array, observations: array<string, string>, count: int} */
    public static function inspect(
        string $root,
        string $registry,
        string $contract,
        ?string $registryRoot = null,
        bool $scopeOnly = false,
        ?string $vendorVersion = null
    ): array
    {
        $observations = [];
        $fail = static function (string $invariant, string $file) use ($contract, &$observations): array {
            return ['issue' => ['contract' => $contract, 'invariant' => $invariant, 'file' => $file],
                'observations' => $observations, 'count' => count($observations)];
        };
        $data = self::read($registryRoot ?? $root, $registry);
        if ($data === null) {
            return $fail('profile_registry_unavailable', $registry);
        }
        try {
            $profiles = $scopeOnly
                ? self::scopeProfiles($registry, $data, $contract)
                : (self::catalog($registry, $data)[$contract] ?? throw new \UnexpectedValueException('contract_unknown'));
        } catch (\UnexpectedValueException $error) {
            return $fail($error->getMessage(), $registry);
        }
        if (isset(self::VERSIONED_CONTRACTS[$contract])) {
            if ($vendorVersion === null || !isset($profiles[$vendorVersion])) {
                return $fail('source_profile_version_unqualified', $registry);
            }
            $profiles = [$profiles[$vendorVersion]];
        }

        $observations[$registryRoot === null ? $registry : 'private/' . $registry] = hash('sha256', $data);
        foreach (self::REQUIRED[$registry][$contract] as $path) {
            $source = self::read($root, $path);
            if ($source === null) {
                return $fail('source_unavailable', $path);
            }
            $observations[$path] = hash('sha256', $source);
            try {
                $identity = self::fingerprint($source);
            } catch (\ParseError) {
                return $fail('source_invalid_php', $path);
            }

            // Preserve the intersection of whole tuples throughout the comparison.
            $profiles = array_filter($profiles, static fn(array $p): bool => hash_equals($p[$path], $identity));
            if (!$profiles) {
                return $fail('source_profile_unknown_or_mixed', $path);
            }
        }

        return ['issue' => null, 'observations' => $observations, 'count' => count(self::REQUIRED[$registry][$contract])];
    }

    /** Parse and validate every group before comparing any individual contract. */
    public static function catalog(string $registry, string $data): array
    {
        $required = self::REQUIRED[$registry] ?? throw new \UnexpectedValueException('profile_registry_unknown');
        $document = self::object(self::decode($data), ['schema', 'contracts']);
        if ($document['schema'] !== self::GENERATION) {
            throw new \UnexpectedValueException('profile_registry_generation');
        }
        $groups = self::object($document['contracts'], array_keys($required));
        foreach ($required as $contract => $paths) {
            $groups[$contract] = self::profileTuples($groups[$contract], $contract, $paths);
        }
        return $groups;
    }

    private static function scopeProfiles(string $registry, string $data, string $contract): array
    {
        $paths = self::REQUIRED[$registry][$contract] ?? throw new \UnexpectedValueException('contract_unknown');
        $document = self::object(self::decode($data), ['schema', 'contracts']);
        if ($document['schema'] !== self::GENERATION || !$document['contracts'] instanceof \stdClass) {
            throw new \UnexpectedValueException('profile_registry_generation');
        }
        return self::profileTuples($document['contracts']->$contract ?? null, $contract, $paths);
    }

    private static function profileTuples(mixed $profiles, string $contract, array $paths): array
    {
        if (isset(self::VERSIONED_CONTRACTS[$contract])) {
            $profiles = self::object($profiles, self::VERSIONED_CONTRACTS[$contract]);
            foreach ($profiles as &$profile) {
                $profile = self::hashes($profile, $paths);
            }
            return $profiles;
        }
        if (!is_array($profiles) || !$profiles) {
            throw new \UnexpectedValueException('profile_tuples_missing:' . $contract);
        }
        $seen = [];
        foreach ($profiles as &$profile) {
            $profile = self::hashes($profile, $paths);
            $identity = implode('', $profile);
            if (isset($seen[$identity])) {
                throw new \UnexpectedValueException('profile_tuple_duplicate:' . $contract);
            }
            $seen[$identity] = true;
        }
        return $profiles;
    }

    /** @return array{sha256: string, observations: array<string, string>, site_sha256: ?string} */
    public static function integrity(string $root, bool $private = false): array
    {
        $manifest = $private ? self::PRIVATE_INTEGRITY : self::SITE_INTEGRITY;
        $data = self::read($root, $manifest);
        if ($data === null) {
            throw new \UnexpectedValueException('deployment_manifest_unavailable:' . $manifest);
        }
        $keys = $private ? ['schema', 'files', 'site_sha256'] : ['schema', 'files'];
        $document = self::object(self::decode($data), $keys);
        if ($document['schema'] !== self::GENERATION) {
            throw new \UnexpectedValueException('deployment_generation:' . $manifest);
        }
        $siteHash = $private ? self::digest($document['site_sha256']) : null;
        $files = self::hashes($document['files'], $private ? self::PRIVATE_FILES : self::SITE_FILES);
        foreach ($files as $path => $digest) {
            $source = self::read($root, $path);
            if ($source === null) {
                throw new \UnexpectedValueException('deployment_file_unavailable:' . $path);
            }
            if (!hash_equals($digest, hash('sha256', $source))) {
                throw new \UnexpectedValueException('deployment_file_changed:' . $path);
            }
        }
        $hash = hash('sha256', $data);
        return ['sha256' => $hash, 'observations' => [$manifest => $hash] + $files, 'site_sha256' => $siteHash];
    }

    private static function hashes(mixed $value, array $paths): array
    {
        $entries = self::object($value, $paths);
        foreach ($entries as &$digest) {
            $digest = self::digest($digest);
        }
        return $entries;
    }

    private static function digest(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^[a-f0-9]{64}$/D', $value)) {
            throw new \UnexpectedValueException('sha256_invalid');
        }
        return $value;
    }

    private static function object(mixed $value, array $keys): array
    {
        if (!$value instanceof \stdClass) {
            throw new \UnexpectedValueException('json_object_expected');
        }
        $entries = get_object_vars($value);
        $missing = array_diff($keys, array_keys($entries));
        if ($missing) {
            throw new \UnexpectedValueException('required_entry_missing:' . reset($missing));
        }
        if (count($entries) !== count($keys)) {
            throw new \UnexpectedValueException('unknown_entry');
        }
        return array_replace(array_fill_keys($keys, null), $entries);
    }

    private static function decode(string $data): mixed
    {
        try {
            $value = json_decode($data, false, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \UnexpectedValueException('json_invalid');
        }

        // JSON has already been parsed. Scan its quoted tokens and object boundaries
        // because json_decode silently overwrites duplicate (including escaped) keys.
        if (preg_match_all('~("(?:[^"\\\\]++|\\\\.)*")(\s*:)?|[{}]~s', $data, $tokens, PREG_SET_ORDER) === false) {
            throw new \UnexpectedValueException('json_scan_failed');
        }
        $objects = [];
        foreach ($tokens as $token) {
            if ($token[0] === '{') {
                $objects[] = [];
            } elseif ($token[0] === '}') {
                array_pop($objects);
            } elseif (isset($token[2])) {
                $key = json_decode($token[1], false, 2, JSON_THROW_ON_ERROR);
                $current = array_key_last($objects);
                if (isset($objects[$current][$key])) {
                    throw new \UnexpectedValueException('json_duplicate_key');
                }
                $objects[$current][$key] = true;
            }
        }
        return $value;
    }


    public static function updateMarker(string $root, bool $includePlanned = true): ?string
    {
        $markers = ['administrator/components/com_joomlaupdate/update.php'];
        if ($includePlanned) {
            array_unshift($markers, '.cmp-update-in-progress');
        }
        foreach ($markers as $path) {
            clearstatcache(true, $root . '/' . $path);
            if (file_exists($root . '/' . $path) || is_link($root . '/' . $path)) {
                return $path;
            }
        }
        return null;
    }

    public static function coreSchema(string $root): ?string
    {
        $paths = glob($root . '/administrator/components/com_admin/sql/updates/mysql/*.sql') ?: [];
        $versions = array_map(static fn(string $path): string => basename($path, '.sql'), $paths);
        usort($versions, 'version_compare');
        return $versions ? end($versions) : null;
    }

    public static function manifestVersion(string $root, string $path): ?string
    {
        $source = self::read($root, $path);
        $xml = $source === null ? false : @simplexml_load_string($source, \SimpleXMLElement::class, LIBXML_NONET);
        $version = $xml !== false ? (string) $xml->version : '';
        return preg_match('/^\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.-]+)?$/D', $version) ? $version : null;
    }

    public static function read(string $root, string $relative): ?string
    {
        if (!preg_match('~^(?:[A-Za-z0-9_.-]+/)*[A-Za-z0-9_.-]+$~D', $relative)
            || preg_match('~(?:^|/)(?:[^/]*\.|(?:con|prn|aux|nul|com[0-9]|lpt[0-9])(?:\.[^/]*)?)(?:/|$)~iD', $relative)) {
            return null;
        }
        clearstatcache(true);
        $base = realpath($root);
        if ($base === false || is_link($root)) {
            return null;
        }
        $file = rtrim(str_replace('\\', '/', $base), '/');
        foreach (explode('/', $relative) as $part) {
            $file .= '/' . $part;
            $actual = realpath($file);
            // Reject aliases at every level, including junctions redirected within the root.
            if ($actual === false || is_link($file) || str_replace('\\', '/', $actual) !== $file) {
                return null;
            }
        }
        if (!is_file($file)) {
            return null;
        }
        $value = @file_get_contents($file, false, null, 0, 4_194_305);
        return is_string($value) && strlen($value) <= 4_194_304 ? $value : null;
    }
}
