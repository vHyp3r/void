<?php
$assetId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$infoTitle = 'Report Abuse - Void';
$infoHeading = 'Report Abuse';
$infoBody = '<p>Report abuse for asset <strong>#' . $assetId . '</strong>.</p>'
    . '<h2>How to report</h2><p>Send a report to the moderation team with the asset link and a short description of the problem.</p>'
    . '<p>Return to <a href="/home">Home</a> or browse <a href="/catalog/">Catalog</a>.</p>';
require $_SERVER['DOCUMENT_ROOT'] . '/Info/page.php';
