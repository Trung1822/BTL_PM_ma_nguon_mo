<?php
// create_project_fixed.php - Script tạo tự động dự án (ĐÃ FIX LỖI ESCAPE)
$project_name = "BTL_MANAGEMENT";
$base_dir = __DIR__ . '/' . $project_name;

// Tạo cấu trúc thư mục
$dirs = [
    '',
    '/Css',
    '/doc',
    '/function',
    '/handle',
    '/image',
    '/js',
    '/view',
    '/view/component'
];

foreach ($dirs as $dir) {
    $full_path = $base_dir . $dir;
    if (!is_dir($full_path)) {
        mkdir($full_path, 0755, true);
        echo "Created directory: $full_path<br>";
    }
}

// Tạo các file config (ĐÃ REMOVE CÁC DẤU \ THỪA)
$files = [
    '/config.php' => '<?php
// config.php - Cấu hình cơ bản cho ứng dụng
error_reporting(E_ALL);
ini_set("display_errors", 1);
date_default_timezone_set("Asia/Ho_Chi_Minh");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
define("BASE_PATH", dirname(__DIR__));
define("APP_PATH", BASE_PATH . "/BTL_MANAGEMENT");
require_once APP_PATH . "/function/database.php";
require_once APP_PATH . "/function/auth.php";
require_once APP_PATH . "/function/helper.php";
?>',

    '/.htaccess' => 'RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?url=$1 [QSA,L]
<Files ~ "\.(env|log|sql)$">
    Deny from all
</Files>',

    '/function/database.php' => '<?php
class Database {
    private $host = "localhost";
    private $db_name = "btl_management";
    private $username = "root";
    private $password = "";
    private $conn;
    
    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            echo "Lỗi kết nối: " . $e->getMessage();
        }
        return $this->conn;
    }
    
    public function executeQuery($sql, $params = []) {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            error_log("Lỗi query: " . $e->getMessage());
            return false;
        }
    }
}
?>',

    '/function/auth.php' => '<?php
class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function register($username, $email, $password, $role = "user") {
        if ($this->findUserByEmail($email)) {
            return ["success" => false, "message" => "Email đã tồn tại"];
        }
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())";
        $result = $this->db->executeQuery($sql, [$username, $email, $hashedPassword, $role]);
        if ($result) {
            return ["success" => true, "message" => "Đăng ký thành công"];
        }
        return ["success" => false, "message" => "Lỗi đăng ký"];
    }
    
    public function login($email, $password) {
        $user = $this->findUserByEmail($email);
        if ($user && password_verify($password, $user["password"])) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];
            $_SESSION["email"] = $user["email"];
            return ["success" => true, "message" => "Đăng nhập thành công"];
        }
        return ["success" => false, "message" => "Email hoặc mật khẩu không đúng"];
    }
    
    public function logout() {
        session_destroy();
        session_start();
        return ["success" => true, "message" => "Đăng xuất thành công"];
    }
    
    public function isLoggedIn() {
        return isset($_SESSION["user_id"]);
    }
    
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return [
                "id" => $_SESSION["user_id"],
                "username" => $_SESSION["username"],
                "email" => $_SESSION["email"],
                "role" => $_SESSION["role"]
            ];
        }
        return null;
    }
    
    private function findUserByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $this->db->executeQuery($sql, [$email]);
        return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }
}
?>',

    '/function/helper.php' => '<?php
class Helper {
    public static function redirect($url) {
        header("Location: " . $url);
        exit();
    }
    
    public static function showMessage($type, $message) {
        return "<div class=\"alert alert-{$type}\">{$message}</div>";
    }
    
    public static function formatDate($date, $format = "d/m/Y H:i") {
        return date($format, strtotime($date));
    }
    
    public static function sanitize($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }
    
    public static function isPost() {
        return $_SERVER["REQUEST_METHOD"] === "POST";
    }
    
    public static function getPost($key, $default = "") {
        return isset($_POST[$key]) ? self::sanitize($_POST[$key]) : $default;
    }
}
?>',

    '/handle/handle_login.php' => '<?php
require_once "../config.php";
if (Helper::isPost()) {
    $email = Helper::getPost("email");
    $password = Helper::getPost("password");
    $auth = new Auth();
    $result = $auth->login($email, $password);
    if ($result["success"]) {
        Helper::redirect("../view/dashboard.php");
    } else {
        $_SESSION["error"] = $result["message"];
        Helper::redirect("../view/login.php");
    }
}
?>',

    '/handle/handle_register.php' => '<?php
require_once "../config.php";
if (Helper::isPost()) {
    $username = Helper::getPost("username");
    $email = Helper::getPost("email");
    $password = Helper::getPost("password");
    $confirm_password = Helper::getPost("confirm_password");
    if ($password !== $confirm_password) {
        $_SESSION["error"] = "Mật khẩu xác nhận không khớp";
        Helper::redirect("../view/login.php");
    }
    $auth = new Auth();
    $result = $auth->register($username, $email, $password);
    if ($result["success"]) {
        $_SESSION["success"] = $result["message"];
        Helper::redirect("../view/login.php");
    } else {
        $_SESSION["error"] = $result["message"];
        Helper::redirect("../view/login.php");
    }
}
?>',

    '/handle/handle_logout.php' => '<?php
require_once "../config.php";
$auth = new Auth();
$auth->logout();
Helper::redirect("../view/login.php");
?>',

    '/view/header.php' => '<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BTL Management System</title>
    <link rel="stylesheet" href="../Css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <div class="logo">
                <h1>BTL Management</h1>
            </div>
            <nav class="main-nav">
                <?php if (isset($currentUser) && $currentUser): ?>
                    <span>Xin chào, <?php echo $currentUser["username"]; ?></span>
                    <a href="../handle/handle_logout.php">Đăng xuất</a>
                <?php else: ?>
                    <a href="login.php">Đăng nhập</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main>',

    '/view/footer.php' => '    </main>
    <footer class="main-footer">
        <div class="container">
            <p>&copy; 2024 BTL Management System. All rights reserved.</p>
        </div>
    </footer>
    <script src="../js/main.js"></script>
</body>
</html>',

    '/view/index.php' => '<?php
require_once "../config.php";
$auth = new Auth();
if ($auth->isLoggedIn()) {
    Helper::redirect("dashboard.php");
} else {
    Helper::redirect("login.php");
}
?>',

    '/view/login.php' => '<?php
require_once "../config.php";
$auth = new Auth();
if ($auth->isLoggedIn()) {
    Helper::redirect("dashboard.php");
}
?>
<?php include "header.php"; ?>
<div class="login-container">
    <div class="login-form">
        <h2>Đăng Nhập Hệ Thống</h2>
        <?php
        if (isset($_SESSION["error"])) {
            echo Helper::showMessage("danger", $_SESSION["error"]);
            unset($_SESSION["error"]);
        }
        if (isset($_SESSION["success"])) {
            echo Helper::showMessage("success", $_SESSION["success"]);
            unset($_SESSION["success"]);
        }
        ?>
        <form action="../handle/handle_login.php" method="POST">
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Mật khẩu:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary">Đăng Nhập</button>
        </form>
        <p>Chưa có tài khoản? <a href="#" onclick="showRegister()">Đăng ký ngay</a></p>
        
        <div id="registerForm" style="display:none; margin-top:20px; padding:20px; border:1px solid #ddd;">
            <h3>Đăng Ký Tài Khoản</h3>
            <form action="../handle/handle_register.php" method="POST">
                <div class="form-group">
                    <label for="reg_username">Tên người dùng:</label>
                    <input type="text" id="reg_username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="reg_email">Email:</label>
                    <input type="email" id="reg_email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="reg_password">Mật khẩu:</label>
                    <input type="password" id="reg_password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="reg_confirm_password">Xác nhận mật khẩu:</label>
                    <input type="password" id="reg_confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-success">Đăng Ký</button>
            </form>
        </div>
    </div>
</div>
<script>
function showRegister() {
    document.getElementById("registerForm").style.display = "block";
}
</script>
<?php include "footer.php"; ?>',

    '/view/dashboard.php' => '<?php
require_once "../config.php";
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    Helper::redirect("login.php");
}
$currentUser = $auth->getCurrentUser();
?>
<?php include "header.php"; ?>
<div class="dashboard-container">
    <div class="sidebar">
        <?php include "component/sidebar.php"; ?>
    </div>
    <div class="main-content">
        <h1>Dashboard</h1>
        <div class="welcome-message">
            <h2>Chào mừng, <?php echo $currentUser["username"]; ?>!</h2>
            <p>Vai trò: <?php echo $currentUser["role"]; ?></p>
        </div>
        <div class="stats-cards">
            <div class="card">
                <h3>Tổng số dự án</h3>
                <p class="number">3</p>
            </div>
            <div class="card">
                <h3>Công việc của tôi</h3>
                <p class="number">2</p>
            </div>
            <div class="card">
                <h3>Hoàn thành</h3>
                <p class="number">1</p>
            </div>
        </div>
    </div>
</div>
<?php include "footer.php"; ?>',

    '/view/component/sidebar.php' => '<nav class="sidebar-nav">
    <ul>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="#">Dự án</a></li>
        <li><a href="#">Công việc</a></li>
        <li><a href="#">Thành viên</a></li>
        <li><a href="#">Báo cáo</a></li>
        <li><a href="#">Cài đặt</a></li>
    </ul>
</nav>',

    '/Css/style.css' => '* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}
body {
    font-family: "Arial", sans-serif;
    line-height: 1.6;
    color: #333;
    background-color: #f4f4f4;
}
.container {
    width: 90%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
}
.main-header {
    background: #2c3e50;
    color: white;
    padding: 1rem 0;
}
.main-header .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.main-nav a {
    color: white;
    text-decoration: none;
    margin-left: 1rem;
}
.login-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 80vh;
}
.login-form {
    background: white;
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 400px;
}
.form-group {
    margin-bottom: 1rem;
}
.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: bold;
}
.form-group input {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1rem;
}
.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 1rem;
}
.btn-primary {
    background: #3498db;
    color: white;
}
.btn-success {
    background: #27ae60;
    color: white;
}
.alert {
    padding: 0.75rem 1.25rem;
    margin-bottom: 1rem;
    border-radius: 4px;
}
.alert-success {
    color: #155724;
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
}
.alert-danger {
    color: #721c24;
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
}
.dashboard-container {
    display: flex;
    min-height: calc(100vh - 140px);
}
.sidebar {
    width: 250px;
    background: #34495e;
    color: white;
    padding: 1rem;
}
.sidebar-nav ul {
    list-style: none;
}
.sidebar-nav a {
    color: white;
    text-decoration: none;
    display: block;
    padding: 0.5rem 0;
}
.main-content {
    flex: 1;
    padding: 2rem;
}
.stats-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 2rem;
}
.card {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    text-align: center;
}
.card .number {
    font-size: 2rem;
    font-weight: bold;
    color: #3498db;
}
.main-footer {
    background: #2c3e50;
    color: white;
    text-align: center;
    padding: 1rem 0;
}',

    '/js/main.js' => '// JavaScript chính
document.addEventListener("DOMContentLoaded", function() {
    console.log("BTL Management System loaded");
    
    // Xử lý form validation cơ bản
    const forms = document.querySelectorAll("form");
    forms.forEach(form => {
        form.addEventListener("submit", function(e) {
            const requiredFields = this.querySelectorAll("[required]");
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = "red";
                } else {
                    field.style.borderColor = "";
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert("Vui lòng điền đầy đủ thông tin bắt buộc!");
            }
        });
    });
});',

    '/README.md' => '# BTL Management System

Hệ thống quản lý đồ án tốt nghiệp/dự án học tập.

## Cài đặt

1. Copy project vào thư mục htdocs của XAMPP
2. Tạo database `btl_management` và import file `doc/database_schema.sql`
3. Truy cập: `http://localhost/BTL_MANAGEMENT/view/login.php`

## Thông tin đăng nhập mặc định

- Email: admin@btl.com
- Mật khẩu: admin123

## Tính năng

- Đăng ký/Đăng nhập
- Quản lý phiên làm việc
- Dashboard với thống kê
- Giao diện responsive

## Cấu trúc

- `function/` - Business logic
- `handle/` - Form handlers
- `view/` - User interface
- `Css/` - Stylesheets
- `js/` - JavaScript
- `doc/` - Documentation'
];

// Tạo các file
foreach ($files as $file_path => $content) {
    $full_path = $base_dir . $file_path;
    file_put_contents($full_path, $content);
    echo "Created file: $full_path<br>";
}

echo "<h2>✅ Project created successfully!</h2>";
echo "<p><strong>Next steps:</strong></p>";
echo "<ol>";
echo "<li>Run the SQL in MySQL Workbench (file doc/database_schema.sql)</li>";
echo "<li>Access: <a href='http://localhost/BTL_MANAGEMENT/view/login.php'>http://localhost/BTL_MANAGEMENT/view/login.php</a></li>";
echo "<li>Login with: <strong>admin@btl.com</strong> / <strong>admin123</strong></li>";
echo "</ol>";

// Tạo file database schema trong doc folder
$sql_content = "-- BTL Management System Database Schema
-- MySQL Workbench 8.0 CE Compatible

CREATE DATABASE IF NOT EXISTS `btl_management` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `btl_management`;

-- Bảng users
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100),
    `phone` VARCHAR(15),
    `role` ENUM('admin', 'manager', 'user') DEFAULT 'user',
    `status` ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert admin user (password: admin123)
INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `role`) VALUES
('admin', 'admin@btl.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Quản Trị Viên', 'admin'),
('manager1', 'manager@btl.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Trưởng Nhóm A', 'manager'),
('user1', 'user1@btl.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Người Dùng 1', 'user');

SELECT 'Database schema ready for import' as message;";

file_put_contents($base_dir . '/doc/database_schema.sql', $sql_content);
echo "Created file: " . $base_dir . "/doc/database_schema.sql<br>";
?>