<?php
declare(strict_types=1);

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Router\Router;
use Joomla\Component\CopyMyPage\Site\Service\OrderCheckoutService;

if (PHP_SAPI !== 'cli' || ini_get('allow_url_fopen')) {
    exit(2);
}
foreach (['mail', 'curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'socket_connect'] as $transport) {
    if (function_exists($transport)) {
        throw new RuntimeException('Unexpected enabled transport: ' . $transport);
    }
}

$canonical = static fn(string $path): string => strtolower(str_replace('\\', '/', realpath($path) ?: ''));
$test = 'c:/wamp/www/joomla6_test';
$runtime = 'c:/wamp/copymypage-test-runtime/cli';
$root = realpath($argv[1] ?? '');
$mode = $argv[2] ?? '';
$articleId = filter_var($argv[3] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$root || !str_starts_with($canonical($root), $test . '/tmp/') || !in_array($mode, ['sef', 'nonsef'], true)
    || $articleId === false || $canonical(sys_get_temp_dir()) !== $runtime . '/tmp'
    || $canonical(dirname((string) ini_get('error_log'))) !== $runtime . '/log'
    || $canonical((string) ini_get('session.save_path')) !== $runtime . '/session') {
    throw new RuntimeException('Expected an isolated TEST clone, routing mode and synthetic AGB article ID.');
}

require $root . '/configuration.php';
$config = new JConfig();
if ($config->host !== 'localhost' || $config->db !== 'joomla_db_test'
    || !preg_match('/^cmp[A-Za-z0-9_]+_$/D', $config->dbprefix)
    || $canonical($config->tmp_path) !== $canonical($root) . '/tmp'
    || $canonical($config->log_path) !== $canonical($root) . '/administrator/logs'
    || $config->mailonline || !empty($config->ftp_enable) || !empty($config->proxy_enable)) {
    throw new RuntimeException('Expected the dedicated synthetic database and isolated Joomla paths.');
}

$_SERVER['HTTP_HOST'] = '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';

define('_JEXEC', 1);
define('JOOMLA_MINIMUM_PHP', '8.3.0');
define('JPATH_BASE', $root);
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';

$container = Factory::getContainer();
$container->alias('session.web', 'session.web.site')
    ->alias('session', 'session.web.site')
    ->alias('JSession', 'session.web.site')
    ->alias(Joomla\CMS\Session\Session::class, 'session.web.site')
    ->alias(Joomla\Session\Session::class, 'session.web.site')
    ->alias(Joomla\Session\SessionInterface::class, 'session.web.site');
foreach (['sef', 'sef_rewrite', 'sef_suffix'] as $setting) {
    $container->get('config')->set($setting, (int) ($mode === 'sef'));
}
$app = $container->get(SiteApplication::class);
Factory::$application = $app;
$app->createExtensionNamespaceMap();
$app->loadIdentity(new Joomla\CMS\User\User());
$app->loadLanguage(Language::getInstance('en-GB'));

$assertions = 0;
$check = static function (bool $passed, string $test) use (&$assertions): void {
    if (!$passed) {
        throw new RuntimeException($test);
    }
    $assertions++;
};

// Use the installed read-only article resolver without opening a cart or calling checkout.
$serviceClass = new ReflectionClass(OrderCheckoutService::class);
$checkout = $serviceClass->newInstanceWithoutConstructor();
$serviceClass->getProperty('app')->setValue($checkout, $app);
$result = $serviceClass->getMethod('loadTerms')->invoke($checkout, [
    (object) ['id' => 71, 'terms' => $articleId],
    (object) ['id' => 72, 'terms' => $articleId],
]);
$check($result['complete'] && count($result['terms']) === 1, 'Shared synthetic terms must resolve to one article.');
$term = $result['terms'][0];
$snapshot = $result['snapshots'][0];
$check($term['id'] === $articleId && $snapshot['eventIds'] === [71, 72], 'Article ID and event association must survive URL construction.');
$check($term['hash'] === $snapshot['hash'] && $snapshot['content']['fulltext'] !== '', 'Terms snapshot must contain the full article and its matching hash.');
$check(!str_contains($term['url'], '&amp;') && parse_url($term['url'], PHP_URL_SCHEME) === null, 'AGB resolver must return a raw relative URL.');
parse_str((string) parse_url($term['url'], PHP_URL_QUERY), $query);
if ($mode === 'nonsef') {
    $check(($query['option'] ?? '') === 'com_content' && ($query['view'] ?? '') === 'article'
        && (int) ($query['id'] ?? 0) === $articleId, 'Non-SEF AGB query must dispatch the article.');
} else {
    $check(str_ends_with((string) parse_url($term['url'], PHP_URL_PATH), '.html'), 'SEF fixture must build the expected article path.');
}

$renderBasket = static function (string $file, string $url): string {
    $displayData = ['order' => (object) [], 'checkoutUrl' => $url];
    ob_start();
    try {
        include $file;
        $markup = (string) ob_get_contents();
    } finally {
        ob_end_clean();
    }
    $doc = new DOMDocument();
    $doc->loadHTML('<!doctype html><meta charset="utf-8">' . $markup, LIBXML_NOERROR | LIBXML_NOWARNING);
    $lookup = new DOMXPath($doc);
    return $lookup->query('//a[@target="_top"]/@href')->item(0)?->nodeValue ?? '';
};

$routeCache = new ReflectionProperty(Route::class, '_router');
$original = $routeCache->getValue();
$routeCache->setValue(null, ['site' => new class extends Router {
    public function build($url)
    {
        throw new RuntimeException('Synthetic routing failure.');
    }
}]);
try {
    // J2Commerce can return the raw route as its own fallback. The layout must still render it.
    $layout = $root . '/templates/copymypage/html/layouts/copymypage/basket/totals.php';
    $fallback = 'index.php?option=com_j2commerce&view=checkout&checkout_context=synthetic';
    $external = 'https://example.invalid/checkout?x=1&y=2';
    $check($renderBasket($layout, $fallback) === $fallback, 'Basket must retain the vendor fallback when Joomla routing fails.');
    $check($renderBasket($layout, $external) === $external, 'Basket must preserve the supplied absolute URL.');
} finally {
    $routeCache->setValue(null, $original);
}

echo 'RESULT routing regression: ', $assertions, ' assertions (', $mode, ')', PHP_EOL;
