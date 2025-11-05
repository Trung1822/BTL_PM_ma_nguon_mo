<?php
// config.php - Cấu hình hệ thống quản lý câu lạc bộ
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Cấu hình session an toàn
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Đặt thành 1 nếu dùng HTTPS
ini_set('session.use_strict_mode', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Regenerate session ID để tránh session fixation
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/CLUB_MANAGEMENT');
define('SITE_NAME', 'Hệ thống Quản lý Câu lạc bộ Sinh viên');

// Include các file function
require_once APP_PATH . '/function/database.php';
require_once APP_PATH . '/function/auth.php';
require_once APP_PATH . '/function/helper.php';
require_once APP_PATH . '/function/club_functions.php';
?>