<?php
declare(strict_types=1);
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Mail\Mail;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailerInterface;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Component\CopyMyPage\Site\Service\BookingIntegrityService;
use Joomla\Component\CopyMyPage\Site\Service\OrderCheckoutService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentAttemptRepository;
use Joomla\Component\CopyMyPage\Site\Service\PaymentIntegrationContract;
use Joomla\Component\CopyMyPage\Site\Service\PaymentMailScope;
use Joomla\Component\CopyMyPage\Site\Service\PaymentOutboxService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentProof;
use Joomla\Component\CopyMyPage\Site\Service\PaymentProviderConfig;
use Joomla\Component\CopyMyPage\Site\Service\PayPalOrdersClientInterface;
use Joomla\Component\CopyMyPage\Site\Service\PayPalPaymentService;
use Joomla\Registry\Registry;
use PHPMailer\PHPMailer\OAuthTokenProvider;
use PHPMailer\PHPMailer\SMTP;

$tables[]='copymypage_mail_outbox';
$tables[]='mail_templates';

final class LabSmtp extends SMTP
{
    private string $recipient = '';
    public function __construct(private readonly Closure $onData) {}
    public function connect($host,$port=null,$timeout=30,$options=[]) { throw new RuntimeException('Real SMTP forbidden'); }
    public function connected() { return true; }
    public function mail($from) { return $from==='synthetic@example.invalid'; }
    public function recipient($address,$dsn='') { $this->recipient=$address; return str_ends_with($address,'@example.invalid'); }
    public function data($content) { return ($this->onData)($content,$this->recipient); }
    public function reset() { return true; }
    public function quit($close_on_error=true) { return true; }
    public function close() {}
    public function getServerExt($name) { return false; }
}

final class LabMailFactory implements MailerFactoryInterface
{
    public int $directSends=0;
    public function __construct(private readonly ?Closure $onNativeData=null) {}
    public function createMailer(?Registry $settings=null): MailerInterface
    {
        $mail=new Mail();
        $mail->setSender('synthetic@example.invalid','Synthetic');
        $oauth=new class implements OAuthTokenProvider {
            public function getOauth64() { throw new RuntimeException('OAuth exchange forbidden'); }
        };
        $mail->useSmtp(true,'global.invalid','global-synthetic','synthetic-password','tls',2525,$oauth);
        $mail->setSMTPInstance(new LabSmtp(function(string $mime,string $recipient): bool {
            ++$this->directSends;
            if ($this->onNativeData!==null) {
                return ($this->onNativeData)($mime,$recipient);
            }
            throw new RuntimeException('Native mail escaped the scope');
        }));
        return $mail;
    }
}

final class LabOrders implements PayPalOrdersClientInterface
{
    public int $gets=0;
    public int $captures=0;
    public function __construct(private readonly object $attempt) {}
    public function createOrder(array $body,string $requestId): array { throw new RuntimeException('Unexpected create'); }
    public function verifyWebhook(string $originalBody,array $headers,string $webhookId): bool { throw new RuntimeException('Unexpected webhook'); }
    private function order(): array
    {
        return ['id'=>$this->attempt->order_id,'intent'=>'CAPTURE','status'=>'APPROVED','purchase_units'=>[
            ['reference_id'=>$this->attempt->id,'custom_id'=>PaymentProof::reference($this->attempt),'invoice_id'=>PaymentProof::invoice($this->attempt),
                'payee'=>['merchant_id'=>$this->attempt->expected_payee],
                'amount'=>['value'=>$this->attempt->expected_amount,'currency_code'=>$this->attempt->expected_currency]]
        ]];
    }
    public function getOrder(string $orderId): array
    {
        verifyN189($orderId===$this->attempt->order_id,'Approved order binding');
        ++$this->gets;
        return $this->order();
    }
    public function captureOrder(string $orderId,string $requestId): array
    {
        verifyN189($orderId===$this->attempt->order_id && $requestId===$this->attempt->capture_key,'Stable capture order and key');
        ++$this->captures;
        $response=$this->order();
        $response['status']='COMPLETED';
        $response['purchase_units'][0]['payments']['captures']=[
            ['id'=>'SYNTHETICCAPTURE621','status'=>'COMPLETED','final_capture'=>true,
                'amount'=>['value'=>$this->attempt->expected_amount,'currency_code'=>$this->attempt->expected_currency]]
        ];
        return $response;
    }
}

/** Match the checked-out fixture snapshot to the chosen reproducible provider and amount. */
function setProviderFixture621(string $provider,bool $free): void
{
    global $db;
    $snapshot=json_decode($db->setQuery('SELECT terms_snapshot FROM #__copymypage_ticket_carts WHERE id=19002')->loadResult(),true,flags:JSON_THROW_ON_ERROR);
    $snapshot['provider']['id']=$provider;
    if($free) {
        $snapshot['provider']['total']=0;
        foreach($snapshot['tickets'] as &$groups){foreach($groups as &$group)$group['unitPrice']=0;unset($group);}unset($groups);
        $db->setQuery('UPDATE #__copymypage_ticket_cart_items SET unit_price=0')->execute();
        $db->setQuery('UPDATE #__dpcalendar_tickets SET price=0,state=2')->execute();
        $db->setQuery('UPDATE #__dpcalendar_bookings SET price=0,state=2,token=NULL')->execute();
    } else {
        $db->setQuery("UPDATE #__dpcalendar_bookings SET token=".$db->quote(str_repeat('a',64)))->execute();
    }
    $db->setQuery('UPDATE #__dpcalendar_bookings SET payment_provider='.$db->quote($provider))->execute();
    $db->setQuery('UPDATE #__copymypage_ticket_carts SET payment_provider='.$db->quote($provider).',terms_snapshot='.$db->quote(json_encode($snapshot,JSON_THROW_ON_ERROR)))->execute();
}

function enableSimulatedMails621(?Closure $onNativeData=null, ?string $mailStyle=null): array
{
    global $app,$db,$container;
    $factory=new LabMailFactory($onNativeData);
    $container->share(MailerFactoryInterface::class,$factory,true);
    foreach(['mailonline'=>true,'mailfrom'=>'synthetic@example.invalid','fromname'=>'Synthetic','sitename'=>'Synthetic',
        'smtpauth'=>1,'smtphost'=>'global.invalid','smtpuser'=>'global-synthetic','smtppass'=>'synthetic-password','smtpport'=>2525,'smtpsecure'=>'tls'] as $key=>$value) {
        $app->set($key,$value);
    }
    $cache=new ReflectionProperty(ComponentHelper::class,'components');
    $components=$cache->getValue();
    $components['com_mails']=new Joomla\CMS\Component\ComponentRecord(['id'=>5,'option'=>'com_mails','enabled'=>1,
        'params'=>json_encode(['alternative_mailconfig'=>1,'disable_htmllayout'=>0,'mail_style'=>$mailStyle ?? 'plaintext'],JSON_THROW_ON_ERROR)]);
    $cache->setValue(null,$components);
    $observed=[];
    $listener=static function($event) use (&$observed,$mailStyle): void {
        $mail=$event->getTemplate()->getMailerInstance();
        $observed[]=['host'=>$mail->Host,'user'=>$mail->Username,'pass'=>$mail->Password,'auth'=>$mail->AuthType,'oauth'=>$mail->getOAuth()];
        if ($mailStyle===null) {
            $mail->addStringAttachment('SYNTHETIC PDF BYTES','synthetic-ticket.pdf','base64','application/pdf');
        }
    };
    $app->getDispatcher()->addListener('onMailBeforeRendering',$listener,PHP_INT_MAX);
    foreach(['booking_include_receipt'=>(int)($mailStyle!==null),'booking_include_tickets'=>(int)($mailStyle!==null),'booking_include_ics'=>(int)($mailStyle!==null),
        'booking_send_mail_new'=>2,'booking_send_mail_paid'=>2] as $key=>$value) {
        ComponentHelper::getParams('com_dpcalendar')->set($key,$value);
        $app->getParams('com_dpcalendar')->set($key,$value);
    }
    foreach(['com_dpcalendar.booking.user.pay','com_dpcalendar.booking.user.new','com_dpcalendar.booking.update'] as $id) {
        insertN189('mail_templates',['template_id'=>$id,'extension'=>'com_dpcalendar','language'=>'','subject'=>'Synthetic subject',
            'body'=>$mailStyle===null?'Synthetic body':'SYNTHETIC_PLAIN_BODY',
            'htmlbody'=>$mailStyle===null?'<p>Synthetic body</p>':'<p>SYNTHETIC_HTML_BODY</p>','attachments'=>'',
            'params'=>'{"alternative_mailconfig":1,"mailer":"smtp","mailfrom":"synthetic@example.invalid","smtpauth":1,"smtpport":2525,"disable_htmllayout":0}']);
    }
    return [$factory,static function() use (&$observed): array { return $observed; }];
}

function payments621(): void
{
    global $db,$app,$container,$connectionOptions,$driverClass;
    require_once JPATH_ROOT.'/components/com_copymypage/src/Service/PaymentIntegrationContract.php';
    PaymentIntegrationContract::assertQualified();
    verifyN189((new ReflectionClass(PaymentIntegrationContract::class))->getFileName()===realpath(JPATH_ROOT.'/components/com_copymypage/src/Service/PaymentIntegrationContract.php'),'Caught a repository contract rather than the installed candidate');
    foreach([false,true] as $free) {
        checkoutEnvironment189();
        [$factory,$observed]=enableSimulatedMails621();
        $integrity=new BookingIntegrityService($db);
        $attempts=new PaymentAttemptRepository($db,$integrity);
        $other=new $driverClass($connectionOptions);
        $other->connect();
        $delivered=0;
        $recorded=[];
        $smtp=new LabSmtp(static function(string $mime,string $recipient) use($other,$free,&$delivered,&$recorded):bool{
            $recorded[]=[
                $other->setQuery('SELECT state FROM #__dpcalendar_bookings WHERE id=19001')->loadResult(),
                $other->setQuery('SELECT state FROM #__copymypage_payment_attempts WHERE booking_id=19001')->loadResult(),
                $other->setQuery('SELECT COUNT(*) FROM #__copymypage_mail_outbox WHERE booking_id=19001 AND state='.$other->quote('sending'))->loadResult(),
                $recipient,str_contains($mime,'synthetic-ticket.pdf'),
            ];
            ++$delivered;
            return true;
        });
        $outbox=new PaymentOutboxService($db,$app,$integrity,$attempts,$factory,static function() use($smtp): Mail {
            $m=new Mail();
            $m->isSMTP();
            $m->setSMTPInstance($smtp);
            return $m;
        });
        if($free) {
            setProviderFixture621('',true);
            ComponentHelper::getParams('com_dpcalendar')->set('booking_send_mail_new',0);
            $app->getParams('com_dpcalendar')->set('booking_send_mail_new',0);
            ComponentHelper::getParams('com_dpcalendar')->set('component_notifications',[
                ['action'=>'com_dpcalendar.booking.update','groups'=>[8]],
            ]);
            $app->loadIdentity($container->get(UserFactoryInterface::class)->loadUserById(190));
            $service=(new ReflectionClass(OrderCheckoutService::class))->newInstanceWithoutConstructor();
            (new ReflectionProperty($service,'app'))->setValue($service,$app);
            (new ReflectionProperty($service,'db'))->setValue($service,$db);
            $confirm=new ReflectionMethod($service,'confirmDPCalendarBooking');
            $db->transactionStart();
            try {
                $scope=PaymentMailScope::run(19001,190,true,fn()=>$confirm->invoke($service,19001,''));
                $inspection=$integrity->inspect(19001,true);
                verifyN189($inspection['valid'] && (int)$scope['result']->state===1 && (float)$scope['result']->price===0.0,'Free native checkout confirmation and integrity');
                verifyN189(count($scope['messages'])===1,'Free native checkout mail count='.count($scope['messages']).' template events='.count($observed()));
                $outbox->enqueue($inspection,$scope['messages'],null);
                verifyN189((int)$other->setQuery('SELECT COUNT(*) FROM #__copymypage_mail_outbox')->loadResult()===0 && $delivered===0,'Free outbox invisible to independent connection before commit');
                $db->transactionCommit();
            } catch(Throwable $e) { $db->transactionRollback(); throw $e; }
            $outbox->dispatchBooking(19001);
            verifyN189($attempts->getForBooking(19001)===null,'Free checkout has no payment attempt');
        } else {
            $cfg=new PaymentProviderConfig('copymypagepaypal-9','fixture-client','fixture-secret','SYNTHETICMERCHANT',true,'http://localhost/');
            setProviderFixture621($cfg->id,false);
            $initial=$attempts->prepare(19001,$cfg);
            $claimed=$attempts->claim($initial,['prepared'],'creating');
            $started=$attempts->authorizeCreate($claimed,hash('sha256','synthetic order payload'));
            $attempt=$attempts->transition($started,['state'=>'order_created','order_id'=>'SYNTHETICORDER621','lease_id'=>null,'lease_expires'=>null]);
            $db->setQuery('UPDATE #__dpcalendar_bookings SET transaction_id='.$db->quote($attempt->order_id).' WHERE id=19001')->execute();
            $client=new LabOrders($attempt);
            $payments=new PayPalPaymentService($app,$db,$integrity,$attempts,$outbox,static fn()=>$cfg,static fn()=>$client);
            $payments->reconcile(19001,$attempt->order_id);
            $payments->reconcile(19001,$attempt->order_id);
            $final=$attempts->getForBooking(19001);
            verifyN189($client->gets===1 && $client->captures===1 && $final->state==='finalized' &&
                PaymentProof::hasDurableCapture($final) && $final->capture_id==='SYNTHETICCAPTURE621','Owned capture then native finalization, idempotent return');
        }
        $outbox->dispatchBooking(19001);
        verifyN189($factory->directSends===0 && $delivered===1 && count($recorded)===1,'Exactly one simulated SMTP delivery via outbox');
        [$state,$ledger,$sending,$recipient,$attachment]=$recorded[0];
        verifyN189((int)$state===1 && ($free ? $ledger===null : $ledger==='finalized') && (int)$sending===1 &&
            $recipient===($free?'synthetic-189@example.invalid':'synthetic@example.invalid') && $attachment,'SMTP DATA observes committed booking, finalized ledger where applicable, and MIME attachment');
        verifyN189($db->setQuery('SELECT state FROM #__copymypage_mail_outbox')->loadResult()==='sent','Outbox marked sent');
        verifyN189((int)$db->setQuery('SELECT COUNT(*) FROM #__dpcalendar_tickets WHERE state=1')->loadResult()===15,'All fifteen native tickets active');
        verifyN189(!$app->getDispatcher()->hasListener([PaymentMailScope::class,'beforeRendering'],'onMailBeforeRendering'),'Mail-scope listener restored');
        $seen=$observed();
        if(version_compare(JVERSION, '6.2.1', '>=')) {
            verifyN189(count($seen)===1 && $seen[0]===['host'=>'','user'=>'','pass'=>'','auth'=>'','oauth'=>null],
                'Alternative SMTP does not inherit host/credentials/OAuth on Joomla 6.2.1 and later');
        } else {
            verifyN189(count($seen)===1 && $seen[0]['host']==='global.invalid' && $seen[0]['auth']==='XOAUTH2',
                '6.2.0 observed historic alternative SMTP behavior, with transport intercepted');
        }
        $other->disconnect();
        echo $free ? "PASS free native confirmation, mail scope and dispatch after commit with no ledger\n"
            : "PASS owned simulated capture -> real native finalization -> simulated post-commit SMTP; retry did not repeat\n";
    }
    freeCreationScope621();
    echo 'RESULT payment and mail: ',$GLOBALS['assertionsN189'],' assertions; external payment/SMTP calls: 0',PHP_EOL;
}


/** Test the free checkout's first native save through its suppression-only mail scope. */
function freeCreationScope621(): void
{
    global $db,$app;
    checkoutEnvironment189();
    [$mailerFactory,$observed]=enableSimulatedMails621();
    ComponentHelper::getParams('com_dpcalendar')->set('component_notifications',[
        ['action'=>'com_dpcalendar.booking.create','groups'=>[8]],
    ]);
    insertN189('mail_templates',['template_id'=>'com_dpcalendar.booking.create','extension'=>'com_dpcalendar','language'=>'',
        'subject'=>'Synthetic subject','body'=>'Synthetic body','htmlbody'=>'<p>Synthetic body</p>','attachments'=>'',
        'params'=>'{"alternative_mailconfig":1,"mailer":"smtp","mailfrom":"synthetic@example.invalid","smtpauth":1,"smtpport":2525,"disable_htmllayout":0}']);
    $db->setQuery('DELETE FROM #__dpcalendar_tickets')->execute();
    $db->setQuery('DELETE FROM #__dpcalendar_bookings')->execute();
    $calendar=new DigitalPeak\Component\DPCalendar\Administrator\Calendar\Calendar('0','Synthetic',$app->getIdentity());
    $calendar->setCanBook(true);
    $cache=new ReflectionProperty(DigitalPeak\Component\DPCalendar\Administrator\Model\CalendarModel::class,'calendars');
    $cache->setValue(null,[0=>$calendar]);
    $prices=json_encode(['prices0'=>['label'=>'Synthetic free','value'=>0,'currency'=>'EUR','capacity'=>10]],JSON_THROW_ON_ERROR);
    $db->setQuery("UPDATE #__dpcalendar_events SET state=1,max_tickets=10,created='2026-01-01 00:00:00',booking_opening_date='2026-01-01',booking_closing_date='2027-12-01',prices=".$db->quote($prices))->execute();
    $app->getSession()->set('com_dpcalendar.booking_id',0);
    $app->getInput()->set('b_id',0);
    $service=(new ReflectionClass(OrderCheckoutService::class))->newInstanceWithoutConstructor();
    (new ReflectionProperty($service,'app'))->setValue($service,$app);
    (new ReflectionProperty($service,'db'))->setValue($service,$db);
    $create=new ReflectionMethod($service,'createDPCalendarBooking');
    $input=['city'=>'Synthetic','country'=>'','email'=>'synthetic@example.invalid','event_id'=>[19003=>['tickets'=>[0=>5]],19004=>['tickets'=>[0=>5]],19005=>['tickets'=>[0=>5]]],
        'first_name'=>'Synthetic','name'=>'Customer','number'=>'1','province'=>'','series'=>0,'state'=>2,'street'=>'Synthetic',
        'telephone'=>'','user_id'=>0,'zip'=>'00000','latitude'=>50,'longitude'=>10];
    $db->transactionStart();
    try {
        $scope=PaymentMailScope::run(0,0,false,fn()=>$create->invoke($service,$input));
        $id=(int)$scope['result'];
        $booking=$db->setQuery('SELECT id,state,price FROM #__dpcalendar_bookings WHERE id='.$id)->loadObject();
        verifyN189($id>0 && (int)$booking->state===2 && (float)$booking->price===0.0 &&
            (int)$db->setQuery('SELECT COUNT(*) FROM #__dpcalendar_tickets WHERE booking_id='.$id.' AND state=2')->loadResult()===15,
            'Real free native creation produced the draft booking and 15 draft tickets');
        verifyN189($scope['bookingId']===$id && count($observed())===1 && $scope['messages']===[] && $mailerFactory->directSends===0,
            'First scoped save binds to actual booking and suppresses its creation group mail');
    } finally { $db->transactionRollback(); $cache->setValue(null,[]); }
    verifyN189((int)$db->setQuery('SELECT COUNT(*) FROM #__dpcalendar_bookings')->loadResult()===0,'Synthetic free draft rollback preserved DB state');
    echo "PASS free native creation in suppression-only mail scope\n";
}
