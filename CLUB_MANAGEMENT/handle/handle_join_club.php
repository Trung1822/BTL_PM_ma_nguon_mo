<?php
require_once "../config.php";

// Khởi tạo auth
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("../view/login.php");
}

if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/clubs.php");
}

$currentUser = $auth->getCurrentUser();
$club_id = Helper::getPost("club_id");

try {
    $clubFunctions = new ClubFunctions();
    
    // Kiểm tra đã tham gia chưa
    $sql = "SELECT id FROM club_members WHERE club_id = ? AND user_id = ?";
    $stmt = $clubFunctions->db->executeQuery($sql, array($club_id, $currentUser["id"]));
    $existing = $stmt->fetch();
    
    if ($existing) {
        $_SESSION["error"] = "Bạn đã tham gia câu lạc bộ này rồi!";
        Helper::redirect("../view/clubs.php");
    }
    
    // Gửi yêu cầu tham gia
    $sql = "INSERT INTO club_members (club_id, user_id, role, join_date, status) 
            VALUES (?, ?, 'member', CURDATE(), 'pending')";
    $result = $clubFunctions->db->executeQuery($sql, array($club_id, $currentUser["id"]));
    
    if ($result) {
        $_SESSION["success"] = "Đã gửi yêu cầu tham gia! Chờ quản lý CLB duyệt.";
    } else {
        $_SESSION["error"] = "Lỗi khi gửi yêu cầu!";
    }
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra!";
}

Helper::redirect("../view/clubs.php");
?>