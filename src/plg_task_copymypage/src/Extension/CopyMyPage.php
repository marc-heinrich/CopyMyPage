<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Task.CopyMyPage
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 3 or later
 * @since       0.0.19
 */

namespace Joomla\Plugin\Task\CopyMyPage\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Model;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\CopyMyPage\Site\Service\PaymentReconciliationService;
use Joomla\Component\CopyMyPage\Site\Service\ReservationCleanupService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentOutboxService;
use Joomla\Component\CopyMyPage\Site\Service\PayPalPaymentService;
use Joomla\Component\CopyMyPage\Site\Service\PayPalPaymentServiceProvider;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Component\Scheduler\Administrator\Table\TaskTable;
use Joomla\Component\Scheduler\Administrator\Task\Task;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\DI\Container;
use Joomla\Event\Priority;
use Joomla\Plugin\Task\CopyMyPage\Mailing\Campaign;
use Joomla\Plugin\Task\CopyMyPage\Mailing\Templates;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestApproval;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestMailer;
use Joomla\Plugin\Task\CopyMyPage\Mailing\TestRun;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\Event\SubscriberInterface;

/**
 * Scheduled reconciliation for abandoned CopyMyPage payment bookings.
 *
 * @since  0.0.19
 */
final class CopyMyPage extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    /**
     * @var array<string, array<string, string>>
     * @since  0.0.19
     */
    private const TASKS_MAP = [
        Campaign::TYPE => [
            'langConstPrefix' => 'PLG_TASK_COPYMYPAGE_MAILING',
            'method'          => 'eventMailing',
            'form'            => 'eventMailing',
        ],
        'copymypage.release_reservations' => [
            'langConstPrefix' => 'PLG_TASK_COPYMYPAGE_RESERVATIONS',
            'method'          => 'releaseReservations',
            'form'            => 'releaseReservations',
        ],
        'copymypage.reconcile_payments' => [
            'langConstPrefix' => 'PLG_TASK_COPYMYPAGE',
            'method'          => 'reconcilePayments',
            'form'            => 'reconcilePayments',
        ],
    ];

    /**
     * @var bool
     * @since  0.0.19
     */
    protected $autoloadLanguage = true;

    public function __construct(
        array $config,
        private readonly PaymentReconciliationService $paymentReconciliation,
        private readonly ?PayPalPaymentService $ownedPayments = null,
        private readonly ?PaymentOutboxService $outbox = null,
        private readonly ?ReservationCleanupService $reservations = null,
        private readonly ?Container $legacyServices = null
    ) {
        parent::__construct($config);
    }

    /**
     * @return array<string, string>
     *
     * @since   0.0.19
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList'    => 'advertiseRoutines',
            'onExecuteTask'        => 'standardRoutineHandler',
            'onContentPrepareForm' => ['prepareTaskForm', Priority::BELOW_NORMAL],
            'onContentBeforeSave'  => 'saveMailing',
        ];
    }

    /**
     * @since   0.0.19
     */
    private function releaseReservations(ExecuteTaskEvent $event): int
    {
        $params = $event->getArgument('params');
        try {
            if ($this->reservations === null) {
                throw new \RuntimeException('Reservation cleanup is unavailable.');
            }
            $report = $this->reservations->run(
                batchSize: (int) ($params->batch_size ?? 50),
                dryRun: (int) ($params->dry_run ?? 1) !== 0,
                maxSeconds: (int) ($params->max_seconds ?? 20)
            );
            $this->logTask('CopyMyPage reservations: ' . json_encode($report, JSON_THROW_ON_ERROR),
                $report['errors'] > 0 ? 'error' : ($report['held'] > 0 ? 'warning' : 'info'));
            return $report['errors'] > 0 ? Status::KNOCKOUT : Status::OK;
        } catch (\Throwable) {
            $this->logTask('CopyMyPage reservations: {"reason":"cleanup_unavailable"}', 'error');
            return Status::KNOCKOUT;
        }
    }

    public function prepareTaskForm(Model\PrepareFormEvent $event): bool
    {
        $form = $event->getForm();
        if ($form->getName() !== 'com_scheduler.task' || $this->getRoutineId($form, $event->getData()) !== Campaign::TYPE) {
            return $this->enhanceTaskItemForm($event);
        }

        if (!$this->enhanceTaskItemForm($event)) {
            return false;
        }
        $data = (array) $event->getData();
        if (empty($data['id'])) {
            $form->setFieldAttribute('state', 'default', '0');
            $form->setValue('state', null, 0);
        }
        foreach (Templates::defaults() as $key => $html) {
            $form->setFieldAttribute($key, 'default', $html, 'params');
        }
        foreach (Campaign::NOTIFICATIONS as $name => $value) {
            $form->setFieldAttribute($name, 'default', '0', 'params.notifications');
            $form->setFieldAttribute($name, 'disabled', 'true', 'params.notifications');
            $form->setValue($name, 'params.notifications', $value);
        }

        return true;
    }

    public function saveMailing(Model\BeforeSaveEvent $event): void
    {
        $item = $event->getItem();
        if (!$item instanceof TaskTable || $item->type !== Campaign::TYPE) {
            return;
        }

        try {
            $params = json_decode((string) $item->params, true, 512, JSON_THROW_ON_ERROR);
            $item->params = Campaign::serialize($params);
            if ($event->getIsNew()) {
                $item->state = Task::STATE_DISABLED;
            }
        } catch (\Throwable $error) {
            $reason = $error instanceof \InvalidArgumentException ? $error->getMessage() : 'TEMPLATE';
            $item->setError(Text::_('PLG_TASK_COPYMYPAGE_MAILING_' . $reason));
            $event->addResult(false);
        }
    }

    private function eventMailing(ExecuteTaskEvent $event): int
    {
        try {
            $task = $event->getArgument('subject');
            $params = (array) $event->getArgument('params');
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $app = $this->getApplication();
            unset($this->snapshot['output']);
            $path = $this->params?->get(TestApproval::PARAMETER, '');
            $path = is_string($path) ? $path : '';
            if (($params['mode'] ?? '') === 'test_send' && TestApproval::webcron($app)) {
                $id = $event->getTaskId();
                $lock = $task->get('locked');
                $query = $db->createQuery()->select('params')->from('#__scheduler_tasks')
                    ->where('id = :id')->bind(':id', $id, ParameterType::INTEGER)
                    ->where('type = ' . $db->quote(Campaign::TYPE))
                    ->where('locked = :lock')->bind(':lock', $lock)
                    ->where('state = 1 AND cli_exclusive = 0 AND next_execution <= UTC_TIMESTAMP()');
                $stored = $db->setQuery($query)->loadResult();
                if (!$lock || !is_string($stored) || $stored !== Campaign::serialize($params)
                    || json_decode($stored, true)['notifications'] !== Campaign::NOTIFICATIONS
                ) {
                    throw new \RuntimeException('Test task changed.');
                }
                $address = TestApproval::address($app, $id, $params, $path);
                if (!$app->get('mailonline') || $app->get('mailer') !== 'smtp') {
                    $address = null;
                }
                $report = (new TestRun($db))->execute(
                    $params, $id, $address, new TestMailer(Factory::getContainer()->get(MailerFactoryInterface::class)),
                    static fn(): \DateTimeImmutable => new \DateTimeImmutable('now'),
                    static fn(\Joomla\CMS\Mail\Mail $mail): bool => $mail->Send()
                );
            } else {
                $report = Campaign::run($params, new \DateTimeImmutable('now'), $db);
                if ($report['mode'] === 'test_preflight') {
                    $report['selection_only'] = true;
                    if ($app->isClient('administrator') && $app->getIdentity()?->authorise('core.manage', 'com_scheduler')) {
                        $report += TestApproval::diagnose($path, (string) $app->get('secret'), $event->getTaskId(), $params);
                    }
                    $this->snapshot['output'] = json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
                }
            }
            Campaign::finishTask($db, $task, $report);
            $blocked = in_array($report['handoff'] ?? '', ['reserved', 'approval_missing', 'selection_rejected'], true);
            $this->logTask(Campaign::ID . ' ' . json_encode($report, JSON_THROW_ON_ERROR), $blocked ? 'error' : 'info');

            return $blocked ? Status::KNOCKOUT : Status::OK;
        } catch (\Throwable) {
            $this->logTask(Campaign::ID . ' ' . Text::_('PLG_TASK_COPYMYPAGE_MAILING_FAILURE'), 'error');

            return Status::KNOCKOUT;
        }
    }

    private function reconcilePayments(ExecuteTaskEvent $event): int
    {
        $params         = $event->getArgument('params');
        $timeoutMinutes = (int) ($params->timeout_minutes ?? 60);
        $batchSize      = (int) ($params->batch_size ?? 50);
        $dryRun         = (bool) ($params->dry_run ?? false);

        try {
            \Joomla\Component\CopyMyPage\Site\Service\PaymentIntegrationContract::assertEntry('payment_recovery');
            $report = $this->paymentReconciliation->reconcilePending(
                $timeoutMinutes,
                $batchSize,
                $dryRun
            );
        } catch (\Throwable) {
            $this->logTask(Text::_('PLG_TASK_COPYMYPAGE_LOG_FAILURE'), 'error');

            return Status::KNOCKOUT;
        }

        $this->logTask(
            Text::sprintf(
                'PLG_TASK_COPYMYPAGE_LOG_SUMMARY',
                (int) $report['scanned'],
                (int) $report['released'],
                (int) $report['repaired'],
                (int) $report['manualReview'],
                (int) $report['skipped'],
                (int) $report['errors'],
                Text::_($report['dryRun'] ? 'JYES' : 'JNO')
            )
        );

        if ($report['manualReviewIds'] !== []) {
            $this->logTask(
                Text::sprintf(
                    'PLG_TASK_COPYMYPAGE_LOG_MANUAL_IDS',
                    implode(', ', array_map('intval', $report['manualReviewIds']))
                ),
                'warning'
            );
        }

        if ($report['errorIds'] !== []) {
            $this->logTask(
                Text::sprintf(
                    'PLG_TASK_COPYMYPAGE_LOG_ERROR_IDS',
                    implode(', ', array_map('intval', $report['errorIds']))
                ),
                'error'
            );
        }

        // Existing tasks have no opt-in and cannot start provider lookups or ledger mutations.
        if ((int) ($params->ledger_cleanup_enabled ?? 0) === 1) {
            try {
                $this->legacyServices?->registerServiceProvider(new PayPalPaymentServiceProvider());
                $ownedPayments = $this->ownedPayments ?? $this->legacyServices?->get(PayPalPaymentService::class);
                if ($ownedPayments === null) {
                    throw new \RuntimeException('Owned payment cleanup is unavailable.');
                }
                $ledger = $ownedPayments->cleanupPending($timeoutMinutes, $batchSize, $dryRun);
                $this->logTask('CopyMyPage ledger cleanup: ' . json_encode($ledger, JSON_THROW_ON_ERROR),
                    $ledger['errors'] > 0 ? 'error' : ($ledger['held'] > 0 ? 'warning' : 'info'));
                $report['errors'] += $ledger['errors'];
            } catch (\Throwable) {
                $this->logTask('CopyMyPage ledger cleanup: {"reason":"cleanup_failed"}', 'error');
                ++$report['errors'];
            }
        }

        // Independent opt-in: finalized attempts are deliberately absent from ledger cleanup.
        if ((int) ($params->outbox_recovery_enabled ?? 0) === 1) {
            try {
                $this->legacyServices?->registerServiceProvider(new PayPalPaymentServiceProvider());
                $outbox = $this->outbox ?? $this->legacyServices?->get(PaymentOutboxService::class);
                if ($outbox === null) {
                    throw new \RuntimeException('Outbox recovery is unavailable.');
                }
                $outbox = $outbox->recoverPending((int) ($params->outbox_batch_size ?? 5), $dryRun);
                $failed = $outbox['errors'] + $outbox['retryable'];
                $this->logTask(
                    'CopyMyPage outbox recovery: ' . json_encode($outbox, JSON_THROW_ON_ERROR),
                    $failed > 0 ? 'error' : ($outbox['critical'] > 0 || $outbox['held'] > 0 ? 'warning' : 'info')
                );
                $report['errors'] += $failed;
            } catch (\Throwable) {
                $this->logTask('CopyMyPage outbox recovery: {"reason":"recovery_failed"}', 'error');
                ++$report['errors'];
            }
        }

        return (int) $report['errors'] > 0 ? Status::KNOCKOUT : Status::OK;
    }
}
