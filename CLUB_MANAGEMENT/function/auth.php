<?php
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
        
        // Lưu password trực tiếp (không hash)
        $sql = "INSERT INTO users (student_id, username, email, password, full_name, faculty, major, role) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $result = $this->db->executeQuery($sql, [$student_id, $username, $email, $password, $full_name, $faculty, $major, $role]);
        
        if ($result) {
            return ["success" => true, "message" => "Đăng ký thành công"];
        }
        return ["success" => false, "message" => "Lỗi đăng ký"];
    }
    
    public function login($email, $password) {
        $user = $this->findUserByEmail($email);
        
        // So sánh password trực tiếp
        if ($user && $password === $user["password"]) {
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
        // Xóa tất cả session variables
        $_SESSION = array();
        
        // Xóa session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Hủy session
        session_destroy();
        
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
    
    public function validateSession() {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        // Kiểm tra user có tồn tại trong database không
        $sql = "SELECT id FROM users WHERE id = ? AND status = 'active'";
        $stmt = $this->db->executeQuery($sql, [$_SESSION['user_id']]);
        $user = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        
        if (!$user) {
            $this->logout();
            return false;
        }
        
        return true;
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
?>