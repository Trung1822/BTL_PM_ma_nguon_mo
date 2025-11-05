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

$user_id = Helper::getPost("user_id");
$club_id = Helper::getPost("club_id");
$action = Helper::getPost("action");
$new_role = Helper::getPost("new_role");

if (empty($club_id) || empty($action)) {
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
        $_SESSION["error"] = "Bạn không có quyền thực hiện thao tác này!";
        Helper::redirect("../view/members.php?club_id=" . $club_id);
    }
    
    if ($action == "update_role") {
        if (empty($user_id) || empty($new_role)) {
            $_SESSION["error"] = "Vui lòng chọn vai trò mới!";
            Helper::redirect("../view/members.php?club_id=" . $club_id);
        }
        
        $sql = "SELECT role FROM club_members WHERE user_id = ? AND club_id = ?";
        $stmt = $clubFunctions->db->executeQuery($sql, array($user_id, $club_id));
        $currentRole = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC)['role'] : '';
        
        if ($currentRole == 'president') {
            $_SESSION["error"] = "Không thể thay đổi vai trò của Chủ tịch!";
            Helper::redirect("../view/members.php?club_id=" . $club_id);
        }
        
        $sql = "UPDATE club_members SET role = ? WHERE user_id = ? AND club_id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($new_role, $user_id, $club_id));
        
        if ($result) {
            $_SESSION["success"] = "Đã cập nhật vai trò thành công!";
        } else {
            $_SESSION["error"] = "Lỗi khi cập nhật vai trò!";
        }
    } elseif ($action == "remove") {
        if (empty($user_id)) {
            $_SESSION["error"] = "Thiếu thông tin thành viên!";
            Helper::redirect("../view/members.php?club_id=" . $club_id);
        }
        
        $sql = "SELECT role FROM club_members WHERE user_id = ? AND club_id = ?";
        $stmt = $clubFunctions->db->executeQuery($sql, array($user_id, $club_id));
        $currentRole = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC)['role'] : '';
        
        if ($currentRole == 'president') {
            $_SESSION["error"] = "Không thể xóa Chủ tịch khỏi CLB!";
            Helper::redirect("../view/members.php?club_id=" . $club_id);
        }
        
        $sql = "DELETE FROM club_members WHERE user_id = ? AND club_id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($user_id, $club_id));
        
        if ($result) {
            $_SESSION["success"] = "Đã xóa thành viên khỏi CLB!";
        } else {
            $_SESSION["error"] = "Lỗi khi xóa thành viên!";
        }
    }
    
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra: " . $e->getMessage();
}

Helper::redirect("../view/members.php?club_id=" . $club_id);