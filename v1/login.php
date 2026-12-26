<?php
include ($_SERVER['DOCUMENT_ROOT'].'/config/includes.php');
header('Content-Type: application/json; charset=UTF-8; X-Robots-Tag: noindex');
$headers = getallheaders();
$userAgent = $headers['User-Agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? '');
if (strpos($userAgent, 'RobloxStudio/WinInet') !== false) {
$analyticsdata = password_hash("BJ@ynVL+ZP2xT-h8rXTPv@9yCbfS8Z%rb_TkCE^T=SUycJVjh6gaf8=92W7nvFtU", PASSWORD_BCRYPT, ['cost' => 10]);
setcookie("browserTrackerIds", $analyticsdata, time() + (460800 * 30), getenv("VOID_LOCAL_DEV") === "1" ? voidProxyCookiePath() : "/", getenv("VOID_LOCAL_DEV") === "1" ? "" : ".voidrev.us");
}
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
$data = [];
}
$username = $_POST['username'] ?? $data['username'] ?? $data['cvalue'] ?? '';
$password = $_POST['password'] ?? $data['password'] ?? '';
$auth = voidAuthenticateUser($con, $username, $password);
if (isset($auth['error'])) {
http_response_code($auth['status']);
echo json_encode(['message' => $auth['error']]);
exit();
}
$user = $auth['user'];
voidSetLoginCookies($user['username'], $auth['password'], $user['ROBLOSECURITY'], $user['id']);
function voidLoginCleanName($name) {
return str_replace(' ', '_', strip_tags((string)$name));
}
echo json_encode([
'user' => [
'id' => (int)$user['id'],
'name' => voidLoginCleanName($user['username']),
'displayName' => voidLoginCleanName($user['displayname'] ?? $user['username'])
],
'isBanned' => ((int)$user['banned'] > 0)
]);
?>
