<?php
// Keeps links, redirects, forms, static files, and cookies under a reverse-proxy prefix
// such as code-server's /proxy/3000/ path.
require_once __DIR__ . '/env.php';
if (function_exists('voidLoadEnv')) {
voidLoadEnv(dirname(__DIR__) . '/.env');
}

if (!function_exists('voidProxyNormalizePrefix')) {
function voidProxyNormalizePrefix($prefix) {
if (!is_string($prefix)) {
return '';
}
$prefix = trim($prefix);
if ($prefix === '' || $prefix === '/') {
return '';
}
if (preg_match('~^https?://~i', $prefix)) {
$parts = parse_url($prefix);
$prefix = isset($parts['path']) ? $parts['path'] : '';
}
$prefix = '/' . ltrim($prefix, '/');
$prefix = rtrim($prefix, '/');
if ($prefix === '' || $prefix === '/') {
return '';
}
if (strpos($prefix, '..') !== false || strpos($prefix, '//') !== false) {
return '';
}
if (!preg_match('#^/[A-Za-z0-9._~/-]+$#', $prefix)) {
return '';
}
return $prefix;
}
}

if (!function_exists('voidProxyExtractPrefixFromPath')) {
function voidProxyExtractPrefixFromPath($path) {
if (!is_string($path) || $path === '') {
return '';
}
if (preg_match('~^((?:/[^/?#]+)*/(?:abs)?proxy/[0-9]+)(?=/|$|\?)~i', $path, $matches)) {
return voidProxyNormalizePrefix($matches[1]);
}
return '';
}
}

if (!function_exists('voidProxyIsPrivateHost')) {
function voidProxyIsPrivateHost($host) {
return (bool)preg_match('/^(localhost|0\.|127\.|10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.|\[?::1\]?)/i', (string)$host);
}
}

if (!function_exists('voidProxyPublicHost')) {
function voidProxyPublicHost() {
$forwardedHost = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_HOST'] ?? '')[0]);
$host = $forwardedHost !== '' ? $forwardedHost : ($_SERVER['HTTP_HOST'] ?? '');
$referer = $_SERVER['HTTP_REFERER'] ?? '';
if ($referer !== '' && preg_match('~^https?://~i', $referer)) {
$refererParts = parse_url($referer);
if (!empty($refererParts['host']) && ($host === '' || voidProxyIsPrivateHost($host))) {
$host = $refererParts['host'] . (isset($refererParts['port']) ? ':' . $refererParts['port'] : '');
}
}
if ($host === '' || !preg_match('~^[A-Za-z0-9.\-:\[\]]+$~', $host)) {
$host = 'localhost';
}
return $host;
}
}

if (!function_exists('voidProxyPublicOrigin')) {
function voidProxyPublicOrigin() {
$scheme = 'http';
$proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
if ($proto !== '') {
$proto = strtolower(trim(explode(',', $proto)[0]));
if ($proto === 'https') {
$scheme = 'https';
}
} elseif ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on')) {
$scheme = 'https';
}
$referer = $_SERVER['HTTP_REFERER'] ?? '';
if ($referer !== '' && preg_match('~^https?://~i', $referer)) {
$refererParts = parse_url($referer);
if (!empty($refererParts['host']) && voidProxyIsPrivateHost($_SERVER['HTTP_HOST'] ?? '')) {
if (!empty($refererParts['scheme'])) {
$scheme = $refererParts['scheme'];
}
}
}
return $scheme . '://' . voidProxyPublicHost();
}
}

if (!function_exists('voidProxyState')) {
function voidProxyState() {
static $state = null;
if ($state !== null) {
return $state;
}
$state = ['prefix' => '', 'source' => '', 'stripped' => false];
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$originalPath = parse_url($requestUri, PHP_URL_PATH);
if (!is_string($originalPath) || $originalPath === '') {
$originalPath = '/';
}
$uriPrefix = voidProxyExtractPrefixFromPath($originalPath);
$prefix = '';
$source = '';

$envPrefix = getenv('VOID_PROXY_PREFIX');
if ($envPrefix === false || $envPrefix === '') {
$envPrefix = getenv('VOID_BASE_PATH');
}
if ($envPrefix !== false && $envPrefix !== '') {
$normalized = voidProxyNormalizePrefix($envPrefix);
if ($normalized !== '') {
$prefix = $normalized;
$source = 'env';
}
}
if ($prefix === '') {
$headerPrefix = $_SERVER['HTTP_X_FORWARDED_PREFIX'] ?? '';
if ($headerPrefix !== '') {
$headerPrefix = trim(explode(',', $headerPrefix)[0]);
$normalized = voidProxyNormalizePrefix($headerPrefix);
if ($normalized !== '') {
$prefix = $normalized;
$source = 'header';
}
}
}
if ($prefix === '' && $uriPrefix !== '') {
$prefix = $uriPrefix;
$source = 'uri';
}
if ($prefix === '' && !empty($_SERVER['HTTP_REFERER'])) {
$refererPath = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);
$refererPrefix = voidProxyExtractPrefixFromPath(is_string($refererPath) ? $refererPath : '');
if ($refererPrefix !== '') {
$prefix = $refererPrefix;
$source = 'referer';
}
}
if ($prefix === '' && isset($_COOKIE['void_proxy_prefix'])) {
$cookiePrefix = voidProxyNormalizePrefix($_COOKIE['void_proxy_prefix']);
if ($cookiePrefix !== '') {
$prefix = $cookiePrefix;
$source = 'cookie';
}
}

if ($uriPrefix !== '') {
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$queryPos = strpos($uri, '?');
$uriPath = $queryPos === false ? $uri : substr($uri, 0, $queryPos);
$query = $queryPos === false ? '' : substr($uri, $queryPos);
if (stripos($uriPath, $uriPrefix) === 0) {
$newPath = substr($uriPath, strlen($uriPrefix));
if ($newPath === '') {
$newPath = '/';
} elseif ($newPath[0] !== '/') {
$newPath = '/' . $newPath;
}
$_SERVER['REQUEST_URI'] = $newPath . $query;
$state['stripped'] = true;
}
}

$state['prefix'] = $prefix;
$state['source'] = $source;

if ($prefix !== '' && (!isset($_COOKIE['void_proxy_prefix']) || $_COOKIE['void_proxy_prefix'] !== $prefix) && !headers_sent()) {
setcookie('void_proxy_prefix', $prefix, time() + 31536000, $prefix);
}

return $state;
}
}

if (!function_exists('voidProxyPrefix')) {
function voidProxyPrefix() {
$state = voidProxyState();
return $state['prefix'];
}
}

if (!function_exists('voidProxySource')) {
function voidProxySource() {
$state = voidProxyState();
return $state['source'];
}
}

if (!function_exists('voidProxyCookiePath')) {
function voidProxyCookiePath() {
$prefix = voidProxyPrefix();
return $prefix === '' ? '/' : $prefix;
}
}

if (!function_exists('voidProxyPrefixValue')) {
function voidProxyPrefixValue($value) {
$prefix = voidProxyPrefix();
if ($prefix === '' || !is_string($value) || $value === '' || $value[0] !== '/') {
return $value;
}
if (isset($value[1]) && ($value[1] === '/' || $value[1] === '\\')) {
return $value;
}
if ($value === $prefix || strpos($value, $prefix . '/') === 0 || strpos($value, $prefix . '?') === 0 || strpos($value, $prefix . '#') === 0) {
return $value;
}
return $prefix . $value;
}
}

if (!function_exists('voidProxyRewriteLocation')) {
function voidProxyRewriteLocation($location) {
if (!is_string($location) || $location === '' || $location[0] === '#') {
return $location;
}
if (voidProxyPrefix() === '' && getenv('VOID_LOCAL_DEV') !== '1') {
return $location;
}
$isAbsolute = (bool)preg_match('~^https?://~i', $location);
$isProtocolRelative = substr($location, 0, 2) === '//';
if ($isAbsolute || $isProtocolRelative) {
$parts = parse_url($location);
if ($parts === false) {
return $location;
}
$host = strtolower($parts['host'] ?? '');
$isVoid = ($host === 'voidrev.us' || substr($host, -11) === '.voidrev.us');
$publicHost = strtolower(voidProxyPublicHost());
$locationHost = $host . (isset($parts['port']) ? ':' . $parts['port'] : '');
$isLocalHost = ($locationHost === $publicHost || $host === strtolower(explode(':', $publicHost)[0]));
if ($prefix = voidProxyPrefix()) {
if (!$isVoid && !$isLocalHost) {
return $location;
}
if ($isLocalHost && !$isVoid && strpos(($parts['path'] ?? '/'), $prefix . '/') === 0) {
return $location;
}
} else {
if (!$isVoid) {
return $location;
}
}
$path = isset($parts['path']) && $parts['path'] !== '' ? $parts['path'] : '/';
$location = $path . (isset($parts['query']) ? '?' . $parts['query'] : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
} elseif ($location[0] !== '/') {
return $location;
}

$prefix = voidProxyPrefix();
if ($prefix === '') {
return $location;
}
$path = $location;
if ($path === $prefix) {
$path = '/';
} elseif (strpos($path, $prefix . '/') === 0) {
$path = substr($path, strlen($prefix));
} elseif (strpos($path, $prefix . '?') === 0 || strpos($path, $prefix . '#') === 0) {
$path = '/' . substr($path, strlen($prefix));
}
if ($path === '' || $path[0] !== '/') {
$path = '/' . ltrim($path, '/');
}
$prefixed = $prefix . $path;
$source = voidProxySource();
if ($source === 'uri' || $source === 'header' || $source === 'env') {
return $prefixed;
}
return voidProxyPublicOrigin() . $prefixed;
}
}

if (!function_exists('voidProxyRewriteHeaders')) {
function voidProxyRewriteHeaders() {
foreach (headers_list() as $header) {
if (stripos($header, 'Location:') === 0) {
$location = trim(substr($header, 9));
$rewritten = voidProxyRewriteLocation($location);
if ($rewritten !== $location) {
header('Location: ' . $rewritten, true);
}
}
}
}
}

if (!function_exists('voidProxyRewriteText')) {
function voidProxyRewriteText($buffer, $prefix, $isHtml = false, $isJs = false, $isCss = false) {
if (!is_string($buffer) || $buffer === '') {
return $buffer;
}
if ($prefix === '' && getenv('VOID_LOCAL_DEV') !== '1') {
return $buffer;
}

// Replace the old public domain with the local prefix (or root-relative paths).
$buffer = preg_replace_callback('~(?:https?:)?//(?:[a-z0-9-]+\.)*voidrev\.us(?::[0-9]+)?([^\s"\'<>)]*)~i', function ($matches) use ($prefix) {
$rest = isset($matches[1]) ? $matches[1] : '';
if ($rest === '' || $rest[0] === '?' || $rest[0] === '#') {
$rest = '/' . $rest;
} elseif ($rest[0] !== '/') {
$rest = '/' . ltrim($rest, '/');
}
if ($prefix === '' && $rest === '/') {
return '/';
}
if ($prefix !== '' && $rest === '/') {
return $prefix;
}
return $prefix . $rest;
}, $buffer);

if ($prefix === '') {
return $buffer;
}

if (!$isJs) {
$cssUrlPattern = '~url\(\s*(["\']?)(/(?!/)[^)\'"]*)\1\s*\)~i';
$buffer = preg_replace_callback($cssUrlPattern, function ($matches) {
return 'url(' . $matches[1] . voidProxyPrefixValue($matches[2]) . $matches[1] . ')';
}, $buffer);
}

// Do not rewrite strings that are path parts of a larger URL or regex literals.
$quotedPattern = '~(?<!\+)(?<!\+\s)(?<!\+\s\s)(?<!\+=)(?<![\\\\/])(["\'])(/(?!/)[^"\'<>\r\n]*?)\1~';
$buffer = preg_replace_callback($quotedPattern, function ($matches) {
return $matches[1] . voidProxyPrefixValue($matches[2]) . $matches[1];
}, $buffer);

if (!$isJs) {
$templatePattern = '~(`)(/(?!/)[^`<>\r\n]*?)`~';
$buffer = preg_replace_callback($templatePattern, function ($matches) {
return '`' . voidProxyPrefixValue($matches[2]) . '`';
}, $buffer);
}

if ($isHtml) {
$buffer = preg_replace_callback('~(\bsrcset\s*=\s*)(["\'])(.*?)\2~is', function ($matches) {
$items = explode(',', $matches[3]);
foreach ($items as $index => $item) {
$item = trim($item);
if ($item === '') {
continue;
}
$pieces = preg_split('/\s+/', $item, 2);
$pieces[0] = voidProxyPrefixValue($pieces[0]);
$items[$index] = implode(' ', $pieces);
}
return $matches[1] . $matches[2] . implode(', ', $items) . $matches[2];
}, $buffer);

$attrNames = 'href|src|action|formaction|poster|cite|background|data-[a-z0-9_-]+';
$buffer = preg_replace_callback('~(\b(?:' . $attrNames . ')\s*=\s*)"([^"]*)"~i', function ($matches) {
return $matches[1] . '"' . voidProxyPrefixValue($matches[2]) . '"';
}, $buffer);
$buffer = preg_replace_callback('~(\b(?:' . $attrNames . ')\s*=\s*)\'([^\']*)\'~i', function ($matches) {
return $matches[1] . '\'' . voidProxyPrefixValue($matches[2]) . '\'';
}, $buffer);
$buffer = preg_replace_callback('~(\b(?:' . $attrNames . ')\s*=\s*)([^\s"\'=<>`]+)~i', function ($matches) {
return $matches[1] . voidProxyPrefixValue($matches[2]);
}, $buffer);

$buffer = preg_replace_callback('~(<meta[^>]+content\s*=\s*["\'][^"\']*url=)(/[^"\'\s>]*)~i', function ($matches) {
return $matches[1] . voidProxyPrefixValue($matches[2]);
}, $buffer);
}

return $buffer;
}
}

if (!function_exists('voidProxyInjectBootstrap')) {
function voidProxyInjectBootstrap($buffer) {
$script = '<script>(function(){try{var m=location.pathname.match(/^(.*?\/(?:abs)?proxy\/[0-9]+)(?:\/|$)/);if(!m)return;var c=document.cookie.match(/(?:^|;\s*)void_proxy_prefix=([^;]*)/);var v=c?decodeURIComponent(c[1]):"";if(v===m[1])return;document.cookie="void_proxy_prefix="+encodeURIComponent(m[1])+"; path="+m[1]+"; max-age=31536000; SameSite=Lax";location.reload();}catch(e){}})();</script>';
if (preg_match('~<head\b[^>]*>~i', $buffer)) {
return preg_replace_callback('~<head\b[^>]*>~i', function ($matches) use ($script) {
return $matches[0] . $script;
}, $buffer, 1);
}
if (preg_match('~<html\b[^>]*>~i', $buffer)) {
return preg_replace_callback('~<html\b[^>]*>~i', function ($matches) use ($script) {
return $matches[0] . $script;
}, $buffer, 1);
}
return $buffer;
}
}

if (!function_exists('voidProxyResponseContentType')) {
function voidProxyResponseContentType() {
foreach (headers_list() as $header) {
if (stripos($header, 'Content-Type:') === 0) {
return strtolower(trim(substr($header, 13)));
}
}
return '';
}
}

if (!function_exists('voidProxyOutputBuffer')) {
function voidProxyOutputBuffer($buffer) {
if (!is_string($buffer) || $buffer === '') {
return $buffer;
}
$type = voidProxyResponseContentType();
$isHtml = ($type === '' || strpos($type, 'text/html') !== false || strpos($type, 'application/xhtml') !== false);
$isCss = (strpos($type, 'text/css') !== false);
$isJs = (strpos($type, 'javascript') !== false || strpos($type, 'ecmascript') !== false);
if (!$isHtml && !$isCss && !$isJs) {
return $buffer;
}
$prefix = voidProxyPrefix();
$buffer = voidProxyRewriteText($buffer, $prefix, $isHtml, $isJs, $isCss);
if ($isHtml && $prefix === '' && getenv('VOID_LOCAL_DEV') === '1') {
$buffer = voidProxyInjectBootstrap($buffer);
}
return $buffer;
}
}

if (!function_exists('voidProxyBootstrap')) {
function voidProxyBootstrap() {
static $bootstrapped = false;
if ($bootstrapped) {
return;
}
$bootstrapped = true;
voidProxyState();
if (!headers_sent()) {
header_register_callback('voidProxyRewriteHeaders');
}
ob_start('voidProxyOutputBuffer');
}
}
