<?php
// database.php - KẾT NỐI CSDL CHUẨN
class Database {
    private $host = "localhost";
    private $db_name = "club_management";    
    private $username = "root";
    private $password = "200511";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            echo "Lỗi kết nối CSDL: " . $e->getMessage();
        }
        return $this->conn;
    }
}
?>