<?php
require_once "../config.php";
session_start();

$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("../view/login.php");
}

if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/members.php");
}

$currentUser = $auth->getCurrentUser();

// Chỉ admin và club_manager mới được thêm thành viên mới
if (!in_array($currentUser["role"], array("admin", "club_manager"))) {
    $_SESSION["error"] = "Bạn không có quyền thêm thành viên mới!";
    Helper::redirect("../view/members.php");
}

$student_id = Helper::getPost("student_id");
$username = Helper::getPost("username");
$full_name = Helper::getPost("full_name");
$email = Helper::getPost("email");
$faculty = Helper::getPost("faculty");
$password = Helper::getPost("password");
$role = Helper::getPost("role");

// Kiểm tra dữ liệu
if (empty($student_id) || empty($username) || empty($full_name) || empty($email) || empty($faculty) || empty($password)) {
    $_SESSION["error"] = "Vui lòng điền đầy đủ thông tin!";
    Helper::redirect("../view/members.php");
}

try {
    $db = new Database();
    
    // Kiểm tra username đã tồn tại chưa
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $db->executeQuery($sql, array($username));
    if ($stmt && $stmt->fetch()) {
        $_SESSION["error"] = "Tên đăng nhập đã tồn tại!";
        Helper::redirect("../view/members.php");
    }
    
    // Kiểm tra email đã tồn tại chưa
    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $db->executeQuery($sql, array($email));
    if ($stmt && $stmt->fetch()) {
        $_SESSION["error"] = "Email đã tồn tại!";
        Helper::redirect("../view/members.php");
    }
    
    // Kiểm tra mã sinh viên đã tồn tại chưa
    $sql = "SELECT id FROM users WHERE student_id = ?";
    $stmt = $db->executeQuery($sql, array($student_id));
    if ($stmt && $stmt->fetch()) {
        $_SESSION["error"] = "Mã sinh viên đã tồn tại!";
        Helper::redirect("../view/members.php");
    }
    
    // Mã hóa mật khẩu
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Thêm user mới
    $sql = "INSERT INTO users (student_id, username, password, full_name, email, faculty, role, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
    
    $params = array($student_id, $username, $hashed_password, $full_name, $email, $faculty, $role);
    $result = $db->executeQuery($sql, $params);
    
    if ($result) {
        $_SESSION["success"] = "✅ Đã thêm thành viên mới thành công!";
    } else {
        $_SESSION["error"] = "❌ Lỗi khi thêm thành viên mới!";
    }
    
} catch (Exception $e) {
    $_SESSION["error"] = "Lỗi: " . $e->getMessage();
}

Helper::redirect("../view/members.php");