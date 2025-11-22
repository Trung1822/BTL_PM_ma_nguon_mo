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

if ($club_id <= 0 || $user_id <= 0) {
    $_SESSION['error'] = "Dữ liệu không hợp lệ!";
    header("Location: /Project/views/club/views_club_detail.php?id=$club_id");
    exit;
}

// Không cho xóa chính mình (tùy chọn, bạn có thể bỏ nếu muốn)
if ($user_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "Bạn không thể tự đuổi chính mình!";
    header("Location: /Project/views/club/views_club_detail.php?id=$club_id");
    exit;
}

$delete = $conn->prepare("DELETE FROM club_members WHERE club_id = ? AND user_id = ?");
$delete->execute([$club_id, $user_id]);

$_SESSION['success'] = "Đã đuổi thành viên khỏi CLB thành công!";

header("Location: /Project/views/club/views_club_detail.php?id=$club_id");
exit;
?>