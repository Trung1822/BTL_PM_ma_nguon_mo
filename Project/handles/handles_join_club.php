<?php
require_once '../functions/functions_common.php';
if (!isLoggedIn()) {
    $_SESSION['error'] = "Vui lòng đăng nhập!";
    redirect('../../views/auth/views_auth_login.php');
}

$db = new Database();
$conn = $db->getConnection();

$club_id = (int)($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

if ($club_id <= 0) {
    $_SESSION['error'] = "CLB không hợp lệ!";
    redirect('../../views/club/views_club_list.php');
}

// Kiểm tra đã gửi yêu cầu chưa
$stmt = $conn->prepare("SELECT status FROM club_members WHERE club_id = ? AND user_id = ?");
$stmt->execute([$club_id, $user_id]);
$row = $stmt->fetch();

if ($row) {
    if ($row['status'] === 'active') {
        $_SESSION['info'] = "Bạn đã là thành viên của CLB này rồi!";
    } elseif ($row['status'] === 'pending') {
        $_SESSION['info'] = "Yêu cầu tham gia đang chờ duyệt!";
    }
} else {
    $insert = $conn->prepare("INSERT INTO club_members (club_id, user_id, role, status) VALUES (?, ?, 'member', 'pending')");
    $insert->execute([$club_id, $user_id]);
    $_SESSION['success'] = "Đã gửi yêu cầu tham gia CLB thành công!";
}

redirect("../../views/club/views_club_detail.php?id=$club_id");
?>