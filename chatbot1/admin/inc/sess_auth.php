<?php 
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$is_https = (
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
    (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) === 'on')
);
$link = ($is_https ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '');
if (!isset($_SESSION['userdata']) && strpos($link, 'login.php') === false) {
    redirect('admin/login.php');
}
if (isset($_SESSION['userdata']) && strpos($link, 'login.php') !== false) {
    redirect('admin/index.php');
}
$module = array('', 'admin', 'faculty', 'student');
if (isset($_SESSION['userdata']) && (strpos($link, 'index.php') !== false || strpos($link, 'admin/') !== false) && isset($_SESSION['userdata']['login_type']) && $_SESSION['userdata']['login_type'] != 1) {
    echo "<script>alert('Access Denied!');location.replace('" . base_url . $module[$_SESSION['userdata']['login_type']] . "/index.php');</script>";
    exit;
}
