<?php
require_once "../config.php";

// Xóa tất cả session variables
$_SESSION = array();

// Nếu muốn xóa cả session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hủy session
session_destroy();

// Chuyển hướng về trang login
Helper::redirect("../view/login.php");
?>