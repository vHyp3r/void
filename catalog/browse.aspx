<?php
$queryString = $_SERVER['QUERY_STRING'] ?? '';
$url = "/catalog/" . ($queryString !== '' ? '?' . $queryString : '');
header("HTTP/1.1 301 Moved Permanently");
header("Location: $url");
exit();
?>