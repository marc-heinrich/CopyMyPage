<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.CopyMyPage
 * @copyright   (C) 2026 Open Source Matters, Inc.
 * @license     GNU General Public License version 3 or later
 * @since       0.0.3
 */

namespace Joomla\Plugin\System\CopyMyPage\Extension;

\defined('_JEXEC') or die;

use DigitalPeak\Component\DPCalendar\Site\Helper\RouteHelper as DPCalendarRouteHelper;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Event\Application\AfterRouteEvent;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Event\Model;
use Joomla\CMS\Event\User\AfterLogoutEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\Component\CopyMyPage\Site\Helper\Helpers\ImageHelper;
use Joomla\Component\CopyMyPage\Site\Helper\Helpers\PreloaderHelper;
use Joomla\Component\CopyMyPage\Site\Helper\Helpers\ProfileHelper;
use Joomla\Component\CopyMyPage\Site\Helper\Helpers\SecurityHelper;
use Joomla\Component\CopyMyPage\Site\Helper\Helpers\SigplusHelper;
use Joomla\Component\CopyMyPage\Site\Helper\Helpers\TemplateTokenHelper;
use Joomla\Component\CopyMyPage\Site\Helper\Helpers\UserHelper;
use Joomla\Component\CopyMyPage\Site\Repository\ProfileAddressRepository;
use Joomla\Component\CopyMyPage\Site\Service\AccountMenuProvider;
use Joomla\Component\CopyMyPage\Site\Service\AccountTicketsService;
use Joomla\Component\CopyMyPage\Site\Service\AddressCatalogService;
use Joomla\Component\CopyMyPage\Site\Service\AvatarService;
use Joomla\Component\CopyMyPage\Site\Service\BookingCallbackContextService;
use Joomla\Component\CopyMyPage\Site\Service\BookingCompletionService;
use Joomla\Component\CopyMyPage\Site\Service\BookingIntegrityService;
use Joomla\Component\CopyMyPage\Site\Service\NativeReservationService;
use Joomla\Component\CopyMyPage\Site\Service\ContactClaimService;
use Joomla\Component\CopyMyPage\Site\Service\CountryCodeResolver;
use Joomla\Component\CopyMyPage\Site\Service\CustomerDataService;
use Joomla\Component\CopyMyPage\Site\Service\EventSeatInventoryService;
use Joomla\Component\CopyMyPage\Site\Service\OrderCheckoutService;
use Joomla\Component\CopyMyPage\Site\Service\OrderReviewService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentHandoffService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentReconciliationService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentReconciliationServiceProvider;
use Joomla\Component\CopyMyPage\Site\Service\PayPalPaymentServiceProvider;
use Joomla\Component\CopyMyPage\Site\Service\PayPalPaymentService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentAttemptRepository;
use Joomla\Component\CopyMyPage\Site\Service\PaymentOutboxService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentProviderConfig;
use Joomla\Component\CopyMyPage\Site\Service\ProfileAddressService;
use Joomla\Component\CopyMyPage\Site\Service\SeatLayoutService;
use Joomla\Component\CopyMyPage\Site\Service\SeatSelectionService;
use Joomla\Component\CopyMyPage\Site\Service\TicketCartContextService;
use Joomla\Component\CopyMyPage\Site\Service\TicketCatalogService;
use Joomla\Component\CopyMyPage\Site\Service\TicketCheckinService;
use Joomla\Component\CopyMyPage\Site\Service\TicketReservationService;
use Joomla\Component\CopyMyPage\Site\Service\TicketSeatProjectionService;
use Joomla\Component\CopyMyPage\Site\Service\UserFormProjectionService;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\DI\Container;
use Joomla\Event\Priority;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;

/**
 * System plugin for CopyMyPage.
 *
 * Registers shared CopyMyPage helper services in the root DI container
 * so they can be resolved across extensions (components, modules, templates).
 *
 * @since  0.0.3
 */
final class CopyMyPage extends CMSPlugin implements SubscriberInterface
{
    /**
     * Original request values while the core privacy plugin sees com_users.
     *
     * @var    array<string, mixed>
     * @since  0.0.17
     */
    private array $profileRequestContext = [];

    /**
     * Ensure compatibility listeners are registered only once per request.
     *
     * @var    bool
     * @since  0.0.17
     */
    private bool $profileRouteListenersRegistered = false;

    /**
     * Automatically load the plugin language files (ini + sys.ini).
     *
     * @var bool
     *
     * @since 0.0.4
     */
    protected $autoloadLanguage = true;

    /**
     * Returns an array of events this subscriber will listen to.
     *
     * @return  array<string, string|array{0: string, 1: int}>
     *
     * @since   0.0.3
     */
    public static function getSubscribedEvents(): array
    {
        return [
            \Joomla\Application\ApplicationEvents::BEFORE_EXECUTE => 'registerReservationCommand',
            'onAfterInitialise'    => 'onAfterInitialise',
            'onAfterExtensionBoot' => 'attachNativeCleanup',
            'onAjaxRunSchedulerWebcron' => ['requireExclusiveWebcron', Priority::MAX],
            'onAfterRoute'         => ['guardDPCalendarRoutes', Priority::MAX],
            'onContentAfterDelete' => 'onContentAfterDelete',
            'onContentAfterSave'   => 'onContentAfterSave',
            'onContentBeforeDelete' => ['guardNativeReservationDeletion', Priority::MAX],
            'onContentBeforeSave' => ['guardNativeReservationSave', Priority::MAX],
            'onContentChangeState' => 'onContentChangeState',
            'onContentPrepare'     => ['onContentPrepare', Priority::MIN],
            'onContentPrepareForm' => ['onContentPrepareForm', Priority::BELOW_NORMAL],
            'onDPCalendarBeforeSendMail' => 'attachPaidBookingCalendar',
            'onUserAfterLogout'    => 'onUserAfterLogout',
            'onDPPaymentNew' => ['guardNativeProviderStart', Priority::MAX],
            'onDPPaymentCallBack' => ['guardNativeProviderCallback', Priority::MAX],
        ];
    }

    public function registerReservationCommand(\Joomla\Application\Event\ApplicationEvent $event): void
    {
        $app = $event->getApplication();
        if ($app instanceof \Joomla\CMS\Application\ConsoleApplication) {
            Factory::getContainer()->registerServiceProvider(new PaymentReconciliationServiceProvider());
            $app->addCommand(new \Joomla\Component\CopyMyPage\Site\Console\ReleaseNativeReservationCommand());
        }
    }


    /** Request-local evidence of the system guard, consumed by the mailing task only. */
    private static ?object $mailingWebcron = null;

    public static function consumeMailingWebcron(object $app): bool
    {
        $matched = self::$mailingWebcron === $app;
        self::$mailingWebcron = null;

        return $matched;
    }

    public function requireExclusiveWebcron(EventInterface $event): void
    {
        if (!$this->getApplication()->isClient('site')) {
            return;
        }
        $params = \Joomla\CMS\Component\ComponentHelper::getParams('com_scheduler');
        if (!$params->get('webcron.enabled') || $params->get('lazy_scheduler.enabled', true)) {
            throw new \RuntimeException('Joomla Webcron requires Webcron enabled and Lazy Scheduler disabled.', 503);
        }
        if (is_file(JPATH_ADMINISTRATOR . '/components/com_joomlaupdate/update.php')) {
            throw new \RuntimeException('Joomla core update is in progress.', 503);
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $supported = [
            'checkfiles.imagesize', 'delete.actionlogs', 'plg_task_globalcheckin_task_get',
            'privacy.consent', 'plg_task_requests_task_get', 'rotation.logs', 'session.gc',
            'plg_task_toggle_offline', 'plg_task_toggle_offline_set_online', 'plg_task_toggle_offline_set_offline',
            'update.notification', 'plg_task_dpcalendar_booking_deletions', 'copymypage.release_reservations',
            'copymypage.event_mailing',
        ];
        $query = $db->createQuery()->select('id')->from($db->quoteName('#__scheduler_tasks'))
            ->where('state = 1')->where('cli_exclusive = 0')
            ->whereNotIn('type', $supported, \Joomla\Database\ParameterType::STRING)->setLimit(1);
        if ($db->setQuery($query)->loadResult() !== null) {
            throw new \RuntimeException('An active task is outside the Joomla Webcron scope.', 503);
        }
        if ($event->getName() === 'onAjaxRunSchedulerWebcron') {
            self::$mailingWebcron = $this->getApplication();
        }
    }

    public function attachNativeCleanup(EventInterface $event): void
    {
        if ($event->getArgument('extensionName') === 'dpcalendar:task'
            && $event->getArgument('type') === \Joomla\CMS\Extension\PluginInterface::class) {
            Factory::getContainer()->registerServiceProvider(new PaymentReconciliationServiceProvider());
            $event->getArgument('container')->set(\Joomla\CMS\Extension\PluginInterface::class,
                static function (Container $container): \Joomla\Component\CopyMyPage\Site\Service\NativeCleanupTask {
                    $plugin = new \Joomla\Component\CopyMyPage\Site\Service\NativeCleanupTask(
                        $container->get(\Joomla\Event\DispatcherInterface::class),
                        (array) PluginHelper::getPlugin('task', 'dpcalendar'));
                    $plugin->setApplication(Factory::getApplication());
                    $plugin->setDatabase($container->get(DatabaseInterface::class));
                    $plugin->setUserFactory($container->get(\Joomla\CMS\User\UserFactoryInterface::class));
                    if ($plugin instanceof \Joomla\Event\DispatcherAwareInterface) {
                        $plugin->setDispatcher($container->get(\Joomla\Event\DispatcherInterface::class));
                    }
                    return $plugin;
                });
            return;
        }
        if ($event->getArgument('extensionName') !== 'dpcalendar'
            || $event->getArgument('type') !== \Joomla\CMS\Extension\ComponentInterface::class
            || Factory::getApplication()->isClient('api')) {
            return;
        }
        Factory::getContainer()->registerServiceProvider(new PaymentReconciliationServiceProvider());
        $event->getArgument('container')->registerServiceProvider(
            new \Joomla\Component\CopyMyPage\Site\Service\NativeCleanupMVCFactoryProvider('\\DigitalPeak\\Component\\DPCalendar'));
    }

    /**
     * Handler for the onAfterInitialise event.
     *
     * Note:
     * We intentionally use Factory::getContainer() here because CMSApplication::getContainer()
     * is not publicly accessible from extensions in Joomla 6.
     *
     * @return  void
     *
     * @since   0.0.4
     */
    public function onAfterInitialise(): void
    {
        $container = Factory::getContainer();

        $this->registerHelperServices($container);
        $this->configurePasswordResetRoute();
        $this->registerProfileRouteCompatibility();
    }

    /**
     * Guard CopyMyPage-owned DPCalendar routes before their controllers run.
     *
     * @param   AfterRouteEvent  $event  The after-route event.
     *
     * @return  void
     *
     * @since   0.0.19
     */
    public function guardDPCalendarRoutes(AfterRouteEvent $event): void
    {
        $this->guardDPCalendarTicketPdf();
        $this->guardDPCalendarTicketCheckin($event);
        $this->guardDPCalendarBookingForm($event);
        $this->guardDPCalendarCustomerDetails($event);
        $this->guardDPCalendarCustomerBookingMutation($event);
        $this->guardNativeBookingMutation();
        $this->guardDPCalendarPaymentCallback($event);
    }

    /**
     * Bind native ticket PDF authorization to the ticket's actual booking.
     * Managed customer downloads require ownership; native administrative access
     * remains subject to DPCalendar's final model checks.
     */
    private function guardDPCalendarTicketPdf(): void
    {
        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }

        $input = $app->getInput();

        if (strtolower($input->getCmd('option', '')) !== 'com_dpcalendar') {
            return;
        }

        // Resolve exactly the controller/task pair used by Joomla's dispatcher.
        $command = $input->getCmd('task', 'display');

        if (str_contains($command, '.')) {
            [$controller, $task] = explode('.', $command);
        } else {
            $controller = $input->get('controller', 'display');
            $task = $command;
        }

        $controller = strtolower(preg_replace('/[^A-Z0-9_]/i', '', $controller));

        if ($controller !== 'ticket' || strtolower($task) !== 'pdfdownload') {
            return;
        }

        $app->allowCache(false);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private, max-age=0', true);
        $app->setHeader('Pragma', 'no-cache', true);

        $allowed = false;

        try {
            $uid = $input->get('uid', null, 'raw');

            if (!\is_string($uid) || !preg_match('/^[A-Za-z0-9_.-]{1,255}$/D', $uid)) {
                throw new \UnexpectedValueException('Invalid ticket UID.');
            }

            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select([
                    $db->quoteName('b.id', 'booking_id'),
                    $db->quoteName('b.user_id', 'user_id'),
                    $db->quoteName('b.token', 'booking_token'),
                    $db->quoteName('t.id', 'ticket_id'),
                    'EXISTS (SELECT 1 FROM ' . $db->quoteName('#__copymypage_ticket_carts', 'c')
                        . ' WHERE ' . $db->quoteName('c.booking_id') . ' = ' . $db->quoteName('b.id') . ') AS managed',
                ])
                ->from($db->quoteName('#__dpcalendar_tickets', 't'))
                ->innerJoin(
                    $db->quoteName('#__dpcalendar_bookings', 'b')
                        . ' ON ' . $db->quoteName('b.id') . ' = ' . $db->quoteName('t.booking_id')
                )
                ->where($db->quoteName('t.uid') . ' = :uid')
                ->bind(':uid', $uid);
            $booking = $db->setQuery($query, 0, 1)->loadObject();

            if (!$booking || (int) $booking->booking_id < 1) {
                throw new \UnexpectedValueException('Ticket booking not found.');
            }

            $user = $app->getIdentity();
            $userId = max(0, (int) ($user->id ?? 0));
            $authenticated = $userId > 0 && !$user->guest;
            $owner = $authenticated && (int) $booking->user_id === $userId;
            $administrative = $authenticated && $user->authorise('dpcalendar.admin.book', 'com_dpcalendar');

            if ($authenticated && !$administrative) {
                // DPCalendar also grants a booking's event authors native access.
                $authorQuery = $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName('#__dpcalendar_tickets', 't'))
                    ->innerJoin(
                        $db->quoteName('#__dpcalendar_events', 'e')
                            . ' ON ' . $db->quoteName('e.id') . ' = ' . $db->quoteName('t.event_id')
                    )
                    ->where($db->quoteName('t.booking_id') . ' = :bookingId')
                    ->where($db->quoteName('e.created_by') . ' = :userId')
                    ->bind(':bookingId', $booking->booking_id, ParameterType::INTEGER)
                    ->bind(':userId', $userId, ParameterType::INTEGER);
                $administrative = (int) $db->setQuery($authorQuery)->loadResult() > 0;
            }

            if ((int) $booking->managed === 1) {
                $allowed = $administrative;

                if ($owner && !$administrative) {
                    $integrity = Factory::getContainer()->get(BookingIntegrityService::class)
                        ->inspect((int) $booking->booking_id);
                    $managedTicket = null;

                    foreach ($integrity['tickets'] as $ticket) {
                        if ((int) $ticket->id === (int) $booking->ticket_id && (string) $ticket->uid === $uid) {
                            $managedTicket = $ticket;
                            break;
                        }
                    }

                    $allowed = $integrity['valid']
                        && (int) ($integrity['booking']->state ?? -1) === 1
                        && (int) ($integrity['booking']->user_id ?? -1) === $userId
                        && $managedTicket !== null
                        && \in_array((int) $managedTicket->state, [1, 9], true)
                        && (int) $managedTicket->user_id === $userId;
                    if ($allowed && PaymentProviderConfig::isOwned((string) $integrity['booking']->payment_provider)) {
                        $allowed = Factory::getContainer()->get(PaymentAttemptRepository::class)
                            ->isFinalized((int) $booking->booking_id);
                    }
                }

                // Native token fallback must never substitute another booking.
                $token = $input->get('token', null, 'raw');
                if ($token !== null && $token !== '') {
                    $allowed = $allowed && \is_string($token)
                        && (string) $booking->booking_token !== ''
                        && hash_equals((string) $booking->booking_token, $token);
                }
            } else {
                // Preserve unmanaged native guest/session/token access, but never
                // let a token for another booking replace this ticket's booking.
                $token = $input->get('token', null, 'raw');
                $allowed = $token === null || $token === ''
                    || (\is_string($token) && (string) $booking->booking_token !== ''
                        && hash_equals((string) $booking->booking_token, $token));
            }
        } catch (\Throwable $exception) {
            // No UID, token or recipient data in logs; lookup failures deny access.
            if (!$exception instanceof \UnexpectedValueException) {
                Log::add('CopyMyPage ticket PDF guard failed (' . $exception::class . ').', Log::ERROR, 'com_copymypage');
            }
        }

        if (!$allowed) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        // The native PDF stream closes the application before its normal response.
        $app->sendHeaders();
    }

    /**
     * Replace native frontend GET mutation with the protected read-only context.
     * Runs after SEF/language routing and before any component controller.
     * Unknown, malformed and unmanaged UIDs also go through the fail-closed service.
     */
    private function guardDPCalendarTicketCheckin(AfterRouteEvent $event): void
    {
        $app = $this->getApplication();
        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }

        $input = $app->getInput();
        if (strtolower($input->getCmd('option', '')) !== 'com_dpcalendar') {
            return;
        }

        // Match ComponentDispatcher::dispatch, MVCFactory::createController and
        // BaseController::execute, including the first two parts of dotted tasks.
        $command = $input->getCmd('task', 'display');
        if (str_contains($command, '.')) {
            [$controller, $task] = explode('.', $command);
        } else {
            $controller = $input->get('controller', 'display');
            $task = $command;
        }
        $controller = strtolower(preg_replace('/[^A-Z0-9_]/i', '', $controller));
        if ($controller !== 'ticket' || strtolower($task) !== 'checkin') {
            return;
        }

        $uid = TicketCheckinService::normaliseUid($input->get('uid', null, 'raw'));
        $url = Route::_('index.php?option=com_copymypage&task=ticketcheckin.context'
            . ($uid !== null ? '&uid=' . rawurlencode($uid) : ''), false);
        $app->redirect($url, 303);
        $app->close();
    }

    /**
     * Keep CopyMyPage ticket events inside the seat-aware booking workflow.
     *
     * Native add, edit and save entry points are blocked here. Customer-side
     * cancellation and deletion are handled by a separate booking guard.
     *
     * @param   AfterRouteEvent  $event  The after-route event.
     *
     * @return  void
     *
     * @since   0.0.19
     */
    private function guardDPCalendarBookingForm(AfterRouteEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }

        $input = $app->getInput();
        $task  = $input->getCmd('task', '');
        $view  = $input->getCmd('view', '');

        $guardedTasks = [
            'bookingform.add',
            'bookingform.apply',
            'bookingform.edit',
            'bookingform.editAssociations',
            'bookingform.save',
            'bookingform.save2copy',
            'bookingform.save2menu',
            'bookingform.save2new',
        ];

        if (
            $input->getCmd('option', '') !== 'com_dpcalendar'
            || ($view !== 'bookingform' && !\in_array($task, $guardedTasks, true))
            || ($view === 'bookingform' && $task !== '' && !\in_array($task, $guardedTasks, true))
        ) {
            return;
        }

        $eventIds = [];

        try {
            $eventIds = $this->getDPCalendarBookingFormEventIds();

            if ($eventIds === []) {
                return;
            }

            if (!$this->containsCopyMyPageTicketEvent($eventIds)) {
                return;
            }
        } catch (\Throwable $exception) {
            Log::add(
                'CopyMyPage native DPCalendar booking guard failed (' . $exception::class . ').',
                Log::ERROR,
                'com_copymypage'
            );
        }

        $app->getLanguage()->load(
            'com_copymypage',
            JPATH_SITE . '/components/com_copymypage',
            null,
            true
        );
        $app->enqueueMessage(Text::_('COM_COPYMYPAGE_TICKET_SELECTION_INTRO'), 'notice');
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $app->setHeader('Pragma', 'no-cache', true);
        $url = 'index.php?option=com_copymypage&view=ticketselection';

        if ($eventIds !== []) {
            $url .= '&event_id=' . $eventIds[0];
        }

        $app->redirect(Route::_($url, false));
    }

    /**
     * Resolve event IDs carried by DPCalendar's new and existing booking forms.
     *
     * @return list<int>
     *
     * @since  0.0.19
     */
    private function getDPCalendarBookingFormEventIds(): array
    {
        $input    = $this->getApplication()->getInput();
        $eventIds = [$input->getInt('e_id', 0)];
        $jform    = $input->post->get('jform', [], 'array');
        $formIds  = \is_array($jform['event_id'] ?? null)
            ? array_keys($jform['event_id'])
            : [$jform['event_id'] ?? 0];
        $eventIds     = array_merge($eventIds, $formIds);
        $bookingId    = max(0, $input->getInt('b_id', 0));
        $bookingToken = substr(trim($input->getString('token', '')), 0, 255);

        if ($bookingId > 0 || $bookingToken !== '') {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select('DISTINCT ' . $db->quoteName('t.event_id'))
                ->from($db->quoteName('#__dpcalendar_tickets', 't'))
                ->join(
                    'INNER',
                    $db->quoteName('#__dpcalendar_bookings', 'b')
                        . ' ON ' . $db->quoteName('b.id') . ' = ' . $db->quoteName('t.booking_id')
                );
            $bookingConditions = [];

            if ($bookingId > 0) {
                $bookingConditions[] = $db->quoteName('t.booking_id') . ' = :bookingId';
                $query->bind(':bookingId', $bookingId, ParameterType::INTEGER);
            }

            if ($bookingToken !== '') {
                $bookingConditions[] = $db->quoteName('b.token') . ' = :bookingToken';
                $query->bind(':bookingToken', $bookingToken);
            }

            $query->where('(' . implode(' OR ', $bookingConditions) . ')');
            $eventIds = array_merge($eventIds, (array) $db->setQuery($query)->loadColumn());
        }

        $eventIds = array_values(array_unique(array_filter(
            array_map('intval', $eventIds),
            static fn(int $eventId): bool => $eventId > 0
        )));
        sort($eventIds, SORT_NUMERIC);

        return array_slice($eventIds, 0, 50);
    }

    /**
     * Check assignments first, then include public catalogue events which still
     * need an assignment and therefore have no CopyMyPage seating row yet.
     *
     * @param   list<int>  $eventIds  Normalized DPCalendar event IDs.
     *
     * @return  bool
     *
     * @since   0.0.19
     */
    private function containsCopyMyPageTicketEvent(array $eventIds): bool
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__copymypage_event_seating'))
            ->where($db->quoteName('event_id') . ' IN (' . implode(',', $eventIds) . ')');

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            return true;
        }

        $requested = array_fill_keys($eventIds, true);

        foreach (Factory::getContainer()->get(TicketCatalogService::class)->getUpcomingEvents() as $event) {
            if (isset($requested[(int) ($event->id ?? 0)])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Redirect managed native booking and ticket details to CopyMyPage.
     *
     * Payment and PDF tasks remain untouched because this guard
     * only handles taskless default detail views.
     *
     * @param   AfterRouteEvent  $event  The after-route event.
     *
     * @return  void
     *
     * @since   0.0.20
     */
    private function guardDPCalendarCustomerDetails(AfterRouteEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }

        $input  = $app->getInput();
        $view   = $input->getCmd('view', '');
        $layout = $input->getCmd('layout', 'default');

        if (
            $input->getCmd('option', '') !== 'com_dpcalendar'
            || $input->getCmd('task', '') !== ''
            || !\in_array($view, ['booking', 'ticket'], true)
            || !\in_array($layout, ['', 'default'], true)
        ) {
            return;
        }

        try {
            $db         = Factory::getContainer()->get(DatabaseInterface::class);
            $identifier = max(0, $input->getInt($view === 'booking' ? 'b_id' : 't_id', 0));
            $uid        = trim($input->getString('uid', ''));
            $conditions = [];
            $query      = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__copymypage_ticket_carts', 'c'));

            if ($view === 'booking') {
                $query->join(
                    'INNER',
                    $db->quoteName('#__dpcalendar_bookings', 'b')
                        . ' ON ' . $db->quoteName('b.id') . ' = ' . $db->quoteName('c.booking_id')
                );

                if ($identifier > 0) {
                    $conditions[] = $db->quoteName('b.id') . ' = :identifier';
                    $query->bind(':identifier', $identifier, ParameterType::INTEGER);
                }

                if ($uid !== '') {
                    $conditions[] = $db->quoteName('b.uid') . ' = :uid';
                    $query->bind(':uid', $uid);
                }

                $token = trim($input->getString('token', ''));

                if ($token !== '') {
                    $conditions[] = $db->quoteName('b.token') . ' = :token';
                    $query->bind(':token', $token);
                }
            } else {
                $query->join(
                    'INNER',
                    $db->quoteName('#__dpcalendar_tickets', 't')
                        . ' ON ' . $db->quoteName('t.booking_id') . ' = ' . $db->quoteName('c.booking_id')
                );

                if ($identifier > 0) {
                    $conditions[] = $db->quoteName('t.id') . ' = :identifier';
                    $query->bind(':identifier', $identifier, ParameterType::INTEGER);
                }

                if ($uid !== '') {
                    $uid          = str_replace(':', '-', $uid);
                    $conditions[] = $db->quoteName('t.uid') . ' = :uid';
                    $query->bind(':uid', $uid);
                }
            }

            if ($conditions === []) {
                return;
            }

            $query->where('(' . implode(' OR ', $conditions) . ')');

            if ((int) $db->setQuery($query)->loadResult() < 1) {
                return;
            }
        } catch (\Throwable $exception) {
            Log::add(
                'CopyMyPage DPCalendar customer detail guard failed (' . $exception::class . ').',
                Log::ERROR,
                'com_copymypage'
            );

            return;
        }

        $app->getLanguage()->load(
            'com_copymypage',
            JPATH_SITE . '/components/com_copymypage',
            null,
            true
        );
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $app->setHeader('Pragma', 'no-cache', true);

        if (max(0, (int) ($app->getIdentity()->id ?? 0)) > 0) {
            $app->enqueueMessage(Text::_('COM_COPYMYPAGE_BOOKING_DETAIL_REDIRECTED_ACCOUNT'), 'notice');

            try {
                $app->redirect(
                    Factory::getContainer()
                        ->get(AccountMenuProvider::class)
                        ->getDashboardUrl($app, 'tickets')
                );
            } catch (\Throwable $exception) {
                Log::add(
                    'CopyMyPage DPCalendar detail dashboard redirect failed ('
                        . $exception::class . ').',
                    Log::ERROR,
                    'com_copymypage'
                );
            }
        }

        $app->enqueueMessage(Text::_('COM_COPYMYPAGE_BOOKING_DETAIL_REDIRECTED_GUEST'), 'notice');
        $app->redirect(Route::_('index.php?option=com_copymypage&view=ticketselection', false));
    }

    /**
     * Block native customer cancellation and deletion for managed bookings.
     *
     * The payment-provider return task booking.paycancel is intentionally not
     * guarded so DPCalendar can run its normal abort and seat-release hooks.
     *
     * @param   AfterRouteEvent  $event  The after-route event.
     *
     * @return  void
     *
     * @since   0.0.20
     */
    private function guardDPCalendarCustomerBookingMutation(AfterRouteEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }

        $input = $app->getInput();
        $task  = $input->getCmd('task', '');

        if (
            $input->getCmd('option', '') !== 'com_dpcalendar'
            || !\in_array(
                $task,
                ['booking.abort', 'booking.cancel', 'bookingform.delete', 'ticketform.delete'],
                true
            )
        ) {
            return;
        }

        $bookingId = max(0, $input->getInt('b_id', 0));

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            if ($task === 'ticketform.delete') {
                $ticketId = max(0, $input->getInt('t_id', 0));

                if ($ticketId < 1) {
                    return;
                }

                $query = $db->getQuery(true)
                    ->select($db->quoteName('booking_id'))
                    ->from($db->quoteName('#__dpcalendar_tickets'))
                    ->where($db->quoteName('id') . ' = :ticketId')
                    ->bind(':ticketId', $ticketId, ParameterType::INTEGER);
                $bookingId = max(0, (int) $db->setQuery($query, 0, 1)->loadResult());
            } elseif ($bookingId < 1) {
                $bookingToken = trim($input->getString(
                    'dptoken',
                    $input->getString('token', '')
                ));

                if ($bookingToken === '') {
                    return;
                }

                $query = $db->getQuery(true)
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__dpcalendar_bookings'))
                    ->where($db->quoteName('token') . ' = :bookingToken')
                    ->bind(':bookingToken', $bookingToken);
                $bookingId = max(0, (int) $db->setQuery($query, 0, 1)->loadResult());
            }

            if ($bookingId < 1) {
                return;
            }

            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__copymypage_ticket_carts'))
                ->where($db->quoteName('booking_id') . ' = :bookingId')
                ->bind(':bookingId', $bookingId, ParameterType::INTEGER);

            if ((int) $db->setQuery($query)->loadResult() < 1) {
                return;
            }
        } catch (\Throwable $exception) {
            Log::add(
                'CopyMyPage customer booking mutation guard failed for booking ID '
                    . $bookingId . ' (' . $exception::class . ').',
                Log::ERROR,
                'com_copymypage'
            );

            return;
        }

        $app->getLanguage()->load(
            'com_copymypage',
            JPATH_SITE . '/components/com_copymypage',
            null,
            true
        );
        $app->enqueueMessage(Text::_('COM_COPYMYPAGE_BOOKING_CUSTOMER_MUTATION_BLOCKED'), 'notice');
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $app->setHeader('Pragma', 'no-cache', true);

        if (max(0, (int) ($app->getIdentity()->id ?? 0)) > 0) {
            try {
                $app->redirect(
                    Factory::getContainer()
                        ->get(AccountMenuProvider::class)
                        ->getDashboardUrl($app, 'tickets')
                );
            } catch (\Throwable $exception) {
                Log::add(
                    'CopyMyPage customer booking guard dashboard redirect failed ('
                        . $exception::class . ').',
                    Log::ERROR,
                    'com_copymypage'
                );
            }
        }

        $app->redirect(Route::_('index.php?option=com_copymypage&view=ticketselection', false));
    }

    /**
     * Stop late or repeated payment callbacks before a provider can mutate a terminal booking.
     *
     * @param   AfterRouteEvent  $event  The after-route event.
     *
     * @return  void
     *
     * @since   0.0.19
     */
    public function guardDPCalendarPaymentCallback(AfterRouteEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }

        $input = $app->getInput();

        if (strtolower($input->getCmd('option', '')) !== 'com_dpcalendar') {
            return;
        }

        $command = $input->getCmd('task', '');

        if (str_contains($command, '.')) {
            [$controller, $nativeTask] = explode('.', $command);
        } else {
            $controller = $input->get('controller', 'display');
            $nativeTask = $command;
        }

        $controller = strtolower(preg_replace('/[^A-Z0-9_]/i', '', $controller));
        $nativeTask = strtolower($nativeTask);

        if ($controller !== 'booking' || !\in_array($nativeTask, ['pay', 'paycancel'], true)) {
            return;
        }

        $task = 'booking.' . $nativeTask;
        $bookingId = max(0, $input->getInt('b_id', 0));
        $requestToken = trim($input->getString('dptoken', $input->getString('token', '')));
        $identity     = $app->getIdentity();

        try {
            $decision = Factory::getContainer()
                ->get(PaymentReconciliationService::class)
                ->getCallbackDecision(
                    $bookingId,
                    $requestToken,
                    (int) $app->getSession()->get('com_dpcalendar.booking_id', 0),
                    max(0, (int) ($identity->id ?? 0)),
                    $identity->authorise('dpcalendar.admin.book', 'com_dpcalendar')
                );
        } catch (\DomainException $exception) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403, $exception);
        } catch (\Throwable $exception) {
            Log::add(
                'CopyMyPage payment callback guard failed for booking ID '
                    . $bookingId . ' (' . $exception::class . ').',
                Log::ERROR,
                'com_copymypage'
            );

            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 503, $exception);
        }

        if ($nativeTask === 'paycancel' && !empty($decision['managed']) && !empty($decision['authorized'])
            && Factory::getContainer()->get(NativeReservationService::class)->protectsBooking($bookingId)) {
            $decision['block'] = true;
        }

        if (!empty($decision['managed']) && !empty($decision['authorized']) && empty($decision['block'])) {
            Factory::getContainer()->get(BookingCallbackContextService::class)->execute($bookingId, $task);

            return;
        }

        if (
            empty($decision['managed'])
            || empty($decision['authorized'])
            || empty($decision['block'])
            || trim((string) ($decision['bookingUid'] ?? '')) === ''
        ) {
            return;
        }

        $app->getLanguage()->load(
            'com_copymypage',
            JPATH_SITE . '/components/com_copymypage',
            null,
            true
        );
        $app->getSession()->set('com_dpcalendar.booking_id', $bookingId);
        $app->enqueueMessage(
            Text::_('COM_COPYMYPAGE_BOOKING_COMPLETION_PAYMENT_CALLBACK_BLOCKED'),
            'notice'
        );
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $app->setHeader('Pragma', 'no-cache', true);
        $app->redirect(
            DPCalendarRouteHelper::getBookingRoute(
                (object) [
                    'id'    => $bookingId,
                    'token' => (string) ($decision['bookingToken'] ?? ''),
                    'uid'   => (string) $decision['bookingUid'],
                ]
            ) . '&layout=order'
        );
    }

    /**
     * Add the CopyMyPage seat assignment to DPCalendar ticket field output.
     *
     * @param   ContentPrepareEvent  $event  The content preparation event.
     *
     * @return  void
     *
     * @since   0.0.19
     */
    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        if ($event->getContext() !== 'com_dpcalendar.ticket') {
            return;
        }

        $ticket    = $event->getItem();
        $ticketId  = \is_object($ticket) ? max(0, (int) ($ticket->id ?? 0)) : 0;
        $bookingId = \is_object($ticket) ? max(0, (int) ($ticket->booking_id ?? 0)) : 0;

        if ($ticketId < 1 || $bookingId < 1) {
            return;
        }

        try {
            $this->getApplication()->getLanguage()->load(
                'com_copymypage',
                JPATH_SITE . '/components/com_copymypage',
                null,
                true
            );
            $seat = Factory::getContainer()
                ->get(TicketSeatProjectionService::class)
                ->getForTicket($ticketId, $bookingId);

            if (!\is_array($seat) || trim((string) ($seat['label'] ?? '')) === '') {
                return;
            }

            if (isset($ticket->jcfields) && !\is_array($ticket->jcfields)) {
                return;
            }

            $fields = $ticket->jcfields ?? [];

            foreach ($fields as $field) {
                if (
                    \is_object($field)
                    && (string) ($field->name ?? '') === 'copymypage_seat'
                ) {
                    return;
                }
            }

            $fields['copymypage_seat'] = (object) [
                'id'    => 'copymypage_seat',
                'label' => 'COM_COPYMYPAGE_BOOKING_COMPLETION_SEAT_LABEL',
                'name'  => 'copymypage_seat',
                'value' => htmlspecialchars(
                    (string) $seat['label'],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ),
            ];
            $ticket->jcfields = $fields;
        } catch (\Throwable $exception) {
            Log::add(
                'CopyMyPage ticket seat projection failed for ticket ID '
                    . $ticketId . ' (' . $exception::class . ').',
                Log::WARNING,
                'com_copymypage'
            );
        }
    }

    /**
     * Revoke persistent login tokens after an administrator remotely logs out a site user.
     *
     * @param   AfterLogoutEvent  $event  The successful logout event.
     *
     * @return  void
     *
     * @since   0.0.17
     */
    public function onUserAfterLogout(AfterLogoutEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('administrator')) {
            return;
        }

        $identity     = $app->getIdentity();
        $parameters   = $event->getParameters();
        $options      = $event->getOptions();
        $targetUserId = (int) ($parameters['id'] ?? 0);
        $username     = trim((string) ($parameters['username'] ?? $options['username'] ?? ''));
        $clientId     = (int) ($options['clientid'] ?? -1);
        $shared       = (bool) $app->get('shared_session', '0');

        if (
            !$identity->authorise('core.manage', 'com_users')
            || $targetUserId <= 0
            || $targetUserId === (int) $identity->id
            || $username === ''
            || (!$shared && $clientId !== 0)
        ) {
            return;
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__user_keys'))
            ->where($db->quoteName('user_id') . ' = :username')
            ->bind(':username', $username);

        try {
            $db->setQuery($query)->execute();
        } catch (\RuntimeException $exception) {
            Log::add(
                \sprintf(
                    'Failed to revoke Remember Me tokens for user ID %d: %s',
                    $targetUserId,
                    $exception->getMessage()
                ),
                Log::WARNING,
                'security'
            );
        }
    }

    /**
     * Point Joomla's mandatory password-reset gate at the dedicated password form.
     *
     * @return  void
     *
     * @since   0.0.17
     */
    private function configurePasswordResetRoute(): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return;
        }

        $app->set('site_reset_password_override', 1);
        $app->set('site_reset_password_option', 'com_copymypage');
        $app->set('site_reset_password_view', 'dashboard');
        $app->set('site_reset_password_layout', 'security.edit');
        $app->set(
            'site_reset_password_urls',
            [
                ['option' => 'com_copymypage', 'task' => 'security.save'],
                ['option' => 'com_users', 'task' => 'user.logout'],
                ['option' => 'com_users', 'task' => 'user.menulogout'],
                ['option' => 'com_users', 'task' => 'captive.validate'],
                ['option' => 'com_users', 'view' => 'captive'],
                ['option' => 'com_users', 'view' => 'methods'],
                ['option' => 'com_users', 'view' => 'method'],
                ['option' => 'com_users', 'task' => 'method.add'],
                ['option' => 'com_users', 'task' => 'method.save'],
            ]
        );
    }

    /**
     * Wrap the core privacy-consent listener in a temporary com_users request context.
     *
     * @return  void
     *
     * @since   0.0.17
     */
    private function registerProfileRouteCompatibility(): void
    {
        if ($this->profileRouteListenersRegistered || !$this->getApplication()->isClient('site')) {
            return;
        }

        $dispatcher = $this->getDispatcher();

        $dispatcher->addListener(
            'onAfterRoute',
            [$this, 'beginProfileRouteCompatibility'],
            Priority::ABOVE_NORMAL
        );
        $dispatcher->addListener(
            'onAfterRoute',
            [$this, 'restoreProfileRouteCompatibility'],
            Priority::BELOW_NORMAL
        );
        $dispatcher->addListener(
            'onAfterRoute',
            [$this, 'redirectCoreAccountRoutes'],
            Priority::MIN
        );

        $this->profileRouteListenersRegistered = true;
    }

    /**
     * Keep users without consent inside the dashboard and let the core plugin validate its form.
     *
     * @param   AfterRouteEvent  $event  The after-route event.
     *
     * @return  void
     *
     * @since   0.0.17
     */
    public function beginProfileRouteCompatibility(AfterRouteEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface) {
            return;
        }

        $input  = $app->getInput();
        $userId = (int) $app->getIdentity()->id;

        if (
            $userId === 0
            || $input->getCmd('option', '') !== 'com_copymypage'
            || !$this->userNeedsPrivacyConsent($userId)
        ) {
            return;
        }

        if (
            !$this->isDashboardProfileConsentRequest()
            && !$this->userRequiresPasswordReset()
        ) {
            $app->enqueueMessage($this->getPrivacyConsentRedirectMessage(), 'notice');
            $app->redirect(
                Factory::getContainer()
                    ->get(AccountMenuProvider::class)
                    ->getDashboardUrl($app, 'profile.edit')
            );

            return;
        }

        $this->profileRequestContext = [
            'layout' => $input->get('layout', null, 'raw'),
            'option' => $input->get('option', null, 'raw'),
            'view'   => $input->get('view', null, 'raw'),
        ];

        $input->set('option', 'com_users');
        $input->set('view', 'profile');
        $input->set('layout', 'edit');
    }

    /**
     * Restore the CopyMyPage route after normal-priority system plugins have run.
     *
     * @param   AfterRouteEvent  $event  The after-route event.
     *
     * @return  void
     *
     * @since   0.0.17
     */
    public function restoreProfileRouteCompatibility(AfterRouteEvent $event): void
    {
        if ($this->profileRequestContext === []) {
            return;
        }

        $input = $this->getApplication()->getInput();

        foreach ($this->profileRequestContext as $key => $value) {
            $input->set($key, $value);
        }

        $this->profileRequestContext = [];
    }

    /**
     * Redirect safe core account display routes to their CopyMyPage dashboard equivalents.
     *
     * Joomla keeps control of guests, form submissions, controller tasks, remembered-login
     * sessions, forced password resets and the first-time or mandatory MFA setup flows.
     *
     * @param   AfterRouteEvent  $event  The after-route event.
     *
     * @return  void
     *
     * @since   0.0.18
     */
    public function redirectCoreAccountRoutes(AfterRouteEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface) {
            return;
        }

        $dashboardLayout = $this->getCoreAccountRedirectLayout($app);

        if ($dashboardLayout === null) {
            return;
        }

        $app->redirect(
            Factory::getContainer()
                ->get(AccountMenuProvider::class)
                ->getDashboardUrl($app, $dashboardLayout)
        );
    }

    /**
     * Resolve the CopyMyPage dashboard layout for an unambiguous core display request.
     *
     * @param   CMSWebApplicationInterface  $app  The active site application.
     *
     * @return  string|null
     *
     * @since   0.0.18
     */
    private function getCoreAccountRedirectLayout(CMSWebApplicationInterface $app): ?string
    {
        $input    = $app->getInput();
        $identity = $app->getIdentity();

        if (
            $input->getMethod() !== 'GET'
            || $input->getCmd('option', '') !== 'com_users'
            || (int) $identity->id <= 0
            || (bool) $identity->guest
            || !empty($identity->cookieLogin)
            || (bool) $identity->requireReset
            || $input->getCmd('format', 'html') !== 'html'
            || $input->getCmd('tmpl', '') !== ''
            || $input->getCmd('action', '') !== ''
            || $input->getString('returnurl', '') !== ''
            || $input->getString('return', '') !== ''
            || !$this->requestTargetsCurrentUser($app)
        ) {
            return null;
        }

        $view   = $input->getCmd('view', '');
        $task   = $input->getCmd('task', '');
        $layout = $input->getCmd('layout', '');

        if ($view === 'profile' && $task === '') {
            return match ($layout) {
                '', 'default', 'default_core', 'default_custom', 'default_params' => 'profile',
                'edit' => 'profile.edit',
                default => null,
            };
        }

        $isMethodsDisplay = ($view === 'methods' && $task === '')
            || $task === 'methods.display';

        if (!$isMethodsDisplay || !\in_array($layout, ['', 'default', 'list'], true)) {
            return null;
        }

        $session = $app->getSession();

        if (
            (int) $session->get('com_users.mfa_checked', 0) !== 1
            || (int) $session->get('com_users.mandatory_mfa_setup', 0) !== 0
        ) {
            return null;
        }

        return 'security.mfa';
    }

    /**
     * Ensure an optional user_id does not turn an own-account redirect into another-user access.
     *
     * @param   CMSWebApplicationInterface  $app  The active site application.
     *
     * @return  bool
     *
     * @since   0.0.18
     */
    private function requestTargetsCurrentUser(CMSWebApplicationInterface $app): bool
    {
        $inputUserId = $app->getInput()->get('user_id', null, 'raw');

        return $inputUserId === null
            || ($inputUserId !== '' && $app->getInput()->getInt('user_id', 0) === (int) $app->getIdentity()->id);
    }

    /**
     * Check whether the current CopyMyPage request may collect the missing consent.
     *
     * @return  bool
     *
     * @since   0.0.17
     */
    private function isDashboardProfileConsentRequest(): bool
    {
        $input = $this->getApplication()->getInput();
        $task  = $input->getCmd('task', '');

        if ($task === 'profile.save') {
            return true;
        }

        return $input->getCmd('view', '') === 'dashboard'
            && $input->getCmd('layout', '') === 'profile.edit';
    }

    /**
     * Let a forced password reset finish before collecting a missing consent.
     *
     * @return  bool
     *
     * @since   0.0.17
     */
    private function userRequiresPasswordReset(): bool
    {
        return (bool) $this->getApplication()->getIdentity()->requireReset;
    }

    /**
     * Mirror the core plugin's persisted-consent check without creating consent records.
     *
     * @param   int  $userId  The Joomla user ID.
     *
     * @return  bool
     *
     * @since   0.0.17
     */
    private function userNeedsPrivacyConsent(int $userId): bool
    {
        if (!PluginHelper::isEnabled('system', 'privacyconsent')) {
            return false;
        }

        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $subject = 'PLG_SYSTEM_PRIVACYCONSENT_SUBJECT';
        $query   = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__privacy_consents'))
            ->where($db->quoteName('user_id') . ' = :userId')
            ->where($db->quoteName('subject') . ' = :subject')
            ->where($db->quoteName('state') . ' = 1')
            ->bind(':userId', $userId, ParameterType::INTEGER)
            ->bind(':subject', $subject);

        return (int) $db->setQuery($query)->loadResult() === 0;
    }

    /**
     * Reuse the configured core privacy redirect message.
     *
     * @return  string
     *
     * @since   0.0.17
     */
    private function getPrivacyConsentRedirectMessage(): string
    {
        $plugin  = PluginHelper::getPlugin('system', 'privacyconsent');
        $params  = new Registry((string) ($plugin->params ?? ''));
        $message = trim((string) $params->get('messageOnRedirect', ''));

        if ($message !== '') {
            return $message;
        }

        $this->getApplication()->getLanguage()->load(
            'plg_system_privacyconsent',
            JPATH_ADMINISTRATOR,
            null,
            true
        );

        return Text::_('PLG_SYSTEM_PRIVACYCONSENT_REDIRECT_MESSAGE_DEFAULT');
    }

    /**
     * Register CopyMyPage helper services in the root DI container.
     *
     * @param   Container  $container  The root DI container.
     *
     * @return  void
     *
     * @since   0.0.15
     */
    private function registerHelperServices(Container $container): void
    {
        $app = $this->getApplication();

        if (!$container->has(ImageHelper::class)) {
            $container->share(
                ImageHelper::class,
                static fn(Container $container): ImageHelper => new ImageHelper(),
                true
            );
        }

        if (!$container->has(SigplusHelper::class)) {
            $container->share(
                SigplusHelper::class,
                static function (Container $container): SigplusHelper {
                    $helper = new SigplusHelper();
                    $helper->setDatabase($container->get(DatabaseInterface::class));

                    return $helper;
                },
                true
            );
        }

        if (!$container->has(TemplateTokenHelper::class)) {
            $container->share(
                TemplateTokenHelper::class,
                static fn(Container $container): TemplateTokenHelper => new TemplateTokenHelper(),
                true
            );
        }

        if (!$container->has(PreloaderHelper::class)) {
            $container->share(
                PreloaderHelper::class,
                static fn(Container $container): PreloaderHelper => new PreloaderHelper(),
                true
            );
        }

        if ($app instanceof CMSWebApplicationInterface) {
            if (!$container->has(ProfileAddressRepository::class)) {
                $container->share(
                    ProfileAddressRepository::class,
                    static fn(Container $container): ProfileAddressRepository
                        => new ProfileAddressRepository($container->get(DatabaseInterface::class)),
                    true
                );
            }

            if (!$container->has(CountryCodeResolver::class)) {
                $container->share(
                    CountryCodeResolver::class,
                    static fn(Container $container): CountryCodeResolver
                        => new CountryCodeResolver(
                            $app->getLanguage() ?? (string) $app->get('language', 'en-GB')
                        ),
                    true
                );
            }

            if (!$container->has(AddressCatalogService::class)) {
                $container->share(
                    AddressCatalogService::class,
                    static fn(Container $container): AddressCatalogService
                        => new AddressCatalogService(
                            $app->getLanguage() ?? (string) $app->get('language', 'en-GB'),
                            $container->get(CountryCodeResolver::class)
                        ),
                    true
                );
            }

            if (!$container->has(ContactClaimService::class)) {
                $container->share(
                    ContactClaimService::class,
                    static fn(Container $container): ContactClaimService => new ContactClaimService(
                        $app,
                        $container->get(DatabaseInterface::class),
                        $container->get(ProfileAddressRepository::class),
                        $container->get(AddressCatalogService::class)
                    ),
                    true
                );
            }

            if (!$container->has(UserFormProjectionService::class)) {
                $container->share(
                    UserFormProjectionService::class,
                    static fn(Container $container): UserFormProjectionService
                        => new UserFormProjectionService($app),
                    true
                );
            }

            if (!$container->has(AvatarService::class)) {
                $container->share(
                    AvatarService::class,
                    static fn(Container $container): AvatarService => new AvatarService(
                        $app,
                        $container->get(DatabaseInterface::class),
                        $container->get(FormFactoryInterface::class)
                    ),
                    true
                );
            }

            if (!$container->has(ProfileAddressService::class)) {
                $container->share(
                    ProfileAddressService::class,
                    static fn(Container $container): ProfileAddressService => new ProfileAddressService(
                        $app,
                        $container->get(DatabaseInterface::class),
                        $container->get(FormFactoryInterface::class),
                        $container->get(ProfileAddressRepository::class),
                        $container->get(AddressCatalogService::class)
                    ),
                    true
                );
            }

            if (!$container->has(TicketCatalogService::class)) {
                $container->share(
                    TicketCatalogService::class,
                    static fn(Container $container): TicketCatalogService => new TicketCatalogService(
                        $app,
                        $container->get(DatabaseInterface::class)
                    ),
                    true
                );
            }

            if (!$container->has(TicketCartContextService::class)) {
                $container->share(
                    TicketCartContextService::class,
                    static fn(Container $container): TicketCartContextService
                        => new TicketCartContextService(
                            $app,
                            $container->get(DatabaseInterface::class)
                        ),
                    true
                );
            }

            if (!$container->has(TicketReservationService::class)) {
                $container->share(
                    TicketReservationService::class,
                    static fn(Container $container): TicketReservationService => new TicketReservationService(
                        $container->get(DatabaseInterface::class),
                        $container->get(TicketCatalogService::class),
                        $container->get(TicketCartContextService::class),
                        $container->get(SeatSelectionService::class)
                    ),
                    true
                );
            }

            if (!$container->has(SeatLayoutService::class)) {
                $container->share(
                    SeatLayoutService::class,
                    static fn(Container $container): SeatLayoutService => new SeatLayoutService(
                        $container->get(DatabaseInterface::class),
                        JPATH_SITE . '/components/com_copymypage/data/seat-layouts'
                    ),
                    true
                );
            }

            if (!$container->has(EventSeatInventoryService::class)) {
                $container->share(
                    EventSeatInventoryService::class,
                    static fn(Container $container): EventSeatInventoryService
                        => new EventSeatInventoryService(
                            $container->get(DatabaseInterface::class),
                            $container->get(SeatLayoutService::class)
                        ),
                    true
                );
            }

            if (!$container->has(SeatSelectionService::class)) {
                $container->share(
                    SeatSelectionService::class,
                    static fn(Container $container): SeatSelectionService => new SeatSelectionService(
                        $container->get(DatabaseInterface::class),
                        $container->get(TicketCatalogService::class),
                        $container->get(TicketCartContextService::class)
                    ),
                    true
                );
            }

            if (!$container->has(TicketCheckinService::class)) {
                $container->share(
                    TicketCheckinService::class,
                    static fn(Container $container): TicketCheckinService => new TicketCheckinService(
                        $app,
                        $container->get(DatabaseInterface::class),
                        $container->get(SeatLayoutService::class)
                    ),
                    true
                );
            }

            if (!$container->has(TicketSeatProjectionService::class)) {
                $container->share(
                    TicketSeatProjectionService::class,
                    static fn(Container $container): TicketSeatProjectionService
                        => new TicketSeatProjectionService(
                            $container->get(DatabaseInterface::class)
                        ),
                    true
                );
            }

            if (!$container->has(AccountTicketsService::class)) {
                $container->share(
                    AccountTicketsService::class,
                    static fn(Container $container): AccountTicketsService
                        => new AccountTicketsService(
                            $container->get(DatabaseInterface::class),
                            $container->get(TicketSeatProjectionService::class),
                            $container->get(PaymentAttemptRepository::class)
                        ),
                    true
                );
            }

            if (!$container->has(PaymentHandoffService::class)) {
                $container->share(
                    PaymentHandoffService::class,
                    static fn(Container $container): PaymentHandoffService
                        => new PaymentHandoffService($app),
                    true
                );
            }

            $container->registerServiceProvider(new PaymentReconciliationServiceProvider());
            $container->registerServiceProvider(new PayPalPaymentServiceProvider());

            if (!$container->has(BookingIntegrityService::class)) {
                $container->share(
                    BookingIntegrityService::class,
                    static fn(Container $container): BookingIntegrityService
                        => new BookingIntegrityService($container->get(DatabaseInterface::class)),
                    true
                );
            }

            if (!$container->has(BookingCompletionService::class)) {
                $container->share(
                    BookingCompletionService::class,
                    static fn(Container $container): BookingCompletionService
                        => new BookingCompletionService(
                            $container->get(DatabaseInterface::class),
                            $container->get(TicketSeatProjectionService::class),
                            $container->get(BookingIntegrityService::class),
                            $container->get(PaymentAttemptRepository::class)
                        ),
                    true
                );
            }

            if (!$container->has(BookingCallbackContextService::class)) {
                $container->share(
                    BookingCallbackContextService::class,
                    static fn(Container $container): BookingCallbackContextService => new BookingCallbackContextService(
                        $app,
                        $container->get(PaymentReconciliationService::class),
                        $container->get(BookingIntegrityService::class),
                        $container->get(PayPalPaymentService::class)
                    ),
                    true
                );
            }

            if (!$container->has(CustomerDataService::class)) {
                $container->share(
                    CustomerDataService::class,
                    static fn(Container $container): CustomerDataService => new CustomerDataService(
                        $app,
                        $container->get(DatabaseInterface::class),
                        $container->get(FormFactoryInterface::class),
                        $container->get(ProfileAddressService::class),
                        $container->get(AddressCatalogService::class),
                        $container->get(TicketCartContextService::class),
                        $container->get(SeatSelectionService::class)
                    ),
                    true
                );
            }

            if (!$container->has(OrderReviewService::class)) {
                $container->share(
                    OrderReviewService::class,
                    static fn(Container $container): OrderReviewService => new OrderReviewService(
                        $container->get(CustomerDataService::class),
                        $container->get(SeatSelectionService::class),
                        $container->get(TicketReservationService::class)
                    ),
                    true
                );
            }

            if (!$container->has(OrderCheckoutService::class)) {
                $container->share(
                    OrderCheckoutService::class,
                    static fn(Container $container): OrderCheckoutService => new OrderCheckoutService(
                        $app,
                        $container->get(DatabaseInterface::class),
                        $container->get(OrderReviewService::class),
                        $container->get(TicketCartContextService::class),
                        $container->get(TicketCatalogService::class),
                        $container->get(TicketSeatProjectionService::class),
                        $container->get(BookingIntegrityService::class),
                        static fn (): PaymentOutboxService => $container->get(PaymentOutboxService::class)
                    ),
                    true
                );
            }

            if (!$container->has(UserHelper::class)) {
                $container->share(
                    UserHelper::class,
                    static fn(Container $container): UserHelper => new UserHelper(
                        $container->get(UserFormProjectionService::class)
                    ),
                    true
                );
            }

            if (!$container->has(ProfileHelper::class)) {
                $container->share(
                    ProfileHelper::class,
                    static fn(Container $container): ProfileHelper => new ProfileHelper(
                        $container->get(UserFormProjectionService::class),
                        $container->get(ProfileAddressService::class),
                        $container->get(AvatarService::class)
                    ),
                    true
                );
            }

            if (!$container->has(SecurityHelper::class)) {
                $container->share(
                    SecurityHelper::class,
                    static fn(Container $container): SecurityHelper => new SecurityHelper(
                        $container->get(UserFormProjectionService::class)
                    ),
                    true
                );
            }
        }

        if (!$container->has(AccountMenuProvider::class)) {
            $container->share(
                AccountMenuProvider::class,
                static fn(Container $container): AccountMenuProvider => new AccountMenuProvider(),
                true
            );
        }

        $container->alias('copymypage.helper.image', ImageHelper::class);
        $container->alias('copymypage.helper.sigplus', SigplusHelper::class);
        $container->alias('copymypage.helper.preloader', PreloaderHelper::class);
        $container->alias('copymypage.helper.templateTokens', TemplateTokenHelper::class);
        if ($app instanceof CMSWebApplicationInterface) {
            $container->alias('copymypage.helper.default', UserHelper::class);
            $container->alias('copymypage.helper.user', UserHelper::class);
            $container->alias('copymypage.helper.profile', ProfileHelper::class);
            $container->alias('copymypage.helper.profile.address', ProfileHelper::class);
            $container->alias('copymypage.helper.profile.edit', ProfileHelper::class);
            $container->alias('copymypage.helper.security', SecurityHelper::class);
            $container->alias('copymypage.helper.security.edit', SecurityHelper::class);
            $container->alias('copymypage.helper.security.mfa', SecurityHelper::class);
        }

        $container->alias('copymypage.navigation.account', AccountMenuProvider::class);
    }

    /**
     * Add CopyMyPage app settings to supported administrator forms.
     *
     * @param   Model\PrepareFormEvent  $event  The form preparation event.
     *
     * @return  bool
     *
     * @since   0.0.14
     */
    public function onContentPrepareForm(Model\PrepareFormEvent $event): bool
    {
        $app = $this->getApplication();

        $form = $event->getForm();

        if ($app->isClient('site') && $form->getName() === 'com_users.registration'
            && PluginHelper::isEnabled('system', 'privacyconsent')) {
            // Run after the native plugin has added its field; keep its consent storage unchanged.
            FormHelper::addRulePrefix('Joomla\\Component\\CopyMyPage\\Site\\Rule');
            foreach ([
                'default' => '',
                'filter' => 'raw',
                'validate' => 'CopyMyPagePrivacyConsent',
                'message' => 'PLG_SYSTEM_PRIVACYCONSENT_FIELD_ERROR',
            ] as $attribute => $value) {
                $form->setFieldAttribute('privacy', $attribute, $value, 'privacyconsent');
            }
        }

        if (!$app->isClient('administrator')) {
            return true;
        }

        $form = $event->getForm();
        $name = $form->getName();

        if ($name === 'com_contact.contact') {
            $this->loadLanguage();
            $form->loadFile(JPATH_PLUGINS . '/system/copymypage/forms/contact.xml', false);

            return true;
        }

        if ($name === 'com_dpcalendar.event') {
            if (!$app->getIdentity()->authorise('copymypage.seating.configure', 'com_copymypage')) {
                return true;
            }

            $this->loadLanguage();
            FormHelper::addFieldPrefix('Joomla\\Plugin\\System\\CopyMyPage\\Field');
            $form->loadFile(
                JPATH_PLUGINS . '/system/copymypage/forms/dpcalendar_event_seating.xml',
                false
            );

            return true;
        }

        if ($name !== 'com_modules.module' || !$this->isSigplusModule($event->getData())) {
            return true;
        }

        $this->loadLanguage();
        $form->loadFile(JPATH_PLUGINS . '/system/copymypage/forms/sigplus.xml', false);

        return true;
    }

    /**
     * Add the native calendar to the existing paid mail, once its event data is available.
     */
    public function attachPaidBookingCalendar(EventInterface $event): void
    {
        // 10.12.4 also fires the hook for the resolved mail template, with all booked events.
        // Ignore the earlier booking.paid hook so the same mail never gets two calendars.
        if ($event->getArgument(0) !== 'com_dpcalendar.booking.user.pay') {
            return;
        }

        $mailer = $event->getArgument(1);
        $data   = $event->getArgument(2, []);
        $events = \is_array($data) ? ($data['events'] ?? []) : [];
        $booking = \is_array($data) ? ($data['booking'] ?? null) : null;

        if (!$mailer instanceof \Joomla\CMS\Mail\Mail || !\is_array($events) || $events === []
            || !\is_object($booking) || (int) ($booking->state ?? 0) !== 1) {
            return;
        }

        $app = $this->getApplication();
        $params = $app instanceof \Joomla\CMS\Application\SiteApplication
            ? $app->getParams()
            : \Joomla\CMS\Component\ComponentHelper::getParams('com_dpcalendar');

        if (!$params->get('booking_include_ics', 1)) {
            return;
        }

        foreach ($mailer->getAttachments() as $attachment) {
            if (strtolower(pathinfo((string) ($attachment[2] ?? ''), PATHINFO_EXTENSION)) === 'ics') {
                return;
            }
        }

        try {
            $content = $app->bootComponent('dpcalendar')->getMVCFactory()
                ->createModel('Ical', 'Administrator')->createIcalFromEvents($events, false, true);

            if ($content !== '') {
                $name = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($booking->uid ?? ''));
                $name = $name !== '' ? $name : 'booking-' . (int) ($booking->id ?? 0);
                $mailer->addStringAttachment($content, $name . '.ics', 'base64', 'text/calendar', 'attachment');
            }
        } catch (\Throwable $exception) {
            // A calendar failure must not prevent the native ticket and receipt mail.
            Log::add('CopyMyPage paid booking calendar could not be attached ('
                . $exception::class . ').', Log::WARNING, 'com_copymypage');
        }
    }

    /** Managed checkout already confirms internally; direct native mutations must not revive it. */
    private function guardNativeBookingMutation(): void
    {
        $app = $this->getApplication();
        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }
        $input = $app->getInput();
        if (strtolower($input->getCmd('option', '')) !== 'com_dpcalendar') {
            return;
        }
        $command = strtolower($input->getCmd('task', ''));
        [$controller, $task] = str_contains($command, '.')
            ? explode('.', $command, 2) : [strtolower($input->getCmd('controller', '')), $command];
        if ($controller !== 'booking' || !\in_array($task, ['confirm', 'review', 'calculateproviderfee'], true)) {
            return;
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $ids = [max(0, $input->getInt('b_id', 0))];
        foreach (['uid' => $input->getString('uid', ''),
            'token' => $input->getString('dptoken', $input->getString('token', ''))] as $column => $value) {
            if ($value !== '') {
                $ids = array_merge($ids, (array) $db->setQuery('SELECT id FROM #__dpcalendar_bookings WHERE '
                    . $db->quoteName($column) . ' = ' . $db->quote($value))->loadColumn());
            }
        }
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if (Factory::getContainer()->get(NativeReservationService::class)->protectsBooking($id)) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
        }
    }

    /** Runs before the vendor listener, including when a direct native template dispatches payment. */
    public function guardNativeProviderStart(EventInterface $event): void
    {
        $booking = $event->getArgument(0, $event->getArgument('booking'));
        if (\is_object($booking)) {
            $native = Factory::getContainer()->get(NativeReservationService::class);
            $managed = $native->protectsBooking((int) ($booking->id ?? 0));
            if ($managed && !PaymentProviderConfig::isOwned((string) ($booking->payment_provider ?? ''))) {
                \Joomla\Component\CopyMyPage\Site\Service\PaymentIntegrationContract::assertEntry('native_payment');
            }
            $native->beforeProviderStart($booking);
            if ($managed && $this->getApplication() instanceof CMSWebApplicationInterface) {
                $this->getApplication()->getInput()->set('token', $booking->token);
                $this->getApplication()->getInput()->set('dptoken', $booking->token);
            }
        }
    }

    public function guardNativeProviderCallback(EventInterface $event): void
    {
        $booking = $event->getArgument(0, $event->getArgument('booking'));
        if (\is_object($booking)) {
            $data = $event->getArgument(1, $event->getArgument('data'));
            $native = Factory::getContainer()->get(NativeReservationService::class);
            if (!PaymentProviderConfig::isOwned((string) ($booking->payment_provider ?? ''))
                && $native->protectsBooking((int) ($booking->id ?? 0))) {
                \Joomla\Component\CopyMyPage\Site\Service\PaymentIntegrationContract::assertEntry('native_payment');
            }
            $native->assertCallback(
                (int) ($booking->id ?? 0), false, $booking, !\is_array($data) || !empty($data['PayerID'])
            );
        }
    }

    public function guardNativeReservationDeletion(Model\BeforeDeleteEvent $event): void
    {
        $bookingId = $this->nativeReservationBookingId($event->getContext(), $event->getItem());
        if ($bookingId > 0 && Factory::getContainer()->get(NativeReservationService::class)->protectsBooking($bookingId)) {
            if (Factory::getContainer()->get(\Joomla\Component\CopyMyPage\Site\Service\ReservationCleanupService::class)->permitsNativeDeletion($bookingId)) {
                return;
            }
            $event->addResult(false);
            Log::add('Native reservation deletion held for booking ID ' . $bookingId . '.', Log::WARNING, 'com_copymypage');
        }
    }

    public function guardNativeReservationSave(Model\BeforeSaveEvent $event): void
    {
        $item = $event->getItem();
        $bookingId = $this->nativeReservationBookingId($event->getContext(), $item);
        if ($bookingId > 0) {
            $native = Factory::getContainer()->get(NativeReservationService::class);
            if ($native->protectsBooking($bookingId)
                && (\in_array((int) ($item->state ?? 0), [6, 7, -2], true) || $native->isReleased($bookingId))) {
                $event->addResult(false);
            }
        }
    }

    private function nativeReservationBookingId(string $context, object $item): int
    {
        if ($context === 'com_dpcalendar.booking') {
            return max(0, (int) ($item->id ?? 0));
        }
        if ($context === 'com_dpcalendar.ticket') {
            return max(0, (int) ($item->booking_id ?? 0));
        }
        return 0;
    }

    /** Release linked seats after an unmanaged DPCalendar booking has been deleted. */
    public function onContentAfterDelete(Model\AfterDeleteEvent $event): void
    {
        if (\in_array($event->getContext(), ['com_dpcalendar.booking', 'com_dpcalendar.ticket'], true)) {
            $cleanup = Factory::getContainer()->get(\Joomla\Component\CopyMyPage\Site\Service\ReservationCleanupService::class);
            $id = $this->nativeReservationBookingId($event->getContext(), $event->getItem());
            if ($cleanup->permitsNativeDeletion($id)) {
                $cleanup->recordNativeDeletion($event->getContext(), $event->getItem());
                return;
            }
        }
        if ($event->getContext() !== 'com_dpcalendar.booking') {
            return;
        }

        $item      = $event->getItem();
        $bookingId = \is_object($item) ? max(0, (int) ($item->id ?? 0)) : 0;

        $this->releaseDPCalendarBookingSeats($bookingId);
    }

    /**
     * Release linked seats after cancellation, refund or trashing.
     */
    public function onContentChangeState(Model\AfterChangeStateEvent $event): void
    {
        if (
            $event->getContext() !== 'com_dpcalendar.booking'
            || !\in_array((int) $event->getValue(), [6, 7, -2], true)
        ) {
            return;
        }

        foreach ((array) $event->getPks() as $bookingId) {
            $this->releaseDPCalendarBookingSeats(max(0, (int) $bookingId));
        }
    }

    /**
     * Import and activate the JSON layout selected in a DPCalendar event.
     *
     * The event itself has already been saved when this hook runs. Seating
     * failures therefore remain visible administrator messages and never
     * expose internal exception details or roll back DPCalendar data.
     *
     * @param   Model\AfterSaveEvent  $event  The content save event.
     *
     * @since   0.0.19
     */
    public function onContentAfterSave(Model\AfterSaveEvent $event): void
    {
        $app = $this->getApplication();

        if (
            !$app->isClient('administrator')
            || $event->getContext() !== 'com_dpcalendar.event'
            || !$app->getIdentity()->authorise('copymypage.seating.configure', 'com_copymypage')
        ) {
            return;
        }

        $post  = $app->getInput()->post->getArray();
        $jform = \is_array($post['jform'] ?? null) ? $post['jform'] : [];
        $action = trim((string) ($jform['copymypage_seating_action'] ?? ''));
        $item   = $event->getItem();
        $eventId = \is_object($item) ? max(0, (int) ($item->id ?? 0)) : 0;

        if ($action === 'mark_ready') {
            if ($eventId === 0) {
                return;
            }

            $this->loadLanguage();
            $app->getLanguage()->load(
                'com_copymypage',
                JPATH_ADMINISTRATOR . '/components/com_copymypage',
                null,
                true
            );
            $userId = max(0, (int) $app->getIdentity()->id);

            try {
                $ready = Factory::getContainer()
                    ->get(EventSeatInventoryService::class)
                    ->markReady($eventId, $userId);
                $app->enqueueMessage(
                    Text::sprintf(
                        'PLG_SYSTEM_COPYMYPAGE_EVENT_SEATING_READY_SUCCESS',
                        (int) $ready['seatCount']
                    ),
                    'success'
                );
            } catch (\DomainException $exception) {
                $app->enqueueMessage(
                    Text::sprintf(
                        'PLG_SYSTEM_COPYMYPAGE_EVENT_SEATING_SAVE_DRAFT_WARNING',
                        $exception->getMessage()
                    ),
                    'warning'
                );
            } catch (\Throwable $exception) {
                Log::add(
                    'CopyMyPage DPCalendar seating activation failed: ' . $exception->getMessage(),
                    Log::ERROR,
                    'com_copymypage'
                );
                $app->enqueueMessage(
                    Text::_('PLG_SYSTEM_COPYMYPAGE_EVENT_SEATING_SAVE_ERROR'),
                    'error'
                );
            }

            return;
        }

        if (!array_key_exists('copymypage_layout_file', $jform)) {
            return;
        }

        $file = trim((string) $jform['copymypage_layout_file']);

        if ($file === '' || $eventId === 0) {
            return;
        }

        $this->loadLanguage();
        $app->getLanguage()->load(
            'com_copymypage',
            JPATH_ADMINISTRATOR . '/components/com_copymypage',
            null,
            true
        );
        $userId = max(0, (int) $app->getIdentity()->id);

        try {
            $container = Factory::getContainer();
            $layout    = $container->get(SeatLayoutService::class)
                ->importBundledDefinition($file, $userId);
            $inventory = $container->get(EventSeatInventoryService::class);
            $inventory->assignDraft($eventId, (int) $layout['id'], $userId);
            $ready = $inventory->markReady($eventId, $userId);

            $app->enqueueMessage(
                Text::sprintf(
                    'PLG_SYSTEM_COPYMYPAGE_EVENT_SEATING_SAVE_SUCCESS',
                    (string) $layout['title'],
                    (int) $layout['version'],
                    (int) $ready['seatCount']
                ),
                'success'
            );
        } catch (\DomainException $exception) {
            $app->enqueueMessage(
                Text::sprintf(
                    'PLG_SYSTEM_COPYMYPAGE_EVENT_SEATING_SAVE_DRAFT_WARNING',
                    $exception->getMessage()
                ),
                'warning'
            );
        } catch (\Throwable $exception) {
            Log::add(
                'CopyMyPage DPCalendar seating activation failed: ' . $exception->getMessage(),
                Log::ERROR,
                'com_copymypage'
            );
            $app->enqueueMessage(
                Text::_('PLG_SYSTEM_COPYMYPAGE_EVENT_SEATING_SAVE_ERROR'),
                'error'
            );
        }
    }

    private function releaseDPCalendarBookingSeats(int $bookingId): void
    {
        if ($bookingId < 1) {
            return;
        }

        try {
            $native = Factory::getContainer()->get(NativeReservationService::class);
            if ($native->protectsBooking($bookingId)) {
                // Also covers model publish(), whose native state event occurs after the write.
                // Keep inventory occupied; a local terminal state is not payment exclusion evidence.
                Log::add('Native reservation seat release held for booking ID ' . $bookingId . '.', Log::WARNING, 'com_copymypage');
                return;
            }
            Factory::getContainer()
                ->get(OrderCheckoutService::class)
                ->releaseBookingSeats($bookingId);
        } catch (\Throwable $exception) {
            Log::add(
                'CopyMyPage could not release seats for DPCalendar booking '
                    . $bookingId . ' (' . $exception::class . ').',
                Log::ERROR,
                'com_copymypage'
            );
        }
    }

    /**
     * Checks whether the prepared module form belongs to sigplus.
     *
     * @param   mixed  $data  The form data payload.
     *
     * @return  bool
     *
     * @since   0.0.14
     */
    private function isSigplusModule(mixed $data): bool
    {
        $module = '';

        if (\is_array($data)) {
            $module = (string) ($data['module'] ?? '');
        } elseif (\is_object($data)) {
            $module = (string) ($data->module ?? '');
        }

        if ($module === '') {
            $jform = $this->getApplication()->getInput()->get('jform', [], 'array');
            $module = \is_array($jform) ? (string) ($jform['module'] ?? '') : '';
        }

        return $module === 'mod_sigplus';
    }
}
