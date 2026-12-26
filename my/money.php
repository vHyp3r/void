<?php
$infoTitle = 'Money - Void';
$infoHeading = 'Money';
$infoBodyCallback = function () {
    $balance = isset($GLOBALS['Robux']) ? (int)$GLOBALS['Robux'] : 0;
    return '<h2>Robux</h2><p>Your balance: <strong>' . $balance . ' Robux</strong>.</p>'
        . '<h2>Trade</h2><p>Item trading is not available yet.</p>'
        . '<p>Visit <a href="/upgrades/robux">Robux</a> or the <a href="/catalog/">Catalog</a>.</p>';
};
require $_SERVER['DOCUMENT_ROOT'] . '/Info/page.php';
