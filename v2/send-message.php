<?php
require($_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php');
require($_SERVER['DOCUMENT_ROOT']."/config/includes.php");
use Snipe\BanBuilder\CensorWords;
$censor = new CensorWords;
$usr = getUserData($con);
if(!is_array($usr)){
http_response_code(403);
exit();
}
if($usr['banned'] != 0){
echo json_encode(array('success' => false));
die(http_response_code(403));
}
$userId = $usr['id'];
header('Content-Type: application/json; charset=UTF-8; X-Robots-Tag: noindex');
$json = json_decode(file_get_contents("php://input"), true);
$conversationId = (int)($json['conversationId'] ?? 0);
if ($conversationId == 0 || !isset($json['message'])) {
http_response_code(403);
exit();
}
// Simple rate limit: one message per second per user.
$rateQuery = $con->prepare("SELECT MAX(`time`) FROM `chatdata` WHERE `fromid` = :fromid");
$rateQuery->execute(['fromid' => $userId]);
$lastMessageTime = (int)$rateQuery->fetchColumn();
if (time() - $lastMessageTime < 1) {
echo json_encode(array('success' => false, 'message' => 'Rate limit exceeded'));
die(http_response_code(429));
}
$content = $censor->censorString($json['message'])['clean'];
$startquery = $con->prepare('INSERT INTO `chatdata`(`conversationid`, `fromid`, `time`, `text`) VALUES (:conversationId, :fromid, :time, :text)');
$startquery->execute([
':conversationId' => $conversationId,
':fromid' => $usr['id'],
':time' => time(),
':text' => $content
]);
$newchat = $con->lastInsertId();
$timequery = $con->prepare('UPDATE `chats` SET `time`=:time WHERE id = :conversationId');
$timequery->execute([
':conversationId' => $conversationId,
':time' => time()
]);
if (containsLink($content)) {
$messageType = "Link";
} else {
$messageType = "PlainText";
}
echo json_encode([
"content" => $content,
"filteredForReceivers" => false,
"messageId" => $newchat,
"sent" => date("Y-m-d\TH:i:s\Z", time()),
"messageType" => $messageType,
"resultType" => "Success",
"statusMessage" => "Success"
]);
?>
