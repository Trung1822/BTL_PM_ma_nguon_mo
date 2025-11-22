<?php
require_once __DIR__ . '/functions_common.php';

class Auth {
    private $db;
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    public function login($username, $password) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        if (!$user) return ["success" => false, "message" => "Tài khoản không tồn tại!"];
        $hash = $user['password'];
        if (password_verify($password, $hash) || $hash === $password) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'] ?? $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['avatar'] = $user['avatar'] ?? 'default.png';
            return ["success" => true];
        }
        return ["success" => false, "message" => "Sai mật khẩu!"];
    }
}
?>