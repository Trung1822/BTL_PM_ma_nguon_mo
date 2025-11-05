<?php
require_once "../config.php";
if (Helper::isPost()) {
    $student_id = Helper::getPost("student_id");
    $username = Helper::getPost("username");
    $email = Helper::getPost("email");
    $password = Helper::getPost("password");
    $confirm_password = Helper::getPost("confirm_password");
    $full_name = Helper::getPost("full_name");
    $faculty = Helper::getPost("faculty");
    $major = Helper::getPost("major");
    
    if ($password !== $confirm_password) {
        $_SESSION["error"] = "Mật khẩu xác nhận không khớp";
        Helper::redirect("../view/login.php");
    }
    
    $auth = new Auth();
    $result = $auth->register($student_id, $username, $email, $password, $full_name, $faculty, $major);
    
    if ($result["success"]) {
        $_SESSION["success"] = $result["message"];
        Helper::redirect("../view/login.php");
    } else {
        $_SESSION["error"] = $result["message"];
        Helper::redirect("../view/login.php");
    }
}
?>