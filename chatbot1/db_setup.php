<?php
require_once(__DIR__ . '/initialize.php');
require_once(__DIR__ . '/classes/DBConnection.php');

$sql_file = __DIR__ . '/database/chatbot_db.sql';
$expected_tables = array('frequent_asks', 'questions', 'responses', 'system_info', 'unanswered', 'users');

/**
 * Split an SQL dump into individual statements cleanly while respecting quotes and comments.
 */
function parse_sql_statements($sql) {
    $statements = array();
    $len = strlen($sql);
    $buffer = '';
    $in_single = false;
    $in_double = false;
    $in_backtick = false;
    $escape = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($escape) {
            $buffer .= $ch;
            $escape = false;
            continue;
        }

        if (($in_single || $in_double) && $ch === '\\') {
            $buffer .= $ch;
            $escape = true;
            continue;
        }

        if (!$in_double && !$in_backtick && $ch === "'") {
            $in_single = !$in_single;
            $buffer .= $ch;
            continue;
        }
        if (!$in_single && !$in_backtick && $ch === '"') {
            $in_double = !$in_double;
            $buffer .= $ch;
            continue;
        }
        if (!$in_single && !$in_double && $ch === '`') {
            $in_backtick = !$in_backtick;
            $buffer .= $ch;
            continue;
        }

        if (!$in_single && !$in_double && !$in_backtick) {
            // Skip -- line comments
            if ($ch === '-' && $next === '-') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            // Skip # line comments
            if ($ch === '#') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            // Skip /* ... */ block comments
            if ($ch === '/' && $next === '*') {
                $i += 2;
                while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++; // skip closing '/'
                continue;
            }
            // Statement terminator
            if ($ch === ';') {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                continue;
            }
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}

/**
 * Make CREATE TABLE compatible with Aiven MySQL (sql_require_primary_key = ON)
 * by promoting ALTER TABLE ... ADD PRIMARY KEY into the CREATE TABLE definition.
 */
function prepare_aiven_compatible_statements($statements) {
    $primary_keys = array();
    foreach ($statements as $stmt) {
        if (preg_match('/^ALTER\s+TABLE\s+`?([a-zA-Z0-9_]+)`?\s+ADD\s+PRIMARY\s+KEY\s*\(([^)]+)\)/i', $stmt, $m)) {
            $primary_keys[$m[1]] = trim($m[2]);
        }
    }

    $prepared = array();
    foreach ($statements as $stmt) {
        if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-zA-Z0-9_]+)`?\s*\((.*)\)\s*(ENGINE=.*)?$/is', $stmt, $m)) {
            $tbl = $m[1];
            $cols = $m[2];
            $tail = isset($m[3]) ? $m[3] : '';
            if (isset($primary_keys[$tbl]) && stripos($cols, 'PRIMARY KEY') === false) {
                $pk_cols = $primary_keys[$tbl];
                $stmt = "CREATE TABLE IF NOT EXISTS `{$tbl}` ({$cols}, PRIMARY KEY ({$pk_cols})) {$tail}";
            } else {
                $stmt = preg_replace('/^CREATE\s+TABLE\s+(?!IF\s+NOT\s+EXISTS)/i', 'CREATE TABLE IF NOT EXISTS ', $stmt);
            }
        }
        // Convert plain INSERT into INSERT IGNORE so re-runs without Drop remain idempotent
        $prepared[] = $stmt;
    }
    return array($prepared, $primary_keys);
}

$db = new DBConnection();
$conn = $db->conn;
$is_connected = $db->is_connected();

$import_logs = array();
$import_errors = array();
$import_done = false;
$executed_count = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    if (!$is_connected) {
        $import_errors[] = 'Cannot import: Database connection is not active (' . htmlspecialchars($db->last_error) . ').';
    } elseif (!is_file($sql_file)) {
        $import_errors[] = 'SQL dump file not found at database/chatbot_db.sql.';
    } else {
        $raw_sql = file_get_contents($sql_file);
        $raw_statements = parse_sql_statements($raw_sql);
        list($statements, $inline_pks) = prepare_aiven_compatible_statements($raw_statements);

        @$conn->query("SET FOREIGN_KEY_CHECKS = 0");
        @$conn->query("SET SESSION sql_require_primary_key = 0");

        if (!empty($_POST['drop_existing'])) {
            foreach ($expected_tables as $tbl) {
                if (@$conn->query("DROP TABLE IF EXISTS `{$tbl}`")) {
                    $import_logs[] = "Dropped existing table `{$tbl}` (if existed).";
                }
            }
        }

        foreach ($statements as $stmt) {
            // Skip ADD PRIMARY KEY if we already injected it inline for Aiven compatibility
            if (preg_match('/^ALTER\s+TABLE\s+`?([a-zA-Z0-9_]+)`?\s+ADD\s+PRIMARY\s+KEY\s*\(/i', $stmt, $m)) {
                if (isset($inline_pks[$m[1]])) {
                    continue;
                }
            }

            $res = @$conn->query($stmt);
            if ($res) {
                $executed_count++;
            } else {
                $errno = $conn->errno;
                $err = $conn->error;
                // Ignore harmless duplicate PK/entry errors if re-running without Drop
                if (in_array($errno, array(1062, 1068, 1050), true)) {
                    $import_logs[] = "Skipped existing object/row (Code {$errno}): " . substr($stmt, 0, 70) . '...';
                } else {
                    $import_errors[] = "Error ({$errno}): {$err} | Query: " . substr($stmt, 0, 120);
                }
            }
        }

        @$conn->query("SET FOREIGN_KEY_CHECKS = 1");
        $import_done = true;
    }
}

// Gather live DB health info
$mysql_version = 'N/A';
$ssl_cipher = 'Not Active';
$table_status = array();
$admin_user = null;

if ($is_connected) {
    $mysql_version = $conn->server_info ?: 'Connected';
    $ssl_qry = @$conn->query("SHOW STATUS LIKE 'Ssl_cipher'");
    if ($ssl_qry && $ssl_qry instanceof mysqli_result && ($row = $ssl_qry->fetch_assoc())) {
        $ssl_cipher = !empty($row['Value']) ? $row['Value'] : 'Unencrypted';
    }

    foreach ($expected_tables as $tbl) {
        $chk = @$conn->query("SHOW TABLES LIKE '{$tbl}'");
        if ($chk && $chk instanceof mysqli_result && $chk->num_rows > 0) {
            $cnt_qry = @$conn->query("SELECT COUNT(*) AS cnt FROM `{$tbl}`");
            $cnt = ($cnt_qry && $cnt_qry instanceof mysqli_result) ? (int) ($cnt_qry->fetch_assoc()['cnt'] ?? 0) : 0;
            $table_status[$tbl] = array('exists' => true, 'rows' => $cnt);
        } else {
            $table_status[$tbl] = array('exists' => false, 'rows' => 0);
        }
    }

    if (!empty($table_status['users']['exists'])) {
        $adm_qry = @$conn->query("SELECT id, firstname, lastname, username FROM `users` WHERE username = 'admin' LIMIT 1");
        if ($adm_qry && $adm_qry instanceof mysqli_result && $adm_qry->num_rows > 0) {
            $admin_user = $adm_qry->fetch_assoc();
        }
    }
}

$all_tables_ok = $is_connected && count(array_filter($table_status, function ($t) { return $t['exists']; })) === count($expected_tables);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aiven MySQL 1-Click Setup | ChatBot Application</title>
    <link rel="stylesheet" href="<?php echo base_url; ?>plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="<?php echo base_url; ?>dist/css/adminlte.min.css">
    <style>
        body { background: #f4f6f9; }
        .setup-container { max-width: 900px; margin: 30px auto; padding: 0 15px; }
        .badge-ssl { font-size: 0.85rem; }
    </style>
</head>
<body>
<div class="setup-container">
    <div class="card card-outline card-primary shadow">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0"><i class="fas fa-database mr-2"></i> Aiven Cloud MySQL — 1-Click Database Installer</h3>
            <span class="badge <?php echo $is_connected ? 'badge-success' : 'badge-danger'; ?> p-2">
                <?php echo $is_connected ? 'Connected' : 'Disconnected'; ?>
            </span>
        </div>
        <div class="card-body">
            <?php if (DB_SERVER === 'localhost' && !$is_connected): ?>
                <div class="alert alert-warning">
                    <h5><i class="icon fas fa-cog"></i> Render Environment Variables Not Configured Yet</h5>
                    <code>DB_SERVER</code> is currently defaulting to <code>localhost</code>. In Render Dashboard &rarr; <strong>Environment</strong>, set:
                    <code>DB_SERVER</code>, <code>DB_PORT</code>, <code>DB_USERNAME</code>, <code>DB_PASSWORD</code>, <code>DB_NAME</code>, and <code>DB_SSL=true</code>, then redeploy.
                </div>
            <?php endif; ?>

            <?php if ($import_done && empty($import_errors)): ?>
                <div class="alert alert-success">
                    <h5><i class="icon fas fa-check-circle"></i> Import Complete!</h5>
                    Successfully executed <strong><?php echo $executed_count; ?></strong> SQL statements into <code><?php echo htmlspecialchars(DB_NAME); ?></code>.
                </div>
            <?php elseif (!empty($import_errors)): ?>
                <div class="alert alert-danger">
                    <h5><i class="icon fas fa-exclamation-triangle"></i> Import encountered errors</h5>
                    <ul class="mb-0 pl-3">
                        <?php foreach ($import_errors as $err): ?>
                            <li><?php echo htmlspecialchars($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="card card-light border">
                        <div class="card-header"><strong><i class="fas fa-heartbeat mr-1"></i> Connection Health Check</strong></div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0">
                                <tr><th>DB Host</th><td><code><?php echo htmlspecialchars(DB_SERVER); ?></code></td></tr>
                                <tr><th>DB Port</th><td><code><?php echo htmlspecialchars((string) DB_PORT); ?></code></td></tr>
                                <tr><th>Database</th><td><code><?php echo htmlspecialchars(DB_NAME); ?></code></td></tr>
                                <tr><th>Username</th><td><code><?php echo htmlspecialchars(DB_USERNAME); ?></code></td></tr>
                                <tr><th>SSL Mode</th><td><span class="badge badge-info"><?php echo htmlspecialchars((string) DB_SSL); ?></span></td></tr>
                                <tr><th>SSL Cipher</th><td><code><?php echo htmlspecialchars($ssl_cipher); ?></code></td></tr>
                                <tr><th>Server Version</th><td><code><?php echo htmlspecialchars($mysql_version); ?></code></td></tr>
                            </table>
                            <?php if (!$is_connected): ?>
                                <div class="p-2 text-danger small"><strong>Error:</strong> <?php echo htmlspecialchars($db->last_error); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card card-light border">
                        <div class="card-header"><strong><i class="fas fa-table mr-1"></i> Database Tables &amp; Admin Check</strong></div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr><th>Table</th><th>Status</th><th>Rows</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expected_tables as $tbl):
                                        $info = $table_status[$tbl] ?? array('exists' => false, 'rows' => 0);
                                    ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($tbl); ?></code></td>
                                        <td>
                                            <?php if ($info['exists']): ?>
                                                <span class="badge badge-success">Ready</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Missing</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo (int) $info['rows']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer small">
                            <?php if ($admin_user): ?>
                                <span class="text-success"><i class="fas fa-user-check mr-1"></i> Admin verified: <strong><?php echo htmlspecialchars($admin_user['username']); ?></strong> (<?php echo htmlspecialchars($admin_user['firstname'] . ' ' . $admin_user['lastname']); ?>)</span>
                            <?php else: ?>
                                <span class="text-muted"><i class="fas fa-user-times mr-1"></i> Admin user not imported yet.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($import_logs)): ?>
                <div class="alert alert-info small">
                    <strong>Import Notes:</strong>
                    <ul class="mb-0 pl-3">
                        <?php foreach (array_slice($import_logs, 0, 10) as $log): ?>
                            <li><?php echo htmlspecialchars($log); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" class="mt-3 p-3 bg-light border rounded">
                <input type="hidden" name="action" value="import">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="drop_existing" name="drop_existing" value="1">
                    <label class="form-check-label" for="drop_existing">
                        Drop existing tables before import (clean re-import)
                    </label>
                </div>
                <div class="d-flex flex-wrap" style="gap: 10px;">
                    <button type="submit" class="btn btn-primary" <?php echo $is_connected ? '' : 'disabled'; ?>>
                        <i class="fas fa-cloud-upload-alt mr-1"></i> 1-Click Import chatbot_db.sql
                    </button>
                    <?php if ($all_tables_ok && $admin_user): ?>
                        <a href="<?php echo base_url; ?>admin/login.php" class="btn btn-success">
                            <i class="fas fa-sign-in-alt mr-1"></i> Go to Admin Login
                        </a>
                        <a href="<?php echo base_url; ?>index.php" class="btn btn-info">
                            <i class="fas fa-comments mr-1"></i> Open ChatBot Portal
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo base_url; ?>health.php" target="_blank" class="btn btn-outline-secondary ml-auto">
                        <i class="fas fa-code mr-1"></i> JSON Health Check
                    </a>
                </div>
            </form>

        </div>
    </div>
</div>
</body>
</html>
