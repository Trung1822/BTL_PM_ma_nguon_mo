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

$update = $conn->prepare("UPDATE club_members SET role = ? WHERE club_id = ? AND user_id = ?");
$update->execute([$role, $club_id, $user_id]);

$_SESSION['success'] = "Đã cập nhật vai trò thành công!";

header("Location: /Project/views/club/views_club_detail.php?id=$club_id");
exit;
?>