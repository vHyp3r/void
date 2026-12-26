<?php
header("Content-Type: application/json");
// unset cookies
if (isset($_SERVER['HTTP_COOKIE'])) {
$cookies = explode(';', $_SERVER['HTTP_COOKIE']);
foreach($cookies as $cookie) {
$parts = explode('=', $cookie);
$name = trim($parts[0]);
if ($name === 'void_proxy_prefix') {
continue;
}
setcookie($name, '', - 24 * 60 * 60);
setcookie($name, '', - 24 * 60 * 60, '/');
setcookie($name, '', - 24 * 60 * 60, function_exists('voidProxyCookiePath') ? voidProxyCookiePath() : '/');
setcookie($name, '', - 24 * 60 * 60, '/', '.voidrev.us');
}
}
setcookie("access", "yes", time() + 24 * 60 * 60, "/", '.voidrev.us');
echo"{}";
exit();
?>
