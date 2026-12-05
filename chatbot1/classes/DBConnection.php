<?php
if (!defined('DB_SERVER')) {
    require_once(__DIR__ . '/../initialize.php');
}
require_once(__DIR__ . '/DBInitializer.php');

class DBConnection {
    private $host;
    private $port;
    private $username;
    private $password;
    private $database;
    private $use_ssl;
    private $ssl_ca;

    public $conn;
    public $active_database = '';
    public $last_error = '';

    private static $schema_checked = false;

    public function __construct() {
        $this->host = defined('DB_SERVER') ? DB_SERVER : 'localhost';
        $this->port = defined('DB_PORT') ? (int) DB_PORT : 3306;
        if ($this->port <= 0) {
            $this->port = 3306;
        }
        $this->username = defined('DB_USERNAME') ? DB_USERNAME : 'root';
        $this->password = defined('DB_PASSWORD') ? DB_PASSWORD : '';
        $this->database = defined('DB_NAME') ? DB_NAME : 'chatbot_db';
        $ssl_raw = defined('DB_SSL') ? strtolower(trim((string) DB_SSL)) : 'false';
        $this->use_ssl = in_array($ssl_raw, array('1', 'true', 'yes', 'on', 'required'), true);
        $this->ssl_ca = defined('DB_SSL_CA') ? trim((string) DB_SSL_CA) : '';

        if (!isset($this->conn)) {
            $this->connect();
        }
    }

    private function init_mysqli_instance(&$flags) {
        $mysqli = mysqli_init();
        if (!$mysqli) {
            return null;
        }
        $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        $flags = 0;
        if ($this->use_ssl) {
            $ca_file = ($this->ssl_ca !== '' && is_file($this->ssl_ca)) ? $this->ssl_ca : NULL;
            if ($ca_file === NULL && defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
                $mysqli->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
            }
            $mysqli->ssl_set(NULL, NULL, $ca_file, NULL, NULL);
            $flags = MYSQLI_CLIENT_SSL;
            if ($ca_file === NULL && defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
            }
        }
        return $mysqli;
    }

    private function ensure_isolated_chatbot_db($mysqli) {
        // If connected to shared Aiven 'defaultdb' and it lacks chatbot tables (e.g. contains other apps' tables),
        // automatically create and use a dedicated 'chatbot_db' database so defaultdb is never overwritten.
        if (strtolower($this->database) === 'defaultdb') {
            $chk_q = @$mysqli->query("SHOW TABLES LIKE 'questions'");
            $has_questions = ($chk_q && $chk_q instanceof mysqli_result && $chk_q->num_rows > 0);
            if (!$has_questions) {
                $target_db = 'chatbot_db';
                if (@$mysqli->query("CREATE DATABASE IF NOT EXISTS `{$target_db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
                    if (@$mysqli->select_db($target_db)) {
                        $this->database = $target_db;
                    }
                }
            }
        }
    }

    private function connect() {
        mysqli_report(MYSQLI_REPORT_OFF);

        try {
            $flags = 0;
            $mysqli = $this->init_mysqli_instance($flags);
            if (!$mysqli) {
                $this->last_error = 'mysqli_init() failed.';
                $this->conn = null;
                return;
            }

            $connected = @$mysqli->real_connect(
                $this->host,
                $this->username,
                $this->password,
                $this->database,
                $this->port,
                NULL,
                $flags
            );

            // If target database doesn't exist yet (errno 1049), connect without DB and auto-create it
            if ((!$connected || $mysqli->connect_errno) && (int) $mysqli->connect_errno === 1049 && $this->database !== '') {
                $flags2 = 0;
                $mysqli2 = $this->init_mysqli_instance($flags2);
                if ($mysqli2 && @$mysqli2->real_connect($this->host, $this->username, $this->password, '', $this->port, NULL, $flags2)) {
                    $safe_db = str_replace('`', '``', $this->database);
                    if (@$mysqli2->query("CREATE DATABASE IF NOT EXISTS `{$safe_db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
                        if (@$mysqli2->select_db($this->database)) {
                            $mysqli2->set_charset('utf8mb4');
                            $this->conn = $mysqli2;
                            $this->active_database = $this->database;
                            $this->last_error = '';
                            if (!self::$schema_checked) {
                                self::$schema_checked = true;
                                DBInitializer::ensure_schema_seeded($this->conn);
                            }
                            return;
                        }
                    }
                    $this->last_error = $mysqli2->error ?: 'Database does not exist and could not be created.';
                    @$mysqli2->close();
                    $this->conn = null;
                    return;
                }
            }

            if (!$connected || $mysqli->connect_errno) {
                $this->last_error = $mysqli->connect_error ?: 'Cannot connect to database server.';
                $this->conn = null;
                return;
            }

            $mysqli->set_charset('utf8mb4');
            $this->ensure_isolated_chatbot_db($mysqli);
            $this->conn = $mysqli;
            $this->active_database = $this->database;

            if (!self::$schema_checked) {
                self::$schema_checked = true;
                DBInitializer::ensure_schema_seeded($this->conn);
            }
        } catch (Throwable $e) {
            $this->last_error = $e->getMessage();
            $this->conn = null;
        }
    }

    public function is_connected() {
        return ($this->conn instanceof mysqli) && (@$this->conn->ping());
    }

    public function __destruct() {
        if ($this->conn instanceof mysqli) {
            @$this->conn->close();
            $this->conn = null;
        }
    }
}
?>
