<?php
$infoTitle = 'Extra Settings - Void';
$infoHeading = 'Extra Settings';
$infoBody = <<<'HTML'
<p>Manage your extra account settings here.</p>
<h2>Account settings</h2>
<p>Go to <a href="/my/account">Account Settings</a> to change your email, password, and other details.</p>
<h2>Privacy settings</h2>
<p>Go to <a href="/my/account">Account Settings</a> to review your privacy and chat options.</p>
<p>Return to <a href="/home">Home</a>.</p>
HTML;
require $_SERVER['DOCUMENT_ROOT'] . '/Info/page.php';
