<?php
class ClubFunctions {
    public $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Lấy thống kê dashboard
    public function getDashboardStats($userId) {
        $stats = array(
            'total_clubs' => 0,
            'my_clubs' => 0,
            'upcoming_activities' => 0,
            'club_requests' => 0
        );
        
        // Tổng số câu lạc bộ
        $sql = "SELECT COUNT(*) as count FROM clubs WHERE status = 'active'";
        $stmt = $this->db->executeQuery($sql);
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['total_clubs'] = $result['count'];
        }
        
        // Số câu lạc bộ của tôi
        $sql = "SELECT COUNT(DISTINCT club_id) as count FROM club_members 
                WHERE user_id = ? AND status = 'active'";
        $stmt = $this->db->executeQuery($sql, array($userId));
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['my_clubs'] = $result['count'];
        }
        
        // Hoạt động sắp tới
        $sql = "SELECT COUNT(*) as count FROM activities 
                WHERE start_time > NOW() AND status = 'planned'";
        $stmt = $this->db->executeQuery($sql);
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['upcoming_activities'] = $result['count'];
        }
        
        // Yêu cầu tham gia câu lạc bộ (cho club manager)
        $sql = "SELECT COUNT(*) as count FROM club_members cm
                JOIN clubs c ON cm.club_id = c.id
                WHERE c.created_by = ? AND cm.status = 'pending'";
        $stmt = $this->db->executeQuery($sql, array($userId));
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['club_requests'] = $result['count'];
        }
        
        return $stats;
    }
    
    // Lấy danh sách câu lạc bộ
    public function getAllClubs($limit = null) {
        $sql = "SELECT c.*, u.full_name as created_by_name 
                FROM clubs c 
                LEFT JOIN users u ON c.created_by = u.id 
                WHERE c.status = 'active' 
                ORDER BY c.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->db->executeQuery($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }
    
    // Lấy câu lạc bộ của user
    public function getUserClubs($userId) {
        $sql = "SELECT c.*, cm.role as member_role, cm.join_date 
                FROM clubs c 
                JOIN club_members cm ON c.id = cm.club_id 
                WHERE cm.user_id = ? AND cm.status = 'active' 
                ORDER BY cm.join_date DESC";
        
        $stmt = $this->db->executeQuery($sql, array($userId));
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }
    // Lấy hoạt động sắp tới
    public function getUpcomingActivities($limit = 5) {
    $sql = "SELECT a.*, c.name as club_name, c.club_code 
            FROM activities a 
            JOIN clubs c ON a.club_id = c.id 
            WHERE a.start_time > NOW() AND a.status = 'planned' 
            ORDER BY a.start_time ASC 
            LIMIT ?";
    
    $stmt = $this->db->executeQuery($sql, array($limit));
    
    if ($stmt) {
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Found " . count($activities) . " upcoming activities");
        return $activities;
    } else {
        error_log("No upcoming activities found or query failed");
        return array();
    }
}
    
    // Phương thức mới: Lấy CLB theo ID
    public function getClubById($clubId) {
        $sql = "SELECT c.*, u.full_name as created_by_name 
                FROM clubs c 
                LEFT JOIN users u ON c.created_by = u.id 
                WHERE c.id = ?";
        $stmt = $this->db->executeQuery($sql, array($clubId));
        return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    }
    
    // Phương thức mới: Lấy thành viên của CLB
    public function getClubMembers($clubId) {
        $sql = "SELECT cm.*, u.student_id, u.username, u.full_name, u.email, u.faculty 
                FROM club_members cm 
                JOIN users u ON cm.user_id = u.id 
                WHERE cm.club_id = ? AND cm.status = 'active' 
                ORDER BY 
                    CASE cm.role 
                        WHEN 'president' THEN 1 
                        WHEN 'vice_president' THEN 2 
                        WHEN 'secretary' THEN 3 
                        WHEN 'treasurer' THEN 4 
                        ELSE 5 
                    END";
        $stmt = $this->db->executeQuery($sql, array($clubId));
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }
    // Lấy tất cả activities của tất cả CLB - PHIÊN BẢN ĐÃ SỬA
    public function getAllActivities($limit = 10) {
        try {
            // Query đầy đủ với JOIN để lấy club_name
            $sql = "SELECT a.*, c.name as club_name, c.club_code 
                    FROM activities a 
                    JOIN clubs c ON a.club_id = c.id 
                    WHERE c.status = 'active'
                    ORDER BY a.start_time DESC 
                    LIMIT ?";
            $stmt = $this->db->executeQuery($sql, array($limit));
            
            if ($stmt) {
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            return array();
            
        } catch (Exception $e) {
            error_log("Activity query error: " . $e->getMessage());
            return array();
        }
    }
    // Phương thức mới: số yêu cầu tham gia CLB
    public function getPendingRequestsCount($userId, $userRole) {
        $sql = "SELECT COUNT(*) as count FROM club_members cm 
                JOIN clubs c ON cm.club_id = c.id 
                WHERE cm.status = 'pending' 
                AND (c.created_by = ? OR ? = 'admin')";
        $stmt = $this->db->executeQuery($sql, array($userId, $userRole));
        if ($stmt) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'];
        }
        return 0;
}
}
?>