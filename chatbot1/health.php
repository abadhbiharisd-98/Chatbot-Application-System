<?php
header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/initialize.php');
require_once(__DIR__ . '/classes/DBConnection.php');

$db = new DBConnection();
$connected = $db->is_connected();

$ssl_cipher = null;
$tables = array();
$admin_exists = false;

if ($connected) {
    $ssl_qry = @$db->conn->query("SHOW STATUS LIKE 'Ssl_cipher'");
    if ($ssl_qry && $ssl_qry instanceof mysqli_result && $row = $ssl_qry->fetch_assoc()) {
        $ssl_cipher = $row['Value'] ?? '';
    }
    $tbl_qry = @$db->conn->query("SHOW TABLES");
    if ($tbl_qry && $tbl_qry instanceof mysqli_result) {
        while ($row = $tbl_qry->fetch_array()) {
            $tables[] = $row[0];
        }
    }
    if (in_array('users', $tables, true)) {
        $adm_qry = @$db->conn->query("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
        if ($adm_qry && $adm_qry instanceof mysqli_result && $adm_qry->num_rows > 0) {
            $admin_exists = true;
        }
    }
}

$status = array(
    'status' => 'ok',
    'php_version' => PHP_VERSION,
    'database' => array(
        'connected' => $connected,
        'host' => DB_SERVER,
        'port' => DB_PORT,
        'name' => ($db->active_database !== '' ? $db->active_database : DB_NAME),
        'ssl_enabled' => DB_SSL,
        'ssl_cipher' => $ssl_cipher,
        'tables_count' => count($tables),
        'tables' => $tables,
        'admin_ready' => $admin_exists,
        'error' => $connected ? null : $db->last_error
    )
);

http_response_code(200);
echo json_encode($status, JSON_PRETTY_PRINT);
