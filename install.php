<?php
// Creates the database tables and adds any missing columns.
// Usage: php install.php [--admin-user=admin] [--admin-password=secret]
if (PHP_SAPI !== 'cli' && getenv('VOID_LOCAL_DEV') !== '1') {
http_response_code(403);
exit('Run this installer from the command line.');
}

require __DIR__ . '/config/env.php';
voidLoadEnv(__DIR__ . '/.env');
$servername = getenv("VOID_DB_HOST") ?: "127.0.0.1";
$dbport = getenv("VOID_DB_PORT") ?: "3306";
$dbname = getenv("VOID_DB_NAME") ?: "limbodb";
$dbusername = getenv("VOID_DB_USER") ?: "voidrev";
$dbpassword = getenv("VOID_DB_PASSWORD") ?: "voidrev-local-change-me";

// If the database does not exist yet, try to create it with the same account.
try {
new PDO("mysql:host=$servername;port=$dbport;dbname=$dbname;charset=utf8mb4", $dbusername, $dbpassword);
} catch (PDOException $e) {
if ((int)$e->getCode() === 1049) {
try {
$server = new PDO("mysql:host=$servername;port=$dbport;charset=utf8mb4", $dbusername, $dbpassword);
$server->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '``', $dbname) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (PDOException $createError) {
fwrite(STDERR, "Could not create database '$dbname': " . $createError->getMessage() . PHP_EOL);
exit(1);
}
} else {
fwrite(STDERR, "Could not connect to the database: " . $e->getMessage() . PHP_EOL);
exit(1);
}
}

require __DIR__ . '/config/database.php';

// Re-check every table and column, also when auto-migration is disabled.
try {
$added = voidSyncSchema($con, true);
} catch (Throwable $e) {
fwrite(STDERR, "Schema install failed: " . $e->getMessage() . PHP_EOL);
exit(1);
}

$options = [];
foreach (array_slice($argv ?? [], 1) as $argument) {
if (preg_match('/^--([a-z-]+)=(.*)$/', $argument, $match)) {
$options[$match[1]] = $match[2];
}
}

if (isset($options['admin-user'], $options['admin-password'])) {
$username = preg_replace('/[^a-zA-Z0-9_-]/', '', $options['admin-user']);
$password = $options['admin-password'];
if (strlen($username) < 3 || strlen($username) > 19 || strlen($password) < 8) {
fwrite(STDERR, "Admin username must be 3-19 characters and the password must have at least 8 characters." . PHP_EOL);
exit(1);
}
$check = $con->prepare("SELECT id FROM `users` WHERE `username` = :username");
$check->execute(['username' => $username]);
if (!$check->fetch()) {
$hash = password_hash($password, PASSWORD_BCRYPT);
$token = bin2hex(random_bytes(32));
$insert = $con->prepare("INSERT INTO `users` (`username`, `displayname`, `password`, `ROBLOSECURITY`, `trn_date`, `time`, `gametime`, `activated`, `Admin`, `SuperAdmin`, `membership`, `Robux`, `headshotthumbnailhash`, `fullthumbnailhash`) VALUES (:username, :displayname, :password, :token, :now, :now2, :now3, 1, 1, 1, 'Premium', 100000, '', '')");
$now = time();
$insert->execute(['username' => $username, 'displayname' => $username, 'password' => $hash, 'token' => $token, 'now' => $now, 'now2' => $now, 'now3' => $now]);
echo "Created admin account '$username'." . PHP_EOL;
} else {
echo "Admin account '$username' already exists. Nothing changed." . PHP_EOL;
}
}

echo 'Database schema is up to date.' . PHP_EOL;
if (!empty($added['tables'])) {
echo 'Created tables: ' . implode(', ', $added['tables']) . PHP_EOL;
}
if (!empty($added['columns'])) {
echo 'Added columns: ' . implode(', ', $added['columns']) . PHP_EOL;
}
