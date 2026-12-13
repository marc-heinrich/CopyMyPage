<?php
declare(strict_types=1);
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Component\CopyMyPage\Site\Service\PaymentReconciliationService;
use Joomla\Component\CopyMyPage\Site\Service\ReservationCleanupService;
use Joomla\Plugin\System\Schedulerunner\Extension\ScheduleRunner;
use Joomla\Plugin\System\TaskNotification\Extension\TaskNotification;

function seatTask621(): void
{
    global $db,$app,$container,$options;
    [, , , $dispatcher]=checkoutEnvironment189();
    $path='plugins/task/copymypage/src/Extension/CopyMyPage.php';
    $taskPlugin=$options['seat-task-plugin'] ?? JPATH_ROOT.'/'.$path;
    $actual=is_file($taskPlugin) ? hash_file('sha256',$taskPlugin) : false;
    if ($GLOBALS['installedCandidate189']) {
        // Independently recorded in the #194 transfer inventory in dev0.0.29.md.
        $expected='a911bed5d396b467d7fdda0e8df0e13a076435c39da090dbe18e20e91d0e6db6';
        verifyN189($actual===$expected && realpath($taskPlugin)===realpath(JPATH_ROOT.'/'.$path),
            'Seat release must use the reviewed #194 task plugin from the isolated candidate.');
    } else {
        require_once dirname(__DIR__,2).'/tools/hetzner-webcron/scheduler-central.php';
        verifyN189(in_array($actual,sourceGuards()[$path],true),'Exact qualified task plugin revision');
    }
    require $taskPlugin;
    verifyN189((new ReflectionClass(Joomla\Plugin\Task\CopyMyPage\Extension\CopyMyPage::class))->getFileName()===realpath($taskPlugin),
        'The seat release task class was loaded from another source.');
    $plugin=new Joomla\Plugin\Task\CopyMyPage\Extension\CopyMyPage(['name'=>'copymypage','type'=>'task'],
        $container->get(PaymentReconciliationService::class),null,null,$container->get(ReservationCleanupService::class));
    $plugin->setApplication($app);
    $dispatcher->addSubscriber($plugin);
    $notification=new TaskNotification($dispatcher,['name'=>'tasknotification','type'=>'system']);
    $notification->setApplication($app); $notification->setDatabase($db); $dispatcher->addSubscriber($notification);
    registerCheckoutComponent189('scheduler','\\Joomla\\Component\\Scheduler');
    $params=ComponentHelper::getParams('com_scheduler');
    $params->set('webcron.enabled',true);
    $params->set('webcron.key','SYNTHETIC-WEBCRON');
    $db->setQuery('DELETE FROM #__dpcalendar_tickets')->execute();
    $db->setQuery('DELETE FROM #__dpcalendar_bookings')->execute();
    $db->setQuery("UPDATE #__copymypage_ticket_carts SET booking_id=NULL,status=0,terms_snapshot='',terms_accepted_at=NULL,
        payment_provider='',native_payment_phase=0,expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE)")->execute();
    $db->setQuery('UPDATE #__copymypage_event_seats SET status=1,ticket_id=NULL')->execute();
    $db->setQuery('UPDATE #__scheduler_tasks SET type='.$db->quote('copymypage.release_reservations').
        ",params='{\"dry_run\":0,\"individual_log\":false,\"notifications\":{\"success_mail\":0,\"failure_mail\":0}}',".
        'next_execution=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE) WHERE id=189')->execute();
    $app->getInput()->set('hash','SYNTHETIC-WEBCRON');
    $app->getInput()->set('id',189);
    $runner=new ScheduleRunner($dispatcher,['name'=>'schedulerunner','type'=>'system']);
    $runner->setApplication($app);
    $runner->runWebCron(new Joomla\Event\Event('onAjaxRunSchedulerWebcron'));
    $cart=$db->setQuery('SELECT status,booking_id FROM #__copymypage_ticket_carts WHERE id=19002')->loadObject();
    verifyN189((int)$cart->status===2 && $cart->booking_id===null,'Actual seat task expired the unconverted cart');
    verifyN189((int)$db->setQuery('SELECT COUNT(*) FROM #__copymypage_event_seats WHERE status=0 AND cart_id IS NULL AND ticket_id IS NULL')->loadResult()===15,
        'Actual scheduler task released all synthetic holds');
    verifyN189((int)$db->setQuery('SELECT COUNT(*) FROM #__scheduler_logs WHERE jobid=189 AND exitcode=0')->loadResult()===1,
        'Seat task has a single native success entry');
    echo 'RESULT native seat task: ',$GLOBALS['assertionsN189'],' assertions; task SHA-256=',$actual,' Joomla=',JVERSION,PHP_EOL;
}
