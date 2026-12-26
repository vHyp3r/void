<?php
error_reporting(E_ERROR);
ini_set('display_errors', 0);
require_once __DIR__ . '/env.php';
voidLoadEnv(dirname(__DIR__) . '/.env');
require_once __DIR__ . '/proxy.php';
voidProxyBootstrap();
$servername = getenv("VOID_DB_HOST") ?: "127.0.0.1";
$dbport = getenv("VOID_DB_PORT") ?: "3306";
$dbname = getenv("VOID_DB_NAME") ?: "limbodb";
$dbusername = getenv("VOID_DB_USER") ?: "voidrev";
$dbpassword = getenv("VOID_DB_PASSWORD") ?: "voidrev-local-change-me";
try {
$con = new PDO("mysql:host=$servername;port=$dbport;dbname=$dbname;charset=utf8mb4", $dbusername, $dbpassword);
$con->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch(PDOException $e) {
echo "uh oh database problems, here's an error: " . $e->getMessage();
exit();
}
if(!function_exists('NoXSSPlz')){
function NoXSSPlz($input){
$input = htmlspecialchars($input ?? '', ENT_QUOTES, 'UTF-8');
return $input;
}
}
if (!function_exists('voidSchemaDefinitions')) {
function voidSchemaDefinitions() {
static $definitions = null;
if ($definitions !== null) {
return $definitions;
}
$definitions = ['tables' => [], 'columns' => []];
$schemaFile = dirname(__DIR__) . '/database/schema.sql';
if (!is_readable($schemaFile)) {
return $definitions;
}
$sql = file_get_contents($schemaFile);
if (!preg_match_all('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`([^`]+)`\s*\((.*?)\)\s*ENGINE\s*=[^;]+;/is', $sql, $matches, PREG_SET_ORDER)) {
return $definitions;
}
foreach ($matches as $match) {
$table = $match[1];
$definitions['tables'][$table] = $match[0];
$definitions['columns'][$table] = [];
foreach (preg_split('/\R/', $match[2]) as $line) {
if (preg_match('/^\s*`([^`]+)`\s+(.+?),?\s*$/', $line, $columnMatch)) {
$definitions['columns'][$table][$columnMatch[1]] = $columnMatch[2];
}
}
}
return $definitions;
}
}
if (!function_exists('voidSyncSchema')) {
function voidSyncSchema($con, $repairMissingColumns = true) {
$definitions = voidSchemaDefinitions();
if (empty($definitions['tables'])) {
return ['tables' => [], 'columns' => []];
}
$added = ['tables' => [], 'columns' => []];
$existingTables = $con->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$existingTables = array_flip($existingTables);
foreach ($definitions['tables'] as $table => $statement) {
if (!isset($existingTables[$table])) {
$con->exec($statement);
$added['tables'][] = $table;
}
}
if ($repairMissingColumns) {
$columnRows = $con->query('SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_NUM);
$existingColumns = [];
foreach ($columnRows as $row) {
$existingColumns[strtolower($row[0])][strtolower($row[1])] = true;
}
foreach ($definitions['columns'] as $table => $columns) {
foreach ($columns as $column => $definition) {
if (!isset($existingColumns[strtolower($table)][strtolower($column)])) {
$con->exec('ALTER TABLE `' . str_replace('`', '``', $table) . '` ADD COLUMN `' . str_replace('`', '``', $column) . '` ' . $definition);
$added['columns'][] = $table . '.' . $column;
}
}
}
}
if (in_array('settings', $added['tables'], true)) {
$con->exec("INSERT INTO `settings` (`id`, `serverip`, `antiexploit`) SELECT 1, '127.0.0.1', 1 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `id` = 1)");
}
return $added;
}
}
$autoMigrate = getenv('VOID_AUTO_MIGRATE');
if ($autoMigrate === '1' || ($autoMigrate === false && getenv('VOID_LOCAL_DEV') === '1')) {
try {
voidSyncSchema($con, true);
} catch (Throwable $e) {
// Keep the original database error visible instead of hiding it.
}
} elseif ($autoMigrate !== '0') {
try {
$hasUsersTable = $con->query("SHOW TABLES LIKE 'users'")->fetchColumn();
if (!$hasUsersTable) {
voidSyncSchema($con, true);
}
} catch (Throwable $e) {
}
}
if (!function_exists('errorhandler')) {
function errorhandler()
{
$last_error = error_get_last();
if ($last_error && $last_error['type'] == E_ERROR) {
http_response_code(500);
$error_message = date('Y-m-d H:i:s') . ' - Error: ' . $last_error['message'] . ' in ' . $last_error['file'] . ' on line ' . $last_error['line'] . PHP_EOL;
error_log($error_message, 3, __DIR__ . '/../error.log');
}
}
}
register_shutdown_function('errorhandler');
$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
