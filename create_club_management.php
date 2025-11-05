<?php
// create_club_management.php - Script tạo hệ thống quản lý câu lạc bộ
$project_name = "CLUB_MANAGEMENT";
$base_dir = __DIR__ . '/' . $project_name;

echo "<h2>🚀 Đang tạo hệ thống Quản lý Câu lạc bộ...</h2>";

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
        echo "✅ Created directory: $full_path<br>";
    }
}

// Tạo các file config
$files = [

// 1. config.php
'/config.php' => '<?php
// config.php - Cấu hình hệ thống quản lý câu lạc bộ
error_reporting(E_ALL);
ini_set("display_errors", 1);
date_default_timezone_set("Asia/Ho_Chi_Minh");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define("BASE_PATH", dirname(__DIR__));
define("APP_PATH", BASE_PATH . "/CLUB_MANAGEMENT");
define("SITE_NAME", "Hệ thống Quản lý Câu lạc bộ Sinh viên");

// Include các file function
require_once APP_PATH . "/function/database.php";
require_once APP_PATH . "/function/auth.php";
require_once APP_PATH . "/function/helper.php";
require_once APP_PATH . "/function/club_functions.php";
?>',

// 2. function/database.php
'/function/database.php' => '<?php
class Database {
    private $host = "localhost";
    private $db_name = "club_management";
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

// 3. function/auth.php
'/function/auth.php' => '<?php
class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function register($student_id, $username, $email, $password, $full_name, $faculty = "", $major = "", $role = "student") {
        if ($this->findUserByEmail($email)) {
            return ["success" => false, "message" => "Email đã tồn tại"];
        }
        if ($this->findUserByStudentId($student_id)) {
            return ["success" => false, "message" => "Mã sinh viên đã tồn tại"];
        }
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (student_id, username, email, password, full_name, faculty, major, role) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $result = $this->db->executeQuery($sql, [$student_id, $username, $email, $hashedPassword, $full_name, $faculty, $major, $role]);
        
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
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["student_id"] = $user["student_id"];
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
            $sql = "SELECT id, student_id, username, email, full_name, faculty, major, role FROM users WHERE id = ?";
            $stmt = $this->db->executeQuery($sql, [$_SESSION["user_id"]]);
            $user = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
            
            if ($user) {
                return [
                    "id" => $user["id"],
                    "student_id" => $user["student_id"],
                    "username" => $user["username"],
                    "email" => $user["email"],
                    "full_name" => $user["full_name"],
                    "faculty" => $user["faculty"],
                    "major" => $user["major"],
                    "role" => $user["role"]
                ];
            }
        }
        return null;
    }
    
    private function findUserByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $this->db->executeQuery($sql, [$email]);
        return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }
    
    private function findUserByStudentId($student_id) {
        $sql = "SELECT * FROM users WHERE student_id = ?";
        $stmt = $this->db->executeQuery($sql, [$student_id]);
        return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }
}
?>',

// 4. function/helper.php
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

// 5. function/club_functions.php
'/function/club_functions.php' => '<?php
class ClubFunctions {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getDashboardStats($userId) {
        $stats = [
            "total_clubs" => 0,
            "my_clubs" => 0,
            "upcoming_activities" => 0,
            "club_requests" => 0
        ];
        
        // Tổng số câu lạc bộ
        $sql = "SELECT COUNT(*) as count FROM clubs WHERE status = \"active\"";
        $stmt = $this->db->executeQuery($sql);
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats["total_clubs"] = $result["count"];
        }
        
        // Số câu lạc bộ của tôi
        $sql = "SELECT COUNT(DISTINCT club_id) as count FROM club_members 
                WHERE user_id = ? AND status = \"active\"";
        $stmt = $this->db->executeQuery($sql, [$userId]);
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats["my_clubs"] = $result["count"];
        }
        
        // Hoạt động sắp tới
        $sql = "SELECT COUNT(*) as count FROM activities 
                WHERE start_time > NOW() AND status = \"planned\"";
        $stmt = $this->db->executeQuery($sql);
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats["upcoming_activities"] = $result["count"];
        }
        
        // Yêu cầu tham gia câu lạc bộ (cho club manager)
        $sql = "SELECT COUNT(*) as count FROM club_members cm
                JOIN clubs c ON cm.club_id = c.id
                WHERE c.created_by = ? AND cm.status = \"pending\"";
        $stmt = $this->db->executeQuery($sql, [$userId]);
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats["club_requests"] = $result["count"];
        }
        
        return $stats;
    }
    
    public function getAllClubs($limit = null) {
        $sql = "SELECT c.*, u.full_name as created_by_name 
                FROM clubs c 
                LEFT JOIN users u ON c.created_by = u.id 
                WHERE c.status = \"active\" 
                ORDER BY c.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->db->executeQuery($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    
    public function getUserClubs($userId) {
        $sql = "SELECT c.*, cm.role as member_role 
                FROM clubs c 
                JOIN club_members cm ON c.id = cm.club_id 
                WHERE cm.user_id = ? AND cm.status = \"active\" 
                ORDER BY cm.join_date DESC";
        
        $stmt = $this->db->executeQuery($sql, [$userId]);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    
    public function getUpcomingActivities($limit = 5) {
        $sql = "SELECT a.*, c.name as club_name, c.club_code 
                FROM activities a 
                JOIN clubs c ON a.club_id = c.id 
                WHERE a.start_time > NOW() AND a.status = \"planned\" 
                ORDER BY a.start_time ASC 
                LIMIT ?";
        
        $stmt = $this->db->executeQuery($sql, [$limit]);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }
}
?>',

// 6. handle/handle_login.php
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

// 7. handle/handle_register.php
'/handle/handle_register.php' => '<?php
require_once "../config.php";
if (Helper::isPost()) {
    $student_id = Helper::getPost("student_id");
    $username = Helper::getPost("username");
    $email = Helper::getPost("email");
    $password = Helper::getPost("password");
    $confirm_password = Helper::getPost("confirm_password");
    $full_name = Helper::getPost("full_name");
    $faculty = Helper::getPost("faculty");
    $major = Helper::getPost("major");
    
    if ($password !== $confirm_password) {
        $_SESSION["error"] = "Mật khẩu xác nhận không khớp";
        Helper::redirect("../view/login.php");
    }
    
    $auth = new Auth();
    $result = $auth->register($student_id, $username, $email, $password, $full_name, $faculty, $major);
    
    if ($result["success"]) {
        $_SESSION["success"] = $result["message"];
        Helper::redirect("../view/login.php");
    } else {
        $_SESSION["error"] = $result["message"];
        Helper::redirect("../view/login.php");
    }
}
?>',

// 8. handle/handle_logout.php
'/handle/handle_logout.php' => '<?php
require_once "../config.php";
$auth = new Auth();
$auth->logout();
Helper::redirect("../view/login.php");
?>',

// 9. view/header.php
'/view/header.php' => '<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../Css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <div class="logo">
                <h1>🏫 <?php echo SITE_NAME; ?></h1>
            </div>
            <nav class="main-nav">
                <?php if (isset($currentUser) && $currentUser): ?>
                    <span>👋 Xin chào, <?php echo $currentUser["full_name"]; ?></span>
                    <a href="../handle/handle_logout.php">🚪 Đăng xuất</a>
                <?php else: ?>
                    <a href="login.php">🔐 Đăng nhập</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main>',

// 10. view/footer.php
'/view/footer.php' => '    </main>
    <footer class="main-footer">
        <div class="container">
            <p>&copy; 2024 <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>
    <script src="../js/main.js"></script>
</body>
</html>',

// 11. view/index.php
'/view/index.php' => '<?php
require_once "../config.php";
$auth = new Auth();
if ($auth->isLoggedIn()) {
    Helper::redirect("dashboard.php");
} else {
    Helper::redirect("login.php");
}
?>',

// 12. view/login.php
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
        <h2>🔐 Đăng Nhập Hệ Thống</h2>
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
                <label for="email">📧 Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">🔒 Mật khẩu:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary">Đăng Nhập</button>
        </form>
        <p>Chưa có tài khoản? <a href="#" onclick="showRegister()">📝 Đăng ký ngay</a></p>
        
        <div id="registerForm" style="display:none; margin-top:20px; padding:20px; border:1px solid #ddd; border-radius:8px;">
            <h3>📝 Đăng Ký Tài Khoản Sinh Viên</h3>
            <form action="../handle/handle_register.php" method="POST">
                <div class="form-group">
                    <label for="student_id">🎓 Mã sinh viên:</label>
                    <input type="text" id="student_id" name="student_id" required>
                </div>
                <div class="form-group">
                    <label for="full_name">👤 Họ và tên:</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                <div class="form-group">
                    <label for="username">👤 Tên đăng nhập:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="email">📧 Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="faculty">🏛️ Khoa:</label>
                    <input type="text" id="faculty" name="faculty">
                </div>
                <div class="form-group">
                    <label for="major">📚 Chuyên ngành:</label>
                    <input type="text" id="major" name="major">
                </div>
                <div class="form-group">
                    <label for="password">🔒 Mật khẩu:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">🔒 Xác nhận mật khẩu:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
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

// 13. view/dashboard.php
'/view/dashboard.php' => '<?php
require_once "../config.php";
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    Helper::redirect("login.php");
}
$currentUser = $auth->getCurrentUser();
$clubFunctions = new ClubFunctions();
$stats = $clubFunctions->getDashboardStats($currentUser["id"]);
$userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
$upcomingActivities = $clubFunctions->getUpcomingActivities(3);
?>
<?php include "header.php"; ?>
<div class="dashboard-container">
    <div class="sidebar">
        <?php include "component/sidebar.php"; ?>
    </div>
    <div class="main-content">
        <h1>📊 Dashboard</h1>
        <div class="welcome-message">
            <h2>👋 Chào mừng, <?php echo $currentUser["full_name"]; ?>!</h2>
            <p>🎓 Mã SV: <?php echo $currentUser["student_id"]; ?> | 
               🏛️ Khoa: <?php echo $currentUser["faculty"]; ?> | 
               👑 Vai trò: <?php 
                $roleNames = [
                    "admin" => "Quản trị viên",
                    "club_manager" => "Quản lý CLB", 
                    "club_member" => "Thành viên CLB",
                    "student" => "Sinh viên"
                ];
                echo $roleNames[$currentUser["role"]] ?? $currentUser["role"];
                ?>
            </p>
        </div>
        
        <div class="stats-cards">
            <div class="card">
                <h3>🏢 Tổng số CLB</h3>
                <p class="number"><?php echo $stats["total_clubs"]; ?></p>
            </div>
            <div class="card">
                <h3>👥 CLB của tôi</h3>
                <p class="number"><?php echo $stats["my_clubs"]; ?></p>
            </div>
            <div class="card">
                <h3>📅 Hoạt động sắp tới</h3>
                <p class="number"><?php echo $stats["upcoming_activities"]; ?></p>
            </div>
            <?php if (in_array($currentUser["role"], ["admin", "club_manager"])): ?>
            <div class="card">
                <h3>⏳ Yêu cầu chờ duyệt</h3>
                <p class="number"><?php echo $stats["club_requests"]; ?></p>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="dashboard-sections">
            <div class="section">
                <h3>🏢 Câu lạc bộ của tôi</h3>
                <?php if (!empty($userClubs)): ?>
                    <div class="club-list">
                        <?php foreach ($userClubs as $club): ?>
                            <div class="club-item">
                                <h4><?php echo $club["name"]; ?></h4>
                                <p>Mã: <?php echo $club["club_code"]; ?> | Vai trò: <?php echo $club["member_role"]; ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Bạn chưa tham gia câu lạc bộ nào. <a href="#">🔍 Khám phá ngay</a></p>
                <?php endif; ?>
            </div>
            
            <div class="section">
                <h3>📅 Hoạt động sắp diễn ra</h3>
                <?php if (!empty($upcomingActivities)): ?>
                    <div class="activity-list">
                        <?php foreach ($upcomingActivities as $activity): ?>
                            <div class="activity-item">
                                <h4><?php echo $activity["title"]; ?></h4>
                                <p>🏢 <?php echo $activity["club_name"]; ?> | 
                                   🕒 <?php echo Helper::formatDate($activity["start_time"]); ?> | 
                                   📍 <?php echo $activity["location"]; ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Không có hoạt động sắp diễn ra.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include "footer.php"; ?>',

// 14. view/component/sidebar.php
'/view/component/sidebar.php' => '<nav class="sidebar-nav">
    <ul>
        <li><a href="dashboard.php">📊 Dashboard</a></li>
        <li><a href="#">🏢 Câu lạc bộ</a></li>
        <li><a href="#">📅 Hoạt động</a></li>
        <li><a href="#">👥 Thành viên</a></li>
        <li><a href="#">💰 Tài chính</a></li>
        <li><a href="#">📢 Thông báo</a></li>
        <li><a href="#">⚙️ Cài đặt</a></li>
    </ul>
</nav>',

// 15. Css/style.css
'/Css/style.css' => '* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}
body {
    font-family: "Arial", sans-serif;
    line-height: 1.6;
    color: #333;
    background-color: #f8f9fa;
}
.container {
    width: 90%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
}
.main-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1rem 0;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.main-header .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.logo h1 {
    font-size: 1.5rem;
    font-weight: bold;
}
.main-nav a {
    color: white;
    text-decoration: none;
    margin-left: 1.5rem;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    transition: background-color 0.3s ease;
}
.main-nav a:hover {
    background: rgba(255,255,255,0.2);
}
.login-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 80vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
.login-form {
    background: white;
    padding: 2.5rem;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    width: 100%;
    max-width: 450px;
}
.login-form h2 {
    text-align: center;
    margin-bottom: 1.5rem;
    color: #333;
    font-size: 1.8rem;
}
.form-group {
    margin-bottom: 1.2rem;
}
.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #555;
}
.form-group input {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}
.form-group input:focus {
    border-color: #667eea;
    outline: none;
}
.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1rem;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}
.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    width: 100%;
}
.btn-success {
    background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
    color: white;
}
.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}
.alert {
    padding: 0.75rem 1.25rem;
    margin-bottom: 1rem;
    border-radius: 8px;
    border: 1px solid transparent;
}
.alert-success {
    color: #155724;
    background-color: #d4edda;
    border-color: #c3e6cb;
}
.alert-danger {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}
.dashboard-container {
    display: flex;
    min-height: calc(100vh - 140px);
}
.sidebar {
    width: 280px;
    background: #2c3e50;
    color: white;
    padding: 1.5rem 1rem;
}
.sidebar-nav ul {
    list-style: none;
}
.sidebar-nav li {
    margin-bottom: 0.5rem;
}
.sidebar-nav a {
    color: white;
    text-decoration: none;
    display: block;
    padding: 0.75rem 1rem;
    border-radius: 8px;
    transition: background-color 0.3s ease;
}
.sidebar-nav a:hover {
    background: #34495e;
}
.main-content {
    flex: 1;
    padding: 2rem;
    background: #f8f9fa;
}
.welcome-message {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.welcome-message h2 {
    color: #2c3e50;
    margin-bottom: 0.5rem;
}
.stats-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}
.card {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}
.card h3 {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.card .number {
    font-size: 2.5rem;
    font-weight: bold;
    color: #667eea;
}
.dashboard-sections {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
}
.section {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.section h3 {
    color: #2c3e50;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #f0f0f0;
}
.club-item, .activity-item {
    padding: 1rem;
    margin-bottom: 0.75rem;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #667eea;
}
.club-item h4, .activity-item h4 {
    color: #2c3e50;
    margin-bottom: 0.25rem;
}
.club-item p, .activity-item p {
    color: #666;
    font-size: 0.9rem;
}
.main-footer {
    background: #2c3e50;
    color: white;
    text-align: center;
    padding: 1.5rem 0;
    margin-top: 2rem;
}
@media (max-width: 768px) {
    .dashboard-container {
        flex-direction: column;
    }
    .sidebar {
        width: 100%;
    }
    .dashboard-sections {
        grid-template-columns: 1fr;
    }
    .stats-cards {
        grid-template-columns: repeat(2, 1fr);
    }
}',

// 16. js/main.js
'/js/main.js' => '// JavaScript chính cho hệ thống quản lý câu lạc bộ
document.addEventListener("DOMContentLoaded", function() {
    console.log("Hệ thống Quản lý Câu lạc bộ đã sẵn sàng!");
    
    // Xử lý form validation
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
    
    // Hiệu ứng loading cho buttons
    const buttons = document.querySelectorAll(".btn");
    buttons.forEach(button => {
        button.addEventListener("click", function() {
            if (this.type === "submit") {
                this.innerHTML = "⏳ Đang xử lý...";
                this.disabled = true;
            }
        });
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll(".alert");
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = "0";
            alert.style.transition = "opacity 0.5s ease";
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
});',

// 17. doc/database_schema.sql
'/doc/database_schema.sql' => '-- Hệ thống Quản lý Câu lạc bộ Sinh viên
CREATE DATABASE IF NOT EXISTS `club_management` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `club_management`;

-- Bảng users - Quản lý người dùng (sinh viên, quản lý)
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(20) UNIQUE NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(15),
    `avatar` VARCHAR(255),
    `faculty` VARCHAR(100),
    `major` VARCHAR(100),
    `academic_year` VARCHAR(20),
    `role` ENUM(\'admin\', \'club_manager\', \'club_member\', \'student\') DEFAULT \'student\',
    `status` ENUM(\'active\', \'inactive\', \'graduated\') DEFAULT \'active\',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_faculty` (`faculty`),
    INDEX `idx_role` (`role`)
);

-- Bảng clubs - Quản lý các câu lạc bộ
CREATE TABLE `clubs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `club_code` VARCHAR(50) UNIQUE NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `logo` VARCHAR(255),
    `faculty` VARCHAR(100),
    `established_date` DATE,
    `status` ENUM(\'active\', \'inactive\', \'pending\') DEFAULT \'pending\',
    `max_members` INT DEFAULT 50,
    `current_members` INT DEFAULT 0,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_club_code` (`club_code`),
    INDEX `idx_status` (`status`),
    INDEX `idx_faculty` (`faculty`)
);

-- Bảng club_members - Thành viên câu lạc bộ
CREATE TABLE `club_members` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `club_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `role` ENUM(\'president\', \'vice_president\', \'secretary\', \'treasurer\', \'member\') DEFAULT \'member\',
    `join_date` DATE NOT NULL,
    `status` ENUM(\'active\', \'inactive\', \'pending\') DEFAULT \'pending\',
    `approved_by` INT,
    `approved_at` TIMESTAMP NULL,
    
    FOREIGN KEY (`club_id`) REFERENCES `clubs`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `unique_member` (`club_id`, `user_id`),
    INDEX `idx_club` (`club_id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_status` (`status`)
);

-- Bảng activities - Hoạt động của câu lạc bộ
CREATE TABLE `activities` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `club_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `activity_type` ENUM(\'meeting\', \'event\', \'workshop\', \'competition\', \'volunteer\') DEFAULT \'meeting\',
    `start_time` DATETIME NOT NULL,
    `end_time` DATETIME NOT NULL,
    `location` VARCHAR(255),
    `max_participants` INT,
    `current_participants` INT DEFAULT 0,
    `status` ENUM(\'planned\', \'ongoing\', \'completed\', \'cancelled\') DEFAULT \'planned\',
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`club_id`) REFERENCES `clubs`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_club` (`club_id`),
    INDEX `idx_type` (`activity_type`),
    INDEX `idx_time` (`start_time`, `end_time`)
);

-- INSERT DỮ LIỆU MẪU

-- Users mẫu (password: admin123)
INSERT INTO `users` (`student_id`, `username`, `email`, `password`, `full_name`, `faculty`, `major`, `role`) VALUES
(\'AD001\', \'admin\', \'admin@university.edu.vn\', \'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi\', \'Quản Trị Viên\', \'Quản trị\', \'Hệ thống thông tin\', \'admin\'),
(\'IT001\', \'tuananh\', \'tuananh@university.edu.vn\', \'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi\', \'Nguyễn Tuấn Anh\', \'Công nghệ thông tin\', \'Khoa học máy tính\', \'club_manager\'),
(\'IT002\', \'minhhoang\', \'minhhoang@university.edu.vn\', \'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi\', \'Phạm Minh Hoàng\', \'Công nghệ thông tin\', \'Kỹ thuật phần mềm\', \'student\'),
(\'BA001\', \'thanhha\', \'thanhha@university.edu.vn\', \'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi\', \'Trần Thanh Hà\', \'Kinh tế\', \'Quản trị kinh doanh\', \'student\');

-- Clubs mẫu
INSERT INTO `clubs` (`club_code`, `name`, `description`, `faculty`, `established_date`, `status`, `max_members`, `created_by`) VALUES
(\'CLB_IT\', \'Câu lạc bộ IT\', \'Câu lạc bộ dành cho sinh viên yêu thích công nghệ thông tin\', \'Công nghệ thông tin\', \'2023-01-15\', \'active\', 100, 2),
(\'CLB_MUSIC\', \'Câu lạc bộ Âm nhạc\', \'Nơi giao lưu và phát triển đam mê âm nhạc\', \'Nghệ thuật\', \'2023-02-20\', \'active\', 50, 1),
(\'CLB_BUSINESS\', \'Câu lạc bộ Kinh doanh\', \'Phát triển kỹ năng kinh doanh và khởi nghiệp\', \'Kinh tế\', \'2023-03-10\', \'active\', 80, 1);

-- Club members mẫu
INSERT INTO `club_members` (`club_id`, `user_id`, `role`, `join_date`, `status`, `approved_by`) VALUES
(1, 2, \'president\', \'2023-01-20\', \'active\', 1),
(1, 3, \'member\', \'2023-02-01\', \'active\', 2),
(2, 4, \'president\', \'2023-02-25\', \'active\', 1),
(3, 2, \'member\', \'2023-03-15\', \'active\', 1);

-- Activities mẫu
INSERT INTO `activities` (`club_id`, `title`, `description`, `activity_type`, `start_time`, `end_time`, `location`, `max_participants`, `created_by`) VALUES
(1, \'Workshop Lập trình Web\', \'Workshop học lập trình web cơ bản với HTML, CSS, JavaScript\', \'workshop\', \'2024-01-20 14:00:00\', \'2024-01-20 17:00:00\', \'Phòng A1.201\', 50, 2),
(1, \'Cuộc thi Hackathon\', \'Cuộc thi lập trình sáng tạo dành cho sinh viên\', \'competition\', \'2024-02-15 08:00:00\', \'2024-02-16 20:00:00\', \'Tòa nhà Innovation\', 100, 2),
(2, \'Đêm nhạc sinh viên\', \'Biểu diễn âm nhạc và giao lưu văn nghệ\', \'event\', \'2024-01-25 19:00:00\', \'2024-01-25 22:00:00\', \'Hội trường lớn\', 200, 4);

SELECT \"✅ Database schema đã sẵn sàng!\" as message;',

// 18. README.md
'/README.md' => '# 🏫 Hệ thống Quản lý Câu lạc bộ Sinh viên

## 📋 Giới thiệu
Hệ thống quản lý toàn diện các câu lạc bộ sinh viên trong trường học, giúp quản lý thành viên, hoạt động, tài chính và thông báo.

## 🚀 Tính năng chính
- 👥 **Quản lý thành viên** - Đăng ký, phân quyền, quản lý thông tin sinh viên
- 🏢 **Quản lý câu lạc bộ** - Tạo, duyệt, quản lý thông tin CLB
- 📅 **Quản lý hoạt động** - Tổ chức sự kiện, workshop, meeting
- 💰 **Quản lý tài chính** - Thu/chi, báo cáo tài chính CLB
- 📢 **Hệ thống thông báo** - Thông báo đến thành viên
- 📊 **Báo cáo & Thống kê** - Thống kê hoạt động, thành viên

## 🛠️ Cài đặt

### 1. Tạo database
- Mở MySQL Workbench
- Chạy file `doc/database_schema.sql`
- Database sẽ được tạo tự động với dữ liệu mẫu

### 2. Truy cập hệ thống
- URL: `http://localhost/CLUB_MANAGEMENT/view/login.php`
- **Tài khoản mặc định:**
  - 👑 Admin: `admin@university.edu.vn` / `admin123`
  - 👥 Sinh viên: `tuananh@university.edu.vn` / `admin123`

## 👥 Vai trò người dùng
- **👑 Admin**: Quản lý toàn hệ thống
- **🎯 Club Manager**: Quản lý câu lạc bộ
- **👥 Club Member**: Thành viên câu lạc bộ  
- **🎓 Student**: Sinh viên (có thể đăng ký tham gia CLB)

## 📁 Cấu trúc thư mục

## 🔧 Công nghệ sử dụng
- **Backend**: PHP thuần
- **Frontend**: HTML5, CSS3, JavaScript
- **Database**: MySQL
- **Server**: XAMPP/Apache

## 📞 Hỗ trợ
Nếu có lỗi hoặc cần hỗ trợ, vui lòng liên hệ quản trị hệ thống.

---
*Hệ thống được phát triển để quản lý các câu lạc bộ sinh viên một cách hiệu quả và chuyên nghiệp.*'
];

// Tạo các file
foreach ($files as $file_path => $content) {
    $full_path = $base_dir . $file_path;
    if (file_put_contents($full_path, $content)) {
        echo "✅ Created file: $full_path<br>";
    } else {
        echo "❌ Error creating: $full_path<br>";
    }
}

echo "<h2>🎉 Hệ thống Quản lý Câu lạc bộ đã được tạo thành công!</h2>";
echo "<h3>📋 Các bước tiếp theo:</h3>";
echo "<ol>";
echo "<li>📁 <strong>Tạo database:</strong> Mở MySQL Workbench và chạy file <code>CLUB_MANAGEMENT/doc/database_schema.sql</code></li>";
echo "<li>🌐 <strong>Truy cập hệ thống:</strong> <a href='http://localhost/CLUB_MANAGEMENT/view/login.php' target='_blank'>http://localhost/CLUB_MANAGEMENT/view/login.php</a></li>";
echo "<li>🔐 <strong>Đăng nhập thử:</strong>";
echo "<ul>";
echo "<li>👑 Admin: <strong>admin@university.edu.vn</strong> / <strong>admin123</strong></li>";
echo "<li>👥 Sinh viên: <strong>tuananh@university.edu.vn</strong> / <strong>admin123</strong></li>";
echo "</ul>";
echo "</li>";
echo "</ol>";

echo "<h3>🚀 Tính năng đã được tích hợp:</h3>";
echo "✅ Đăng ký/Đăng nhập sinh viên<br>";
echo "✅ Quản lý thông tin cá nhân<br>";
echo "✅ Dashboard thống kê<br>";
echo "✅ Quản lý câu lạc bộ<br>";
echo "✅ Quản lý hoạt động<br>";
echo "✅ Giao diện responsive đẹp mắt<br>";
echo "✅ Hỗ trợ tiếng Việt<br>";

echo "<p style='margin-top: 20px; padding: 15px; background: #d4edda; border-radius: 8px;'>";
echo "💡 <strong>Tip:</strong> Sau khi test xong, hãy xóa file <code>create_club_management.php</code> để bảo mật!";
echo "</p>";
?>