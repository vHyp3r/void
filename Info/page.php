<?php
include ($_SERVER['DOCUMENT_ROOT'] . '/global.php');
if (isset($infoBodyCallback) && is_callable($infoBodyCallback)) {
    $infoBody = call_user_func($infoBodyCallback);
}
$infoTitle = isset($infoTitle) ? $infoTitle : 'Info - Void';
$infoHeading = isset($infoHeading) ? $infoHeading : 'Info';
$infoBody = isset($infoBody) ? $infoBody : '';
?>
<!DOCTYPE html>
<html>
<head>
<title><?php echo NoXSSPlz($infoTitle); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/css/leanbase.css">
<style>
.info-page-container{max-width:900px;margin:0 auto;padding:32px 24px 64px;color:#222;}
.info-page-container h1{font-size:30px;margin:0 0 20px;color:#111;}
.info-page-container h2{font-size:20px;margin:24px 0 8px;color:#111;}
.info-page-container p,.info-page-container li{font-size:15px;line-height:1.6;color:#333;}
.info-page-container a{color:#00a2ff;}
.info-page-back{margin-top:32px;}
</style>
</head>
<body>
<div class="info-page-container">
<h1><?php echo NoXSSPlz($infoHeading); ?></h1>
<?php echo $infoBody; ?>
<p class="info-page-back"><a href="/">Back to Home</a></p>
</div>
</body>
</html>
