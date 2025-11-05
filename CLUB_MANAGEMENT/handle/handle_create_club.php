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
if (!in_array($currentUser["role"], array("admin", "club_manager"))) {
    $_SESSION["error"] = "Bạn không có quyền tạo CLB!";
    Helper::redirect("../view/clubs.php");
}

$club_code = Helper::getPost("club_code");
$club_name = Helper::getPost("club_name");
$description = Helper::getPost("description");
$faculty = Helper::getPost("faculty");
$max_members = Helper::getPost("max_members", 50);

// Kiểm tra dữ liệu
if (empty($club_code) || empty($club_name)) {
    $_SESSION["error"] = "Vui lòng điền đầy đủ thông tin!";
    Helper::redirect("../view/clubs.php");
}

try {
    $clubFunctions = new ClubFunctions();
    
    // Nếu là admin thì auto active, còn club_manager thì pending
    $status = ($currentUser["role"] == "admin") ? "active" : "pending";
    
    // Tạo CLB
    $sql = "INSERT INTO clubs (club_code, name, description, faculty, max_members, created_by, established_date, status) 
            VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?)";
    $result = $clubFunctions->db->executeQuery($sql, array($club_code, $club_name, $description, $faculty, $max_members, $currentUser["id"], $status));
    
    if ($result) {
        $club_id = $clubFunctions->db->getConnection()->lastInsertId();
        
        // Tự động thêm người tạo làm president
        $sql = "INSERT INTO club_members (club_id, user_id, role, join_date, status, approved_by) 
                VALUES (?, ?, 'president', CURDATE(), 'active', ?)";
        $clubFunctions->db->executeQuery($sql, array($club_id, $currentUser["id"], $currentUser["id"]));
        
        if ($status == "active") {
            $_SESSION["success"] = "Tạo câu lạc bộ thành công!";
        } else {
            $_SESSION["success"] = "Tạo câu lạc bộ thành công! Đang chờ admin duyệt.";
        }
    } else {
        $_SESSION["error"] = "Lỗi khi tạo câu lạc bộ!";
    }
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra: " . $e->getMessage();
}

Helper::redirect("../view/clubs.php");
?>