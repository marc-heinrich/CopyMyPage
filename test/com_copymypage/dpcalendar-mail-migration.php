<?php
declare(strict_types=1);
/** Execute the real 11.1.0 installer update method against synthetic mail templates. */
if(PHP_SAPI!=='cli'||ini_get('allow_url_fopen'))exit(2);
foreach(['curl_exec','curl_multi_exec','fsockopen','pfsockopen','stream_socket_client','mail'] as $function) {
    if(function_exists($function))exit(2);
}
$test='C:/wamp/www/joomla6_test';
$options=getopt('', ['driver:', 'old-root:', 'target-root:']);
$old=str_replace('\\','/',(string)realpath($options['old-root']??''));
$target=str_replace('\\','/',(string)realpath($options['target-root']??$test));
if(realpath($test)!==str_replace('/','\\',$test)||!str_starts_with($old,$test.'/tmp/')||
    ($target!==$test && !str_starts_with($target,$test.'/tmp/')))exit(3);
$version=simplexml_load_file($old.'/administrator/components/com_dpcalendar/dpcalendar.xml',SimpleXMLElement::class,LIBXML_NONET);
$targetVersion=simplexml_load_file($target.'/administrator/components/com_dpcalendar/dpcalendar.xml',SimpleXMLElement::class,LIBXML_NONET);
if(!in_array((string)$version->version,['10.12.4','11.0.0'],true)||(string)$targetVersion->version!=='11.1.0')throw new RuntimeException('Unexpected migration manifests');
define('_JEXEC',1);define('JPATH_BASE',$old);require JPATH_BASE.'/includes/defines.php';
$loader=require JPATH_LIBRARIES.'/vendor/autoload.php';$loader->addPsr4('Joomla\\CMS\\',JPATH_LIBRARIES.'/src');
require $test.'/configuration.php';$cfg=new JConfig();
if($cfg->db!=='joomla_db_test'||$cfg->host!=='localhost'||!preg_match('/^[a-zA-Z0-9_]+_$/D',$cfg->dbprefix))exit(4);
$driver=$options['driver']??'';$class=match($driver){'mysqli'=>Joomla\Database\Mysqli\MysqliDriver::class,'mysql'=>Joomla\Database\Mysql\MysqlDriver::class,default=>throw new RuntimeException('driver')};
$prefix='cmp111m_'.bin2hex(random_bytes(6)).'_';$db=new $class(['host'=>$cfg->host,'user'=>$cfg->user,'password'=>$cfg->password,'database'=>$cfg->db,'prefix'=>$prefix,'utf8mb4'=>true]);$db->connect();
foreach($db->setQuery('SHOW GRANTS')->loadColumn() as $grant)if(!preg_match('/^GRANT (?:USAGE ON \*\.\*|ALL PRIVILEGES ON `joomla_db_test`\.\*) TO `[^`]+`@`localhost`$/iD',$grant))exit(5);
$rows=[
 ['com_dpcalendar.booking.user.new','com_dpcalendar','','','COM_DPCALENDAR_NOTIFICATION_EVENT_BOOK_USER_BODY','COM_DPCALENDAR_NOTIFICATION_EVENT_BOOK_USER_BODY_PLAIN'],
 ['plg_task_dpcalendar.booking.reminder.unpaid','plg_task_dpcalendar','','','PLG_TASK_DPCALENDAR_TASK_BOOKING_UNPAID_REMINDERS_MAIL_MESSAGE_CONTENT','PLG_TASK_DPCALENDAR_TASK_BOOKING_UNPAID_REMINDERS_MAIL_MESSAGE_CONTENT_PLAIN'],
 ['test.custom.html','com_dpcalendar','','','<p>Custom html</p>',''],
 ['test.custom.plain','com_dpcalendar','','Custom plain','COM_DPCALENDAR_BODY','Custom plain'],
 ['test.localized','com_dpcalendar','de-DE','','COM_DPCALENDAR_BODY',''],
 ['test.other','com_other','','','COM_OTHER_BODY',''],
 ['test.placeholder','com_dpcalendar','','','{{{body}}}',''],
];
$check=0;$created=false;
try {
 $db->setQuery('CREATE TABLE '.$db->quoteName($prefix.'mail_templates').' LIKE '.$db->quoteName($cfg->dbprefix.'mail_templates'))->execute();$created=true;
 foreach($rows as [$id,$extension,$lang,$body,$html,$expect]){$row=(object)['template_id'=>$id,'extension'=>$extension,'language'=>$lang,'subject'=>'Synthetic','body'=>$body,'htmlbody'=>$html,'attachments'=>'','params'=>''];$db->insertObject('#__mail_templates',$row);}
 $original=$db->setQuery('SELECT * FROM #__mail_templates ORDER BY template_id')->loadAssocList('template_id');
 $script=$target.'/administrator/components/com_dpcalendar/script.php';
 echo 'SOURCE ',$script,' SHA-256 ',hash_file('sha256',$script),PHP_EOL;
 require $script;$installer=new Com_DPCalendarInstallerScript();$installer->setDatabase($db);
 $installer->update();
 $after=$db->setQuery('SELECT * FROM #__mail_templates ORDER BY template_id')->loadAssocList('template_id');
 foreach($rows as [$id,$extension,$lang,$body,$html,$expect]){ $expected=$original[$id];$expected['body']=$expect;if($after[$id]!==$expected)throw new RuntimeException('Unexpected row migration: '.$id);++$check;}
 $installer->update();if($db->setQuery('SELECT * FROM #__mail_templates ORDER BY template_id')->loadAssocList('template_id')!==$after)throw new RuntimeException('Migration retry changed rows');++$check;
 echo 'RESULT actual DPCalendar 11.1.0 installer update method (old manifest '.(string)$version->version.'): '.$check.' assertions; driver='.$driver.'; synthetic mail templates only',PHP_EOL;
}finally{if($created)$db->setQuery('DROP TABLE '.$db->quoteName($prefix.'mail_templates'))->execute();$db->disconnect();}
