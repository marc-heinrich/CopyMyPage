<?php
declare(strict_types=1);

namespace CopyMyPage\MailingCli;

use Closure;
use Joomla\Plugin\Task\CopyMyPage\Mailing\ApprovalDirectory;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestApproval;
use RuntimeException;

final class ApprovalFiles
{
    public function __construct(private readonly ApprovalDirectory $directory)
    {
    }

    /** Serialize writers independently of the scheduler and the central Webcron. */
    public function locked(Closure $operation): void
    {
        $path = $this->directory->path . '/.approval.lock';
        $handle = @fopen($path, 'xb');
        if (!$handle) {
            $this->directory->validate($path);
            $handle = @fopen($path, 'rb');
        }
        if (!$handle) {
            throw new RuntimeException('lock_unavailable');
        }
        try {
            $stat = $this->directory->validate($path);
            $opened = fstat($handle);
            if (!$opened || $opened['dev'] !== $stat['dev'] || $opened['ino'] !== $stat['ino']
                || !flock($handle, LOCK_EX | LOCK_NB)
            ) {
                throw new RuntimeException('lock_unavailable');
            }
            $operation();
        } finally {
            fclose($handle);
        }
    }

    /** Publish the fully written file with a no-replace hard link on the same filesystem. */
    public function create(int $id, array $params, string $address, string $secret): void
    {
        if ($secret === '' || !TestApproval::validAddress($address) || $this->directory->read() !== null) {
            throw new RuntimeException('approval_conflict');
        }
        $root = $this->directory->root;
        $approval = [
            'site' => TestApproval::HOST, 'root' => $root, 'task_id' => $id,
            'run_id' => $params['test_run_id'], 'recipient' => $address,
            'signature' => TestApproval::signature($root, $secret, $id, $params, $address),
        ];
        $raw = json_encode($approval, JSON_THROW_ON_ERROR);
        $file = $this->directory->path . '/' . ApprovalDirectory::FILE;
        $temp = $this->directory->path . '/.approval-' . bin2hex(random_bytes(16));
        $handle = @fopen($temp, 'xb');
        if (!$handle) {
            throw new RuntimeException('write_failed');
        }
        $published = false;
        try {
            if (!@chmod($temp, 0600) || strlen($raw) > ApprovalDirectory::LIMIT
                || fwrite($handle, $raw) !== strlen($raw) || !fflush($handle) || !fsync($handle)
            ) {
                throw new RuntimeException('write_failed');
            }
            $this->directory->validate($temp);
            fclose($handle);
            if (!@link($temp, $file)) {
                throw new RuntimeException('publish_failed_or_conflict');
            }
            $published = true;
            if (!@unlink($temp) || TestApproval::verify($this->directory->read(), $root, $secret, $id, $params) !== $address) {
                throw new RuntimeException('verification_failed');
            }
        } catch (\Throwable $error) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if ($published && !@unlink($file)) {
                throw new RuntimeException('manual_review_required');
            }
            if (@file_exists($temp) && !@unlink($temp)) {
                throw new RuntimeException('manual_review_required');
            }
            throw $error;
        }
    }

    public function identify(int $id, string $run): array
    {
        $approval = $this->directory->read();
        if (($approval['site'] ?? null) !== TestApproval::HOST || ($approval['root'] ?? null) !== $this->directory->root
            || ($approval['task_id'] ?? null) !== $id || ($approval['run_id'] ?? null) !== $run
            || !is_string($approval['recipient'] ?? null) || !TestApproval::validAddress($approval['recipient'])
            || !is_string($approval['signature'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $approval['signature'])
        ) {
            throw new RuntimeException('approval_mismatch');
        }

        return $approval;
    }

    public function revoke(array $expected): void
    {
        if ($this->directory->read() !== $expected) {
            throw new RuntimeException('approval_changed');
        }
        if (!@unlink($this->directory->path . '/' . ApprovalDirectory::FILE)) {
            throw new RuntimeException('revoke_failed');
        }
    }
}
