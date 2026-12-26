<?php
$infoTitle = 'Privacy Policy - Void';
$infoHeading = 'Privacy Policy';
$infoBody = <<<'HTML'
<h2>Client Security</h2>
<p>We do not patch out major client security. We have Client Tickets set up on both 2016 and 2018.</p>
<h2>Passwords</h2>
<p>We hash your passwords with Bcrypt, and your hash gets refreshed every time you log in. Our Client Login APIs also generate new authentication hashes on each request.</p>
<h2>IP Addresses</h2>
<p>We do not log or save IP addresses. We only use your IP to check if you are a client or a game server, and to check the country language for 2018.</p>
<h2>More information</h2>
<p>Read our <a href="/info/terms">Terms of Service</a>, or visit <a href="/help">Help</a> for account and safety questions.</p>
HTML;
require __DIR__ . '/page.php';
