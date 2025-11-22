<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function getRoleName($role) {
    $roles = ['admin' => 'Quản trị viên', 'club_manager' => 'Quản lý CLB', 'student' => 'Sinh viên'];
    return $roles[$role] ?? 'Thành viên';
}
?>