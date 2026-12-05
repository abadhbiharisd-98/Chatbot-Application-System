<?php
require_once(__DIR__ . '/../config.php');

class Login extends DBConnection {
    private $settings;

    public function __construct() {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function __destruct() {
        parent::__destruct();
    }

    public function index() {
        echo "<h1>Access Denied</h1> <a href='" . base_url . "'>Go Back.</a>";
    }

    public function login() {
        if (!($this->conn instanceof mysqli)) {
            $detail = !empty($this->last_error) ? $this->last_error : 'Unable to reach MySQL server.';
            return json_encode(array(
                'status' => 'error',
                'msg' => 'Database connection failed: ' . $detail . ' (Host: ' . DB_SERVER . ':' . DB_PORT . ', DB: ' . DB_NAME . '). Please configure Render Env Vars & run db_setup.php.'
            ));
        }
        $tbl_chk = @$this->conn->query("SHOW TABLES LIKE 'users'");
        if (!$tbl_chk || !($tbl_chk instanceof mysqli_result) || $tbl_chk->num_rows === 0) {
            return json_encode(array(
                'status' => 'error',
                'msg' => 'Database is connected, but tables are not imported yet. Please run db_setup.php first.'
            ));
        }

        $username = isset($_POST['username']) ? $this->conn->real_escape_string(trim((string) $_POST['username'])) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $pass_md5 = md5($password);

        $qry = @$this->conn->query("SELECT * from users where username = '{$username}' and password = '{$pass_md5}' ");
        if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
            foreach ($qry->fetch_array() as $k => $v) {
                if (!is_numeric($k) && $k != 'password') {
                    $this->settings->set_userdata($k, $v);
                }
            }
            $this->settings->set_userdata('login_type', 1);
            return json_encode(array('status' => 'success'));
        } else {
            return json_encode(array('status' => 'incorrect'));
        }
    }

    public function logout() {
        if ($this->settings->sess_des()) {
            redirect('admin/login.php');
        }
    }
}

$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$auth = new Login();
switch ($action) {
    case 'login':
        echo $auth->login();
        break;
    case 'logout':
        echo $auth->logout();
        break;
    default:
        echo $auth->index();
        break;
}
