<?php
if (!class_exists('DBConnection')) {
    require_once(__DIR__ . '/../config.php');
    require_once(__DIR__ . '/DBConnection.php');
}

class SystemSettings extends DBConnection {
    private $defaults = array(
        'name' => 'Simple ChatBot Application',
        'short_name' => 'ChatBot',
        'intro' => "Hi! I'm John, a ChatBot of this application. How can I help you?",
        'no_result' => "I am sorry. I can't understand your question. Please rephrase your question and make sure it is related to this site. Thank you :)",
        'logo' => 'uploads/1620181980_bot2.jpg',
        'bot_avatar' => 'uploads/bot_avatar.png',
        'user_avatar' => 'uploads/user_avatar.jpg'
    );

    public function __construct() {
        parent::__construct();
    }

    function check_connection() {
        return ($this->conn instanceof mysqli) ? $this->conn : false;
    }

    function load_system_info() {
        if (!isset($_SESSION['system_info']) || !is_array($_SESSION['system_info'])) {
            $_SESSION['system_info'] = $this->defaults;
        }
        if (!($this->conn instanceof mysqli)) {
            return false;
        }
        $sql = "SELECT * FROM system_info";
        $qry = @$this->conn->query($sql);
        if ($qry && $qry instanceof mysqli_result) {
            while ($row = $qry->fetch_assoc()) {
                $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
            }
            return true;
        }
        return false;
    }

    function update_system_info() {
        if (!($this->conn instanceof mysqli)) {
            return false;
        }
        $sql = "SELECT * FROM system_info";
        $qry = @$this->conn->query($sql);
        if ($qry && $qry instanceof mysqli_result) {
            while ($row = $qry->fetch_assoc()) {
                if (isset($_SESSION['system_info'][$row['meta_field']])) {
                    unset($_SESSION['system_info'][$row['meta_field']]);
                }
                $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
            }
            return true;
        }
        return false;
    }

    function update_settings_info() {
        if (!($this->conn instanceof mysqli)) {
            return false;
        }
        foreach ($_POST as $key => $value) {
            $safe_key = $this->conn->real_escape_string((string) $key);
            $value_clean = str_replace("'", "&apos;", (string) $value);
            $safe_val = $this->conn->real_escape_string($value_clean);
            $chk = @$this->conn->query("SELECT id FROM system_info WHERE meta_field = '{$safe_key}'");
            if ($chk && $chk instanceof mysqli_result && $chk->num_rows > 0) {
                @$this->conn->query("UPDATE system_info set meta_value = '{$safe_val}' where meta_field = '{$safe_key}' ");
            } else {
                @$this->conn->query("INSERT into system_info set meta_value = '{$safe_val}', meta_field = '{$safe_key}' ");
            }
        }
        if (isset($_FILES['img']) && $_FILES['img']['tmp_name'] != '') {
            $fname = 'uploads/' . strtotime(date('y-m-d H:i')) . '_' . basename($_FILES['img']['name']);
            $move = move_uploaded_file($_FILES['img']['tmp_name'], '../' . $fname);
            if ($move) {
                $safe_fname = $this->conn->real_escape_string($fname);
                if (isset($_SESSION['system_info']['logo'])) {
                    @$this->conn->query("UPDATE system_info set meta_value = '{$safe_fname}' where meta_field = 'logo' ");
                    if (is_file('../' . $_SESSION['system_info']['logo'])) @unlink('../' . $_SESSION['system_info']['logo']);
                } else {
                    @$this->conn->query("INSERT into system_info set meta_value = '{$safe_fname}',meta_field = 'logo' ");
                }
            }
        }
        if (isset($_FILES['bot_avatar']) && $_FILES['bot_avatar']['tmp_name'] != '') {
            $ext = pathinfo($_FILES['bot_avatar']['name'], PATHINFO_EXTENSION);
            $fname = 'uploads/bot_avatar.' . $ext;
            $move = move_uploaded_file($_FILES['bot_avatar']['tmp_name'], '../' . $fname);
            if ($move) {
                $safe_fname = $this->conn->real_escape_string($fname);
                if (isset($_SESSION['system_info']['bot_avatar'])) {
                    @$this->conn->query("UPDATE system_info set meta_value = '{$safe_fname}' where meta_field = 'bot_avatar' ");
                    if (is_file('../' . $_SESSION['system_info']['bot_avatar']) && $_SESSION['system_info']['bot_avatar'] !== $fname) {
                        @unlink('../' . $_SESSION['system_info']['bot_avatar']);
                    }
                } else {
                    @$this->conn->query("INSERT into system_info set meta_value = '{$safe_fname}',meta_field = 'bot_avatar' ");
                }
            }
        }
        if (isset($_FILES['user_avatar']) && $_FILES['user_avatar']['tmp_name'] != '') {
            $ext = pathinfo($_FILES['user_avatar']['name'], PATHINFO_EXTENSION);
            $fname = 'uploads/user_avatar.' . $ext;
            $move = move_uploaded_file($_FILES['user_avatar']['tmp_name'], '../' . $fname);
            if ($move) {
                $safe_fname = $this->conn->real_escape_string($fname);
                if (isset($_SESSION['system_info']['user_avatar'])) {
                    @$this->conn->query("UPDATE system_info set meta_value = '{$safe_fname}' where meta_field = 'user_avatar' ");
                    if (is_file('../' . $_SESSION['system_info']['user_avatar']) && $_SESSION['system_info']['user_avatar'] !== $fname) {
                        @unlink('../' . $_SESSION['system_info']['user_avatar']);
                    }
                } else {
                    @$this->conn->query("INSERT into system_info set meta_value = '{$safe_fname}',meta_field = 'user_avatar' ");
                }
            }
        }
        $update = $this->update_system_info();
        $flash = $this->set_flashdata('success', 'System Info Successfully Updated.');
        if ($update && $flash) {
            return true;
        }
        return false;
    }

    function set_userdata($field = '', $value = '') {
        if (!empty($field) && $value !== '') {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    function userdata($field = '') {
        if (!empty($field)) {
            if (isset($_SESSION['userdata'][$field])) {
                return $_SESSION['userdata'][$field];
            } else {
                return null;
            }
        } else {
            return false;
        }
    }

    function set_flashdata($flash = '', $value = '') {
        if (!empty($flash) && !empty($value)) {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
        return false;
    }

    function chk_flashdata($flash = '') {
        return isset($_SESSION['flashdata'][$flash]);
    }

    function flashdata($flash = '') {
        if (!empty($flash) && isset($_SESSION['flashdata'][$flash])) {
            $_tmp = $_SESSION['flashdata'][$flash];
            unset($_SESSION['flashdata']);
            return $_tmp;
        }
        return false;
    }

    function sess_des() {
        if (isset($_SESSION['userdata'])) {
            unset($_SESSION['userdata']);
            return true;
        }
        return true;
    }

    function info($field = '') {
        if (!empty($field)) {
            if (isset($_SESSION['system_info'][$field])) {
                return $_SESSION['system_info'][$field];
            } elseif (isset($this->defaults[$field])) {
                return $this->defaults[$field];
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    function set_info($field = '', $value = '') {
        if (!empty($field) && !empty($value)) {
            $_SESSION['system_info'][$field] = $value;
        }
    }
}

$_settings = new SystemSettings();
$_settings->load_system_info();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$sysset = new SystemSettings();
switch ($action) {
    case 'update_settings':
        echo $sysset->update_settings_info();
        break;
    default:
        break;
}
?>
