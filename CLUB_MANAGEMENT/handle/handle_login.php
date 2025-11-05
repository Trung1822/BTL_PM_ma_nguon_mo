<?php
require_once "../config.php";

// Kiểm tra nếu không phải POST request
if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/login.php");
    exit;
}

$email = Helper::getPost("email");
$password = Helper::getPost("password");

// Validate input
if (empty($email) || empty($password)) {
    $_SESSION["error"] = "Vui lòng điền đầy đủ email và mật khẩu!";
    Helper::redirect("../view/login.php");
    exit;
}

try {
    $auth = new Auth();
    $result = $auth->login($email, $password);
    
    if ($result["success"]) {
        // Đăng nhập thành công
        Helper::redirect("../view/dashboard.php");
    } else {
        $_SESSION["error"] = $result["message"];
        Helper::redirect("../view/login.php");
    }
} catch (Exception $e) {
    // Ghi log lỗi
    error_log("Login error: " . $e->getMessage());
    $_SESSION["error"] = "Có lỗi xảy ra, vui lòng thử lại!";
    Helper::redirect("../view/login.php");
}
?>