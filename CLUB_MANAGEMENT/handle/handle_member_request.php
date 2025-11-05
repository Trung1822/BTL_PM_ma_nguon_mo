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
$clubFunctions = new ClubFunctions();

$request_id = Helper::getPost("request_id");
$action = Helper::getPost("action");
$club_id = Helper::getPost("club_id");

if (empty($request_id) || empty($action) || empty($club_id)) {
    $_SESSION["error"] = "Thiếu thông tin cần thiết!";
    Helper::redirect("../view/members.php");
}

try {
    $hasPermission = false;
    
    if ($currentUser["role"] == "admin") {
        $hasPermission = true;
    } else {
        $userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
        foreach ($userClubs as $club) {
            if ($club["id"] == $club_id && in_array($club["member_role"], array("president", "vice_president"))) {
                $hasPermission = true;
                break;
            }
        }
    }
    
    if (!$hasPermission) {
        $_SESSION["error"] = "Bạn không có quyền xử lý yêu cầu này!";
        Helper::redirect("../view/members.php?club_id=" . $club_id);
    }
    
    $sql = "SELECT cm.* FROM club_members cm WHERE cm.id = ?";
    $stmt = $clubFunctions->db->executeQuery($sql, array($request_id));
    $request = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    
    if (!$request) {
        $_SESSION["error"] = "Yêu cầu không tồn tại!";
        Helper::redirect("../view/members.php?club_id=" . $club_id);
    }
    
    if ($action == "approve") {
        $sql = "UPDATE club_members SET status = 'active', join_date = NOW() WHERE id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($request_id));
        
        if ($result) {
            $_SESSION["success"] = "Đã chấp nhận yêu cầu tham gia!";
        } else {
            $_SESSION["error"] = "Lỗi khi chấp nhận yêu cầu!";
        }
    } elseif ($action == "reject") {
        $sql = "DELETE FROM club_members WHERE id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($request_id));
        
        if ($result) {
            $_SESSION["success"] = "Đã từ chối yêu cầu tham gia!";
        } else {
            $_SESSION["error"] = "Lỗi khi từ chối yêu cầu!";
        }
    }
    
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra: " . $e->getMessage();
}

Helper::redirect("../view/members.php?club_id=" . $club_id);