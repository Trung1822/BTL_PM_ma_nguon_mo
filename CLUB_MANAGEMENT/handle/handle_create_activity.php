<?php
require_once "../config.php";
session_start(); // THÊM DÒNG NÀY

// Khởi tạo auth
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("../view/login.php");
}

if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/activities.php");
}

$currentUser = $auth->getCurrentUser();

// Lấy dữ liệu từ form
$title = Helper::getPost("title");
$description = Helper::getPost("description");
$activity_type = Helper::getPost("activity_type");
$club_id = Helper::getPost("club_id");
$start_time = Helper::getPost("start_time");
$end_time = Helper::getPost("end_time");
$location = Helper::getPost("location");
$max_participants = Helper::getPost("max_participants", 50);

// Kiểm tra dữ liệu bắt buộc
if (empty($title) || empty($activity_type) || empty($club_id) || empty($start_time) || empty($end_time)) {
    $_SESSION["error"] = "Vui lòng điền đầy đủ thông tin bắt buộc!";
    Helper::redirect("../view/activities.php");
}

// Kiểm tra thời gian
$start_datetime = new DateTime($start_time);
$end_datetime = new DateTime($end_time);
$now = new DateTime();

if ($start_datetime <= $now) {
    $_SESSION["error"] = "Thời gian bắt đầu phải sau thời điểm hiện tại!";
    Helper::redirect("../view/activities.php");
}

if ($end_datetime <= $start_datetime) {
    $_SESSION["error"] = "Thời gian kết thúc phải sau thời gian bắt đầu!";
    Helper::redirect("../view/activities.php");
}

try {
    $clubFunctions = new ClubFunctions();
    
    // Kiểm tra quyền tạo hoạt động cho CLB này
    $hasPermission = false;
    
    if ($currentUser["role"] == "admin") {
        // Admin có quyền tạo hoạt động cho mọi CLB
        $hasPermission = true;
    } else {
        // Kiểm tra user có phải là president/vice_president của CLB này không
        $userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
        foreach ($userClubs as $club) {
            if ($club["id"] == $club_id && in_array($club["member_role"], array("president", "vice_president"))) {
                $hasPermission = true;
                break;
            }
        }
    }
    
    if (!$hasPermission) {
        $_SESSION["error"] = "Bạn không có quyền tạo hoạt động cho CLB này!";
        Helper::redirect("../view/activities.php");
    }
    
    // Kiểm tra CLB có tồn tại và đang active không
    $club = $clubFunctions->getClubById($club_id);
    if (!$club || $club["status"] != "active") {
        $_SESSION["error"] = "CLB không tồn tại hoặc chưa được kích hoạt!";
        Helper::redirect("../view/activities.php");
    }
    
    // Tạo hoạt động
    $sql = "INSERT INTO activities (club_id, title, description, activity_type, start_time, end_time, location, max_participants, created_by, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'planned')";

    $params = array(
        $club_id, 
        $title, 
        $description, 
        $activity_type, 
        $start_time, 
        $end_time, 
        $location, 
        $max_participants, 
        $currentUser["id"]
    );
    $result = $clubFunctions->db->executeQuery($sql, $params);
    
    if ($result) {
        $_SESSION["success"] = "Tạo hoạt động thành công!";
    } else {
        $_SESSION["error"] = "Lỗi khi tạo hoạt động!";
    }
    
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra: " . $e->getMessage();
}

Helper::redirect("../view/activities.php");
?>