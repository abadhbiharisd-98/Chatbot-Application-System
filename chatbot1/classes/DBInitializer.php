<?php

class DBInitializer {
    public static function expected_tables() {
        return array('frequent_asks', 'questions', 'responses', 'system_info', 'unanswered', 'users');
    }

    /**
     * Split an SQL dump into individual statements cleanly while respecting quotes and comments.
     */
    public static function parse_sql_statements($sql) {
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
                if ($ch === '-' && $next === '-') {
                    while ($i < $len && $sql[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                if ($ch === '#') {
                    while ($i < $len && $sql[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $i += 2;
                    while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                        $i++;
                    }
                    $i++;
                    continue;
                }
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
    public static function prepare_aiven_statements($statements) {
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
            $prepared[] = $stmt;
        }
        return array($prepared, $primary_keys);
    }

    /**
     * Import chatbot_db.sql into an active mysqli connection.
     */
    public static function import_schema($conn, $sql_file, $drop_existing = false) {
        $result = array(
            'executed' => 0,
            'logs' => array(),
            'errors' => array()
        );

        if (!($conn instanceof mysqli)) {
            $result['errors'][] = 'Database connection is not active.';
            return $result;
        }
        if (!is_file($sql_file)) {
            $result['errors'][] = 'SQL dump file not found: ' . $sql_file;
            return $result;
        }

        $raw_sql = file_get_contents($sql_file);
        $raw_statements = self::parse_sql_statements($raw_sql);
        list($statements, $inline_pks) = self::prepare_aiven_statements($raw_statements);

        @$conn->query("SET FOREIGN_KEY_CHECKS = 0");
        @$conn->query("SET SESSION sql_require_primary_key = 0");

        if ($drop_existing) {
            foreach (self::expected_tables() as $tbl) {
                if (@$conn->query("DROP TABLE IF EXISTS `{$tbl}`")) {
                    $result['logs'][] = "Dropped existing table `{$tbl}`.";
                }
            }
        }

        foreach ($statements as $stmt) {
            if (preg_match('/^ALTER\s+TABLE\s+`?([a-zA-Z0-9_]+)`?\s+ADD\s+PRIMARY\s+KEY\s*\(/i', $stmt, $m)) {
                if (isset($inline_pks[$m[1]])) {
                    continue;
                }
            }

            $res = @$conn->query($stmt);
            if ($res) {
                $result['executed']++;
            } else {
                $errno = $conn->errno;
                $err = $conn->error;
                if (in_array($errno, array(1062, 1068, 1050), true)) {
                    $result['logs'][] = "Skipped existing object/row (Code {$errno}): " . substr($stmt, 0, 70) . '...';
                } else {
                    $result['errors'][] = "Error ({$errno}): {$err} | Query: " . substr($stmt, 0, 120);
                }
            }
        }

        @$conn->query("SET FOREIGN_KEY_CHECKS = 1");
        return $result;
    }

    /**
     * Ensure chatbot tables exist in the currently selected database; auto-import if empty.
     */
    public static function ensure_schema_seeded($conn) {
        if (!($conn instanceof mysqli)) {
            return false;
        }
        $chk_q = @$conn->query("SHOW TABLES LIKE 'questions'");
        $chk_u = @$conn->query("SHOW TABLES LIKE 'users'");
        $has_questions = ($chk_q && $chk_q instanceof mysqli_result && $chk_q->num_rows > 0);
        $has_users = ($chk_u && $chk_u instanceof mysqli_result && $chk_u->num_rows > 0);

        if ($has_questions && $has_users) {
            return true;
        }

        $sql_file = __DIR__ . '/../database/chatbot_db.sql';
        if (!is_file($sql_file)) {
            return false;
        }
        $res = self::import_schema($conn, $sql_file, false);
        return empty($res['errors']);
    }
}
