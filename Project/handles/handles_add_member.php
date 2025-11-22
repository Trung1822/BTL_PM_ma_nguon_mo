<?php
require_once '../functions/functions_common.php';

if (!isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
    $_SESSION['error'] = "Bạn không có quyền thực hiện hành động này!";
    header("Location: /Project/views/club/views_club_list.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$club_id = (int)$_POST['club_id'];
$user_id = (int)$_POST['user_id'];
$role    = in_array($_POST['role'], ['member', 'vice_president', 'president']) ? $_POST['role'] : 'member';

if ($club_id <= 0 || $user_id <= 0) {
    $_SESSION['error'] = "Dữ liệu không hợp lệ!";
    header("Location: /Project/views/club/views_club_detail.php?id=$club_id");
    exit;
}

// Kiểm tra đã tồn tại chưa
$check = $conn->prepare("SELECT id FROM club_members WHERE club_id = ? AND user_id = ?");
$check->execute([$club_id, $user_id]);
if ($check->fetch()) {
    $_SESSION['error'] = "Sinh viên này đã là thành viên của CLB!";
} else {
    $insert = $conn->prepare("
        INSERT INTO club_members (club_id, user_id, role, status, join_date) 
        VALUES (?, ?, ?, 'active', NOW())
    ");
    $insert->execute([$club_id, $user_id, $role]);
    $_SESSION['success'] = "Đã thêm thành viên thành công!";
}

header("Location: /Project/views/club/views_club_detail.php?id=$club_id");
exit;
?>