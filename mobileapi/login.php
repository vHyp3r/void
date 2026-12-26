<?php
include ($_SERVER['DOCUMENT_ROOT'].'/config/includes.php');
$headers = getallheaders();
$userAgent = $headers['User-Agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? '');
header('Content-Type: application/json; charset=UTF-8; X-Robots-Tag: noindex');
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
$data = [];
}
$username = $_POST['username'] ?? $data['username'] ?? $data['cvalue'] ?? '';
$password = $_POST['password'] ?? $data['password'] ?? '';
$auth = voidAuthenticateUser($con, $username, $password);
if (isset($auth['error'])) {
echo json_encode([]);
exit();
}
$user = $auth['user'];
voidSetLoginCookies($user['username'], $auth['password'], $user['ROBLOSECURITY'], $user['id']);
if (strpos($userAgent, 'Android') !== false || strpos($userAgent, 'iPhone') !== false) {
echo json_encode([
'membershipType' => 4,
'username' => NoXSSPlz($user['username']),
'isUnder13' => false,
'countryCode' => 'US',
'userId' => (int)$user['id'],
'displayName' => NoXSSPlz($user['displayName'] ?: $user['username'])
]);
exit();
}
echo json_encode([
'user' => [
'id' => (int)$user['id'],
'name' => NoXSSPlz($user['username']),
'displayName' => NoXSSPlz($user['displayName'] ?: $user['username'])
],
'isBanned' => ((int)$user['banned'] > 0)
]);
?>
