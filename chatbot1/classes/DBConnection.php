<?php
if (!defined('DB_SERVER')) {
    require_once(__DIR__ . '/../initialize.php');
}

class DBConnection {
    private $host;
    private $port;
    private $username;
    private $password;
    private $database;
    private $use_ssl;
    private $ssl_ca;

    public $conn;
    public $last_error = '';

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

    private function connect() {
        // Prevent PHP 8.1+ uncaught mysqli_sql_exception crashes on empty/missing tables or offline DB
        mysqli_report(MYSQLI_REPORT_OFF);

        try {
            $mysqli = mysqli_init();
            if (!$mysqli) {
                $this->last_error = 'mysqli_init() failed.';
                $this->conn = null;
                return;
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

            if (!$connected || $mysqli->connect_errno) {
                $this->last_error = $mysqli->connect_error ?: 'Cannot connect to database server.';
                $this->conn = null;
                return;
            }

            $mysqli->set_charset('utf8mb4');
            $this->conn = $mysqli;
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
