<?php
declare(strict_types=1);

/** Read-only comparison of the three qualified DPCalendar source trees. */
use Joomla\Component\CopyMyPage\Site\Service\IntegrationSourceProfiles as Profiles;

if (PHP_SAPI!=='cli') { exit(2); }
$options=getopt('', ['dp10:', 'dp110:', 'dp111:', 'previous-catalog:']);
$testRoot=str_replace('\\','/', (string)realpath('C:/wamp/www/joomla6_test'));
$roots=[];
foreach (['10.12.4'=>'dp10','11.0.0'=>'dp110','11.1.0'=>'dp111'] as $version=>$option) {
    $root=str_replace('\\','/', (string)realpath($options[$option] ?? ''));
    if ($testRoot!=='C:/wamp/www/joomla6_test' || ($root!==$testRoot && !str_starts_with($root,$testRoot.'/tmp/'))) {
        throw new RuntimeException('Expected an isolated manufacturer source tree: '.$option);
    }
    $roots[$version]=$root;
}
$candidate=$roots['11.1.0'];
require $candidate.'/components/com_copymypage/src/Service/IntegrationSourceProfiles.php';
$registry=Profiles::SITE_CATALOG;
foreach ($roots as $version=>$root) {
    if (Profiles::manifestVersion($root,'administrator/components/com_dpcalendar/dpcalendar.xml')!==$version) {
        throw new RuntimeException('Unexpected manufacturer manifest: '.$version);
    }
}
$data=Profiles::read($candidate,$registry);
$catalog=Profiles::catalog($registry,$data);
$document=json_decode($data,true,flags:JSON_THROW_ON_ERROR);
$count=0;
$check=static function(bool $ok,string $label) use (&$count):void {
    if (!$ok) { throw new RuntimeException($label); }
    ++$count;
    echo 'PASS ',$label,PHP_EOL;
};
if (isset($options['previous-catalog'])) {
    $previous=json_decode(file_get_contents($options['previous-catalog']),true,flags:JSON_THROW_ON_ERROR);
    foreach ($document['contracts'] as $group=>$tuples) {
        unset($tuples['11.1.0']);
        $check($tuples===$previous['contracts'][$group],$group.' old profiles unchanged');
    }
}
foreach ($catalog as $group=>$tuples) {
    if (!isset($tuples['11.1.0'])) { continue; }
    foreach ($roots as $actual=>$root) {
        if (!isset($tuples[$actual])) { continue; }
        foreach ($roots as $expected=>$_) {
            if (!isset($tuples[$expected])) { continue; }
            $issue=Profiles::inspect($root,$registry,$group,$candidate,true,$expected)['issue'];
            $identical=$tuples[$actual]===$tuples[$expected];
            $check($identical ? $issue===null : ($issue['invariant']??null)==='source_profile_unknown_or_mixed',
                $group.' source '.$actual.' profile '.$expected.($identical?' identical tuple accepted':' distinct tuple rejected'));
        }
    }
    $check(Profiles::inspect($candidate,$registry,$group,$candidate,true,'12.0.0')['issue']['invariant']==='source_profile_version_unqualified',
        $group.' unknown version rejected');
    $missing=$document;
    unset($missing['contracts'][$group]['11.1.0']);
    $blocked=false;
    try { Profiles::catalog($registry,json_encode($missing,JSON_THROW_ON_ERROR)); }
    catch (UnexpectedValueException $error) { $blocked=str_contains($error->getMessage(),'required_entry_missing:11.1.0'); }
    $check($blocked,$group.' missing version rejected');
}
$check(Profiles::inspect($candidate,$registry,'booking_mail',$candidate,true)['issue']['invariant']==='source_profile_unknown_or_mixed',
    'Historical booking mail remains rejected');
echo 'RESULT profile regression: ',$count,' assertions',PHP_EOL;
