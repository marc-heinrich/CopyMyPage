<?php
declare(strict_types=1);

use Joomla\Component\CopyMyPage\Site\Service\IntegrationSourceProfiles as Sources;

if (PHP_SAPI !== 'cli') {
    exit(2);
}
$args = getopt('', ['site:', 'private:']);
$site = realpath($args['site'] ?? '__missing__');
$private = realpath($args['private'] ?? '__missing__');
$tmp = realpath(sys_get_temp_dir());
$inLab = static fn(string|false $path): bool => $path !== false
    && str_starts_with(strtolower(str_replace('\\', '/', $path) . '/'), 'c:/wamp/www/joomla6_test/');
if (!$inLab($site) || !$inLab($private) || !$inLab($tmp)) {
    throw new RuntimeException('Use validated lab paths.');
}
require $private.'/IntegrationSourceProfiles.php';
$siteGeneration = Sources::integrity($site);
$runnerGeneration = Sources::integrity($private, true);
if ($siteGeneration['sha256'] !== $runnerGeneration['site_sha256']) {
    throw new RuntimeException('Generation mismatch.');
}
$buildRoot = dirname(__DIR__, 2);
$packages = [
    'com_copymypage' => [
        'manifest'=>'copymypage.xml',
        'prefixes'=>[
            'components/com_copymypage/'=>'site/',
            'administrator/components/com_copymypage/'=>'admin/',
        ],
    ],
    'plg_system_copymypage' => [
        'manifest'=>'copymypage.xml',
        'prefixes'=>['plugins/system/copymypage/'=>''],
    ],
    'plg_task_copymypage' => [
        'manifest'=>'copymypage.xml',
        'prefixes'=>['plugins/task/copymypage/'=>''],
    ],
    'plg_dpcalendarpay_copymypagepaypal' => [
        'manifest'=>'copymypagepaypal.xml',
        'prefixes'=>['plugins/dpcalendarpay/copymypagepaypal/'=>''],
    ],
];
$bundle = simplexml_load_file($buildRoot.'/pkg_copymypage/pkg_copymypage.xml', SimpleXMLElement::class, LIBXML_NONET);
if ($bundle === false) {
    throw new RuntimeException('Invalid package XML.');
}
$subpackages = array_map('strval', iterator_to_array($bundle->files->children(), false));
$pending = [...Sources::SITE_FILES, Sources::SITE_CATALOG, Sources::SITE_INTEGRITY];
$scratch = $tmp.'/cmp-package-'.bin2hex(random_bytes(6));
if (!mkdir($scratch,0700)) {
    throw new RuntimeException('Could not create fresh package fixture directory.');
}
try {
    foreach ($packages as $package => $spec) {
        $manifestPath = "$buildRoot/src/$package/{$spec['manifest']}";
        $xml = simplexml_load_file($manifestPath, SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false || !in_array("$package.zip", $subpackages, true)) {
            throw new RuntimeException("Invalid package declaration for $package.");
        }
        $zip = new ZipArchive();
        $archive = "$scratch/$package.zip";
        if ($zip->open($archive,ZipArchive::CREATE|ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Temporary ZIP creation failed.');
        }
        $expected = [$spec['manifest']=>hash_file('sha256',$manifestPath)];
        $zip->addFile($manifestPath,$spec['manifest']);
        foreach ($pending as $index => $path) {
            foreach ($spec['prefixes'] as $prefix => $sourceFolder) {
                if (!str_starts_with($path,$prefix)) {
                    continue;
                }
                $tail = substr($path,strlen($prefix));
                $member = $sourceFolder.$tail;
                $files = $sourceFolder === 'admin/' ? $xml->administration->files : $xml->files;
                $folders = array_map('strval', iterator_to_array($files->folder,false));
                // PluginAdapter::setupInstallPaths copies the declared script separately.
                $installable = (string) $files['folder'] === rtrim($sourceFolder,'/')
                    && (in_array(explode('/',$tail,2)[0],$folders,true) || (string) $xml->scriptfile === $tail);
                if (!$installable || !$zip->addFile("$site/$path",$member)) {
                    throw new RuntimeException("Manifest does not deliver $path.");
                }
                $expected[$member] = hash_file('sha256',"$site/$path");
                unset($pending[$index]);
            }
        }
        if (!$zip->close() || $zip->open($archive,ZipArchive::RDONLY) !== true || $zip->numFiles !== count($expected)) {
            throw new RuntimeException('Temporary ZIP verification failed.');
        }
        foreach ($expected as $member => $digest) {
            $bytes = $zip->getFromName($member);
            if ($bytes === false || hash('sha256',$bytes) !== $digest) {
                throw new RuntimeException("Wrong archive bytes for $member.");
            }
        }
        $zip->close();
        echo "$package ",count($expected)-1," candidate files mapped and verified\n";
    }
    if ($pending || !is_file($private.'/source-profiles.json')) {
        throw new RuntimeException('Unmapped application file or missing private source catalog.');
    }
    Sources::catalog('source-profiles.json', file_get_contents($private.'/source-profiles.json'));
    echo "PASS four Joomla manifest mappings, exact temporary archive contents and private source catalog\n";
} finally {
    foreach (glob($scratch.'/*.zip') ?: [] as $archive) {
        unlink($archive);
    }
    rmdir($scratch);
}
