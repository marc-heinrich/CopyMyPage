<?php
declare(strict_types=1);
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Mail\Mail;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Component\CopyMyPage\Site\Service\AddressCatalogService;
use Joomla\Component\CopyMyPage\Site\Service\BookingIntegrityService;
use Joomla\Component\CopyMyPage\Site\Service\CountryCodeResolver;
use Joomla\Component\CopyMyPage\Site\Service\CustomerDataService;
use Joomla\Component\CopyMyPage\Site\Service\OrderCheckoutService;
use Joomla\Component\CopyMyPage\Site\Service\OrderReviewService;
use Joomla\Component\CopyMyPage\Site\Service\PaymentAttemptRepository;
use Joomla\Component\CopyMyPage\Site\Service\PaymentOutboxService;
use Joomla\Component\CopyMyPage\Site\Service\SeatSelectionService;
use Joomla\Component\CopyMyPage\Site\Service\TicketCartContextService;
use Joomla\Component\CopyMyPage\Site\Service\TicketCatalogService;
use Joomla\Component\CopyMyPage\Site\Service\TicketReservationService;
use Joomla\Component\CopyMyPage\Site\Service\TicketSeatProjectionService;

$tables[] = 'user_profiles';

final class LabLookupFactory extends NativeFixtureFactory189
{
    public function __construct(Joomla\CMS\MVC\Factory\MVCFactoryInterface $inner,private readonly string $lookup,private readonly object $result)
    {
        parent::__construct($inner);
    }
    public function createModel($name,$prefix='',array $config=[])
    {
        if ($this->lookup==='Events' && $name==='Geo' && $prefix==='Administrator') {
            return new class extends DigitalPeak\Component\DPCalendar\Administrator\Model\GeoModel {
                public function getLocation(string $location,bool $fill=true,?string $title=null): stdClass {
                    return (object)['latitude'=>null,'longitude'=>null];
                }
            };
        }
        return ($name===$this->lookup || ($this->lookup==='Events' && $name==='Event')) && $prefix==='Site' ? $this->result : parent::createModel($name,$prefix,$config);
    }
}

function completeFreeCheckout621(bool $paid = false): void
{
    global $db,$app,$container,$factory,$connectionOptions,$driverClass,$loader;
    [, $provider, , $dispatcher] = checkoutEnvironment189($paid ? '65.00' : '195.00');
    $container->share(Joomla\CMS\HTML\Registry::class,new Joomla\CMS\HTML\Registry(),true);
    require_once JPATH_ROOT.'/components/com_copymypage/src/Service/PaymentIntegrationContract.php';
    $other=new $driverClass($connectionOptions);$other->connect();
    $paidMail=[];
    $mailStyle=getenv('CMP_TEST_MAIL_STYLE');
    $mailStyle=$mailStyle===false ? null : $mailStyle;
    if ($mailStyle!==null && !in_array($mailStyle,['plaintext','html','both'],true)) {
        throw new RuntimeException('Invalid CMP_TEST_MAIL_STYLE.');
    }
    $pdfFiles=[];
    if ($mailStyle!==null) {
        $runtime=realpath('C:/wamp/copymypage-test-runtime/cli/tmp');
        if ($runtime===false || realpath(sys_get_temp_dir())!==$runtime) {
            throw new RuntimeException('Native PDF fixture requires isolated CLI temp.');
        }
        $pdfDirectory=$runtime.'/cmp189n-pdf-'.bin2hex(random_bytes(6));
        if (!mkdir($pdfDirectory)) { throw new RuntimeException('Cannot create private PDF directory.'); }
        register_shutdown_function(static function() use ($pdfDirectory):void {
            if (is_dir($pdfDirectory) && count(scandir($pdfDirectory))===2) { rmdir($pdfDirectory); }
        });
        $app->set('tmp_path',$pdfDirectory);
        $dispatcher->addListener('onDPCalendarAfterCreatePDFFile',static function($event) use (&$pdfFiles,$pdfDirectory):void {
            $file=method_exists($event,'getFileName') ? $event->getFileName() : $event->getArgument(1);
            verifyN189(realpath(dirname($file))===realpath($pdfDirectory),'Native PDF path incorrect.');
            $bytes=file_get_contents($file);
            verifyN189(is_string($bytes) && str_starts_with($bytes,'%PDF-') && str_contains(substr($bytes,-128),'%%EOF'),'Native PDF format incorrect.');
            $pdfFiles[$file]=hash('sha256',$bytes);
        });
    }
    $verifyPdfMime=static function(string $mime) use (&$pdfFiles,$mailStyle):void {
        if ($mailStyle===null) { return; }
        preg_match_all('~^JVBERi0[A-Za-z0-9+/=\r\n]+~m',$mime,$matches);
        $hashes=array_map(static fn(string $part):string=>hash('sha256',base64_decode($part,true)),$matches[0]);
        $expected=array_values($pdfFiles);
        sort($hashes); sort($expected);
        verifyN189(count($expected)===6 && $hashes===$expected,'MIME did not preserve all six real native PDFs.');
    };
    $verifyPdfCleanup=static function() use (&$pdfFiles,$mailStyle):void {
        if ($mailStyle===null) { return; }
        verifyN189(count($pdfFiles)===6 && count(array_filter(array_keys($pdfFiles),'is_file'))===0,'Native PDF attachment cleanup incomplete.');
    };
    [$mailFactory]=enableSimulatedMails621($paid ? static function(string $mime,string $recipient) use($other,&$paidMail,$verifyPdfMime,$mailStyle): bool {
        $verifyPdfMime($mime);
        $paidMail[]=[
            'recipient'=>$recipient,
            'activeBookings'=>(int)$other->setQuery('SELECT COUNT(*) FROM #__dpcalendar_bookings WHERE state=1 AND price=65')->loadResult(),
            'activeTickets'=>(int)$other->setQuery('SELECT COUNT(*) FROM #__dpcalendar_tickets WHERE state=1')->loadResult(),
            'ics'=>substr_count($mime,'Content-Type: text/calendar'),
        ];
        if ($mailStyle!==null) {
            $paidMail[array_key_last($paidMail)]+=['pdfs'=>substr_count($mime,'JVBERi0'),
                'plain'=>str_contains($mime,'SYNTHETIC_PLAIN_BODY'),'html'=>str_contains($mime,'SYNTHETIC_HTML_BODY')];
        }
        return true;
    } : null,$mailStyle);
    $app->loadIdentity($container->get(UserFactoryInterface::class)->loadUserById(190));
    $app->set('secret','isolated-synthetic-secret');
    $app->getInput()->set('option','com_copymypage');
    $app->getSession()->set('com_dpcalendar.booking_id',0);
    ComponentHelper::getParams('com_dpcalendar')->set('booking_send_mail_new',$mailStyle===null?0:2);
    if ($mailStyle!==null) { $app->getParams()->set('booking_send_mail_new',2); }
    ComponentHelper::getParams('com_dpcalendar')->set('component_notifications',
        $paid || $mailStyle!==null ? [] : [['action'=>'com_dpcalendar.booking.update','groups'=>[8]]]);
    ComponentHelper::getParams('com_dpcalendar')->set('event_form_terms',5);

    foreach(['Contact'=>'com_contact','Content'=>'com_content','Menus'=>'com_menus'] as $ns=>$name) {
        $loader->addPsr4('Joomla\\Component\\'.$ns.'\\Site\\',JPATH_SITE.'/components/'.$name.'/src');
        $loader->addPsr4('Joomla\\Component\\'.$ns.'\\Administrator\\',JPATH_ADMINISTRATOR.'/components/'.$name.'/src');
    }
    registerCheckoutComponent189('content','\\Joomla\\Component\\Content');
    $content=$app->bootComponent('com_content');
    $content->setMVCFactory(new LabLookupFactory($content->getMVCFactory(),'Article',new class {
        public function setState($key,$value): void {}
        public function getItem($id): object { return (object)['id'=>(int)$id,'title'=>'Synthetic fixture terms','modified'=>'2026-06-01 00:00:00','introtext'=>'Fixture','fulltext'=>'','catid'=>0,'language'=>'*']; }
    }));
    $calendar=new DigitalPeak\Component\DPCalendar\Administrator\Calendar\Calendar('1','Synthetic',$app->getIdentity());
    $calendar->setCanBook(true);
    $calendars=new ReflectionProperty(DigitalPeak\Component\DPCalendar\Administrator\Model\CalendarModel::class,'calendars');
    $calendars->setValue(null,[1=>$calendar]);
    $db->setQuery('DELETE FROM #__dpcalendar_tickets')->execute();
    $db->setQuery('DELETE FROM #__dpcalendar_bookings')->execute();
    $db->setQuery('DELETE FROM #__copymypage_ticket_cart_items WHERE event_id<>19003')->execute();
    $db->setQuery('DELETE FROM #__copymypage_event_seats WHERE event_id<>19003')->execute();

    $token=str_repeat('b',64);
    $expires=gmdate('Y-m-d H:i:s',time()+7200);
    $db->setQuery("UPDATE #__copymypage_ticket_carts SET booking_id=NULL,status=0,terms_snapshot='',terms_accepted_at=NULL,
        payment_provider='',native_payment_phase=0,token_hash=".$db->quote(hash('sha256',$token)).',expires_at='.$db->quote($expires).' WHERE id=19002')->execute();
    $value=$paid ? 13 : 0;
    $db->setQuery('UPDATE #__copymypage_ticket_cart_items SET unit_price='.$value)->execute();
    $db->setQuery('UPDATE #__copymypage_event_seats SET status=1,ticket_id=NULL')->execute();
    $price=(object)['prices0'=>(object)['label'=>'Synthetic ticket','value'=>$value,'capacity'=>10,'currency'=>'EUR']];
    $db->setQuery("UPDATE #__dpcalendar_events SET catid=1,access=1,state=1,terms=5,max_tickets=10,created='2026-01-01',
        booking_opening_date='2026-01-01',booking_closing_date='2027-12-01',prices=".$db->quote(json_encode($price,JSON_THROW_ON_ERROR)))->execute();
    $visible=$db->setQuery('SELECT * FROM #__dpcalendar_events WHERE id=19003')->loadObject();
    $visible->prices=$price;
    $dpc=$app->bootComponent('dpcalendar');
    $dpc->setMVCFactory(new LabLookupFactory($factory,'Events',new class($visible) {
        public function __construct(private readonly object $fixtureEvent) {}
        public function setState($key,$value): void {}
        public function getItems(): array { return [clone $this->fixtureEvent]; }
        public function getItem($id): object { return clone $this->fixtureEvent; }
    }));
    insertN189('modules',['title'=>'Synthetic tickets','module'=>'mod_copymypage_tickets','client_id'=>0,'published'=>1,
        'position'=>'tickets','params'=>'{"tickets_default_calendarIds":[1],"tickets_default_monthsAhead":24}']);
    insertN189('copymypage_ticket_customers',['cart_id'=>19002,'user_id'=>190,'first_name'=>'Synthetic','last_name'=>'Customer',
        'email'=>'synthetic@example.invalid','street'=>'Synthetic','house_number'=>'1','postcode'=>'12345','city'=>'Synthetic','country_code'=>'DE']);
    $app->getSession()->set('com_copymypage.ticket_cart_token',$token);
    $context=new TicketCartContextService($app,$db);
    $catalog=new TicketCatalogService($app,$db);
    $selection=new SeatSelectionService($db,$catalog,$context);
    $reservations=new TicketReservationService($db,$catalog,$context,$selection);
    $language=$app->getLanguage();
    $address=new AddressCatalogService($language,new CountryCodeResolver($language));
    $form=$container->get(FormFactoryInterface::class);
    $form->setDatabase($db);
    // Profile address persistence is outside the checkout path exercised here.
    $profile=(new ReflectionClass(Joomla\Component\CopyMyPage\Site\Service\ProfileAddressService::class))->newInstanceWithoutConstructor();
    $customers=new CustomerDataService($app,$db,$form,$profile,$address,$context,$selection);
    $review=new OrderReviewService($customers,$selection,$reservations);
    $integrity=new BookingIntegrityService($db);
    $attempts=new PaymentAttemptRepository($db,$integrity);
    $committedAtData=false;
    $smtp=new LabSmtp(static function($mime,$recipient) use($other,&$committedAtData,$verifyPdfMime,$mailStyle): bool {
        $verifyPdfMime($mime);
        $committedAtData=(int)$other->setQuery('SELECT COUNT(*) FROM #__dpcalendar_bookings WHERE state=1 AND price=0')->loadResult()===1
            && (int)$other->setQuery('SELECT COUNT(*) FROM #__copymypage_mail_outbox WHERE state='.$other->quote('sending'))->loadResult()===1
            && ($mailStyle===null
                ? $recipient==='synthetic-189@example.invalid' && str_contains($mime,'synthetic-ticket.pdf')
                : $recipient==='synthetic@example.invalid' && substr_count($mime,'JVBERi0')===6
                    && str_contains($mime,'SYNTHETIC_PLAIN_BODY')===($mailStyle!=='html')
                    && str_contains($mime,'SYNTHETIC_HTML_BODY')===($mailStyle!=='plaintext'));
        if ($mailStyle!==null) {
            echo 'PDF MIME: ',json_encode(['pdfs'=>substr_count($mime,'JVBERi0'),'plain'=>str_contains($mime,'SYNTHETIC_PLAIN_BODY'),'html'=>str_contains($mime,'SYNTHETIC_HTML_BODY')]),PHP_EOL;
        }
        return $committedAtData;
    });
    $outbox=new PaymentOutboxService($db,$app,$integrity,$attempts,$mailFactory,static function()use($smtp):Mail{
        $mailer=new Mail();$mailer->isSMTP();$mailer->setSMTPInstance($smtp);return $mailer;
    });
    $checkout=new OrderCheckoutService($app,$db,$review,$context,$catalog,new TicketSeatProjectionService($db),$integrity,
        $paid ? static fn() => throw new RuntimeException('Paid checkout must not resolve the outbox.') : static fn() => $outbox);
    $view=$review->getViewState();
    verifyN189(!$view['blocked'],'Fixture order review blocked. Ready seats='.(int)$selection->isCheckoutReady().
        ' active cart='.(int)($context->getActiveCart()!==null).' available events='.count($catalog->getUpcomingEvents()).
        ' valid customer='.(int)($customers->getReviewCustomerData()!==[]).' cart items='.count($reservations->getCartState()['items']??[]));
    $preview=$checkout->getViewState($view);
    verifyN189($preview['checkoutReady'] && $preview['paymentRequired']===$paid,
        'Checkout preview: '.json_encode($preview['checkoutIssues']));
    verifyN189(count($preview['terms'])===1 && $preview['currency']==='EUR'
        && (float)$preview['baseTotal']===$value*5.0,'Checkout preview terms, amount or currency mismatch.');
    $before=snapshotN189();
    $blocked=false;
    try { $checkout->checkout($preview['expectedRevision'],false,$paid?'paypal-73':'',$preview['checkoutSignature']); }
    catch (DomainException) { $blocked=true; }
    verifyN189($blocked && snapshotN189()===$before,'Unaccepted terms changed checkout state.');
    if ($paid) {
        $providers=array_column($preview['paymentProviders'],null,'id');
        verifyN189(isset($providers['paypal-73']) && (float)$providers['paypal-73']['total']===65.0,
            'Original PayPal provider or final price missing.');
        $result=$checkout->checkout($preview['expectedRevision'],true,'paypal-73',$preview['checkoutSignature']);
        verifyN189($result['paymentRequired'] && $result['bookingId']>0 && $integrity->inspect($result['bookingId'])['valid']
            && str_contains($result['url'],'layout=pay'),'Native checkout did not produce the native pay route.');
        verifyN189((int)$db->setQuery('SELECT state FROM #__dpcalendar_bookings')->loadResult()===3
            && $attempts->getForBooking($result['bookingId'])===null && $provider->creates===0,
            'Checkout did not leave the native payment to its original plugin.');
        $booking=checkoutStart189($dispatcher,$result['bookingId']);
        verifyN189($provider->creates===1 && $booking->transaction_id==='SYNTHETICORDER189'
            && $integrity->inspect($result['bookingId'])['valid'],'Original PayPal did not start the committed checkout.');
        $system=new Joomla\Plugin\System\CopyMyPage\Extension\CopyMyPage(['name'=>'copymypage','type'=>'system']);
        $system->setApplication($app);
        $dispatcher->addListener('onDPCalendarBeforeSendMail',[$system,'attachPaidBookingCalendar']);
        ComponentHelper::getParams('com_dpcalendar')->set('booking_include_ics',1);
        $app->getParams()->set('booking_include_ics',1);
        checkoutCallback189($dispatcher,$booking,['PayerID'=>'SYNTHETIC']);
        verifyN189($provider->captures===1 && $integrity->inspect($result['bookingId'])['valid'],
            'The native return did not preserve the checked-out booking.');
        $expectedMail=['recipient'=>'synthetic@example.invalid','activeBookings'=>1,'activeTickets'=>5,'ics'=>1];
        if ($mailStyle!==null) { $expectedMail+=['pdfs'=>6,'plain'=>$mailStyle!=='html','html'=>$mailStyle!=='plaintext']; }
        verifyN189($paidMail===[$expectedMail],
            'Expected one native paid mail with a calendar and committed booking/tickets: '.json_encode($paidMail));
        $verifyPdfCleanup();
        finishCallbackN189($container->get(Joomla\Component\CopyMyPage\Site\Service\NativeReservationService::class),$result['bookingId']);
        if ($mailStyle!==null) { echo 'PDF MIME: ',json_encode($paidMail),PHP_EOL; }
        $other->disconnect();
        echo 'RESULT complete native paid checkout: ',$GLOBALS['assertionsN189']," assertions; external calls: 0\n";
        return;
    }
    $result=$checkout->checkout($preview['expectedRevision'],true,'',$preview['checkoutSignature']);
    verifyN189(!$result['paymentRequired'] && $result['bookingId']>0 && $integrity->inspect($result['bookingId'])['valid'] &&
        $attempts->getForBooking($result['bookingId'])===null,'Complete free checkout persisted an eligible original native booking with no payment');
    $verifyPdfCleanup();
    verifyN189($committedAtData && $mailFactory->directSends===0,'Free order emitted only the simulated post-commit mail');
    $other->disconnect();
    echo "PASS complete free OrderCheckoutService entry, cart conversion, native tickets and post-commit " . ($mailStyle===null ? "group mail\n" : "customer mail with actual native PDFs\n");
    echo 'RESULT complete free checkout: ',$GLOBALS['assertionsN189'],' assertions',PHP_EOL;
}
