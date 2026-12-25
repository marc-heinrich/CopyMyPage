<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use Closure;
use DateTimeImmutable;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use RuntimeException;

final class TestRun
{
    private const TABLE = '#__copymypage_mailing_test_runs';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function preflight(array $params, DateTimeImmutable $now): array
    {
        return $this->selection($params, $now)['report'];
    }

    private function selection(array $params, DateTimeImmutable $now): array
    {
        $result = (new Recipients($this->db))->testSelection(Campaign::eventIds($params), Campaign::bookingIds($params), $now);
        $report = ['mode' => 'test_preflight', 'window' => Campaign::testWindow($params, $now)] + $result['counts'];
        $report['cards'] = 0;
        $report['intro'] = 0;
        $report['full'] = 0;
        $report['text_only'] = 0;
        foreach ($result['buyers'] as $buyer) {
            foreach ($buyer['events'] as $event) {
                ++$report['cards'];
                ++$report[$event['photo']['source'] ?? 'text_only'];
            }
        }

        return ['report' => $report, 'buyer' => $report['planned'] === 1 ? reset($result['buyers']) : null];
    }

    /** The Joomla routine checks provenance and the locked task before entering this method.
     * The handoff can be replaced by an in-memory transport in the isolated fixture.
     */
    public function execute(array $params, int $taskId, ?string $address, TestMailer $mailer, Closure $clock, Closure $handoff): array
    {
        Campaign::serialize($params);
        if ($params['mode'] !== 'test_send' || $taskId < 1) {
            throw new RuntimeException('Invalid test run.');
        }
        $now = $clock();
        $window = Campaign::testWindow($params, $now);
        $report = ['mode' => 'test_send', 'window' => $window];
        if ($window === 'early') {
            return $report;
        }

        $run = $params['test_run_id'];
        $status = $this->status($run);
        if ($status !== null) {
            return $report + ['handoff' => $status, 'complete' => true];
        }
        if ($window === 'expired') {
            $status = $this->claim($run, $taskId, 'expired');

            return $report + ['handoff' => $status ?? 'expired', 'complete' => true];
        }
        if ($address === null || !TestApproval::validAddress($address)) {
            return $report + ['handoff' => 'approval_missing'];
        }
        $selection = $this->selection($params, $now);
        $report += $selection['report'];
        $buyer = $selection['buyer'];
        if (!$buyer) {
            return $report + ['handoff' => 'selection_rejected'];
        }
        $message = (new Templates($params))->render($buyer['firstName'], $buyer['events'], true);
        $mail = $mailer->prepare($address, $message);
        if (Campaign::testWindow($params, $clock()) !== 'open') {
            $status = $this->claim($run, $taskId, 'expired');

            return ['mode' => 'test_send', 'window' => 'expired', 'handoff' => $status ?? 'expired', 'complete' => true];
        }
        $status = $this->claim($run, $taskId, 'reserved');
        if ($status !== null) {
            return $report + ['handoff' => $status, 'complete' => true];
        }

        try {
            TestMailer::checkRecipient($mail, $address);
            if ($handoff($mail) !== true) {
                return $report + ['handoff' => 'reserved', 'complete' => true];
            }
            $query = $this->db->createQuery()->update(self::TABLE)
                ->set("status = 'accepted'")->set('accepted_at = UTC_TIMESTAMP()')
                ->where('run_id = :run')->bind(':run', $run)
                ->where('task_id = :task')->bind(':task', $taskId, ParameterType::INTEGER)
                ->where("status = 'reserved'");
            $this->db->setQuery($query)->execute();
            if ($this->db->getAffectedRows() === 1) {
                return $report + ['handoff' => 'accepted', 'complete' => true];
            }
        } catch (\Throwable) {
            // The durable reservation survives a transport error or a failed confirmation write.
        }

        return $report + ['handoff' => 'reserved', 'complete' => true];
    }

    private function status(string $run): ?string
    {
        $query = $this->db->createQuery()->select('status')->from(self::TABLE)
            ->where('run_id = :run')->bind(':run', $run);
        $status = $this->db->setQuery($query)->loadResult();

        return $status === null ? null : (string) $status;
    }

    /** Returns the existing state if another request won the unique-key race. */
    private function claim(string $run, int $taskId, string $status): ?string
    {
        $query = $this->db->createQuery()->insert(self::TABLE)
            ->columns(['run_id', 'task_id', 'status', 'created_at'])
            ->values(':run, :task, :status, UTC_TIMESTAMP()')
            ->bind(':run', $run)->bind(':task', $taskId, ParameterType::INTEGER)->bind(':status', $status);
        // The native driver reports commit success explicitly, unlike Joomla's void wrapper.
        $connection = $this->db->getConnection();
        if (!$connection instanceof \mysqli || !$connection->begin_transaction()) {
            throw new RuntimeException('Reservation transaction unavailable.');
        }
        try {
            $this->db->setQuery($query)->execute();
            if ($this->db->getAffectedRows() !== 1) {
                throw new RuntimeException('Reservation failed.');
            }
            if (!$connection->commit()) {
                throw new RuntimeException('Reservation was not committed.');
            }
        } catch (\Throwable $error) {
            $connection->rollback();
            $existing = $this->status($run);
            if ($existing === null) {
                throw $error;
            }

            return $existing;
        }

        return null;
    }
}
