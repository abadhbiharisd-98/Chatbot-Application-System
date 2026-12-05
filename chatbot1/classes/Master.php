<?php
require_once(__DIR__ . '/../config.php');

class Master extends DBConnection {
    private $settings;

    public function __construct() {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function __destruct() {
        parent::__destruct();
    }

    public function save_response() {
        if (!($this->conn instanceof mysqli)) {
            return 2;
        }
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $response_message = isset($_POST['response_message']) ? $this->conn->real_escape_string((string) $_POST['response_message']) : '';
        $question = isset($_POST['question']) && is_array($_POST['question']) ? $_POST['question'] : array();

        if (!empty($id)) {
            $del = @$this->conn->query("DELETE FROM `questions` where id = '{$id}' ");
            if (!$del) {
                return 2;
            }
        }
        $ins_resp = @$this->conn->query("INSERT INTO `responses` set response_message = '{$response_message}' ");
        if (!$ins_resp) {
            return 2;
        }
        $resp_id = $this->conn->insert_id;

        $ins = array();
        foreach ($question as $k => $v) {
            $q_safe = $this->conn->real_escape_string((string) $v);
            $data = " response_id = {$resp_id}, `question` = '{$q_safe}' ";
            $res = @$this->conn->query("INSERT INTO `questions` set $data ");
            if ($res) {
                $ins[] = $res;
            }
        }
        if (count($question) > 0 && count($ins) == count($question)) {
            $this->settings->set_flashdata("success", " Data successfully saved");
            return 1;
        } else {
            return 2;
        }
    }

    public function delete_response() {
        if (!($this->conn instanceof mysqli)) {
            return 0;
        }
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $del = @$this->conn->query("DELETE FROM `questions` where id = {$id}");
        if ($del) {
            $this->settings->set_flashdata("success", " Data successfully deleted");
            return 1;
        } else {
            return 0;
        }
    }

    public function get_response() {
        if (!($this->conn instanceof mysqli)) {
            return json_encode(array(
                'status' => 'success',
                'message' => $this->settings->info('no_result')
            ));
        }
        $raw_message = isset($_POST['message']) ? trim((string) $_POST['message']) : '';
        $message = str_replace(array("?"), '', $raw_message);
        $not_question = array("what", "what is", "who", "who is", "where");
        if (in_array(strtolower($message), $not_question)) {
            $resp['status'] = "success";
            $resp['message'] = $this->settings->info('no_result');
            return json_encode($resp);
        }
        $safe_msg = $this->conn->real_escape_string($message);
        $sql = "SELECT r.response_message, q.id from `questions` q inner join `responses` r on q.response_id = r.id where q.question Like '%{$safe_msg}%' ";
        $qry = @$this->conn->query($sql);
        if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
            $result = $qry->fetch_array();
            $resp['status'] = "success";
            $resp['message'] = $result['response_message'];
            $qid = (int) $result['id'];
            @$this->conn->query("INSERT INTO `frequent_asks` set question_id = '{$qid}' ");
            return json_encode($resp);
        } else {
            $resp['status'] = "success";
            $resp['message'] = $this->settings->info('no_result');
            $chk = @$this->conn->query("SELECT * FROM `unanswered` where `question` = '{$safe_msg}' ");
            if ($chk && $chk instanceof mysqli_result && $chk->num_rows > 0) {
                @$this->conn->query("UPDATE `unanswered` set no_asks = no_asks + 1 where `question` = '{$safe_msg}' ");
            } else {
                @$this->conn->query("INSERT INTO `unanswered` set question = '{$safe_msg}', no_asks = 1 ");
            }
            return json_encode($resp);
        }
    }

    public function delete_unanswer() {
        if (!($this->conn instanceof mysqli)) {
            return 0;
        }
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $del = @$this->conn->query("DELETE FROM `unanswered` where id = {$id}");
        if ($del) {
            $this->settings->set_flashdata("success", " Data successfully deleted");
            return 1;
        } else {
            return 0;
        }
    }
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$sysset = new SystemSettings();
switch ($action) {
    case 'save_response':
        echo $Master->save_response();
        break;
    case 'delete_response':
        echo $Master->delete_response();
        break;
    case 'get_response':
        echo $Master->get_response();
        break;
    case 'delete_unanswer':
        echo $Master->delete_unanswer();
        break;
    default:
        break;
}
