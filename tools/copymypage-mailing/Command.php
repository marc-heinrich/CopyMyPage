<?php
declare(strict_types=1);

namespace CopyMyPage\MailingCli;

use Closure;
use Joomla\Plugin\Task\CopyMyPage\Mailing\ApprovalDirectory;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestApproval;
use RuntimeException;

final class Command
{
    public function __construct(
        private readonly ApprovalDirectory $directory,
        private readonly Audit $audit,
        private readonly string $secret,
        private readonly Closure $prompt,
        private readonly Closure $output
    ) {
    }

    public static function arguments(array $args): array
    {
        $action = $args[0] ?? 'help';
        $length = match ($action) {
            'help', '--help', 'new-id' => 1,
            'check' => 2,
            'status', 'create' => 3,
            'revoke' => 4,
            default => -1,
        };
        if (($args !== [] && count($args) !== $length)
            || ($length >= 2 && !preg_match('~^/(?:[A-Za-z0-9._-]+/)+public_html/test-copymypage$~D', $args[1]))
            || ($length >= 3 && (!preg_match('/^[1-9][0-9]{0,9}$/D', $args[2]) || (int) $args[2] > 4294967295))
            || ($length === 4 && !preg_match('/^[a-f0-9]{32}$/D', $args[3]))
        ) {
            throw new RuntimeException('invalid_arguments');
        }

        return [$action, $args[1] ?? '', (int) ($args[2] ?? 0), $args[3] ?? ''];
    }

    public function run(string $action, int $id, string $run): int
    {
        if ($action === 'check') {
            $report = $this->audit->check();
            $this->show($report);

            return $report['check'] === 'ok' ? 0 : 1;
        }
        $files = new ApprovalFiles($this->directory);
        if ($action === 'revoke') {
            if (!$this->audit->configuredDirectory()) {
                throw new RuntimeException('plugin_directory_mismatch');
            }
            $expected = $files->identify($id, $run);
            ($this->output)('Eine bereits übergebene Mail lässt sich durch Widerruf nicht zurückholen.');
            if (($this->prompt)('Widerruf mit REVOKE bestätigen: ', false) !== 'REVOKE') {
                throw new RuntimeException('cancelled');
            }
            $files->locked(function () use ($files, $expected): void {
                if (!$this->audit->configuredDirectory()) {
                    throw new RuntimeException('plugin_directory_mismatch');
                }
                $files->revoke($expected);
            });
            ($this->output)('approval=revoked');

            return 0;
        }
        $params = [];
        $report = $this->audit->status($id, $params);
        $this->show($report);
        if ($action === 'status') {
            return $report['check'] === 'ok' && ($report['parameters'] ?? '') === 'valid' ? 0 : 1;
        }
        if ($action !== 'create' || $report['creation'] !== 'allowed') {
            return 1;
        }
        $address = ($this->prompt)('Private Betreiberadresse (verdeckt): ', true);
        if (!TestApproval::validAddress($address)) {
            throw new RuntimeException('invalid_address');
        }
        if (($this->prompt)('Freigabe für diese Aufgabe und Kennung mit CREATE bestätigen: ', false) !== 'CREATE') {
            throw new RuntimeException('cancelled');
        }
        $files->locked(function () use ($files, $id, $params, $address): void {
            $current = [];
            $report = $this->audit->status($id, $current);
            if ($report['creation'] !== 'allowed' || $current !== $params) {
                throw new RuntimeException('conditions_changed');
            }
            $files->create($id, $params, $address, $this->secret);
        });
        ($this->output)('approval=valid');
        ($this->output)('Aufgabe bleibt deaktiviert. Manuelle Joomla-Vorprüfung und gesonderte Freigabe erforderlich.');

        return 0;
    }

    private function show(array $report): void
    {
        foreach ($report as $key => $value) {
            ($this->output)($key . '=' . $value);
        }
        if (in_array($report['next_execution'] ?? null, ['early', 'expired'], true)) {
            ($this->output)('Warnung: Die nächste Fälligkeit liegt außerhalb des Berliner Testfensters.');
        }
    }
}
