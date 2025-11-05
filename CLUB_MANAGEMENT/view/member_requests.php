<?php
require_once "../config.php";
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("login.php");
}

$currentUser = $auth->getCurrentUser();
// Chỉ admin và club manager mới được truy cập
if (!in_array($currentUser["role"], array("admin", "club_manager"))) {
    $_SESSION["error"] = "Bạn không có quyền truy cập trang này!";
    Helper::redirect("dashboard.php");
}

$clubFunctions = new ClubFunctions();

// Xử lý duyệt/từ chối yêu cầu tham gia
if (isset($_POST["action"])) {
    $request_id = Helper::getPost("request_id");
    $action = Helper::getPost("action");
    
    if ($action == "approve") {
        $sql = "UPDATE club_members SET status = 'active', approved_by = ?, approved_at = NOW() WHERE id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($currentUser["id"], $request_id));
        if ($result) {
            $_SESSION["success"] = "Đã duyệt yêu cầu tham gia!";
        }
    } elseif ($action == "reject") {
        $sql = "UPDATE club_members SET status = 'inactive', approved_by = ?, approved_at = NOW() WHERE id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($currentUser["id"], $request_id));
        if ($result) {
            $_SESSION["success"] = "Đã từ chối yêu cầu tham gia!";
        }
    }
    
    Helper::redirect("member_requests.php");
}

// Lấy danh sách yêu cầu tham gia chờ duyệt
$sql = "SELECT cm.id as request_id, cm.join_date, cm.role, 
               u.id as user_id, u.student_id, u.username, u.full_name, u.email, u.faculty,
               c.id as club_id, c.name as club_name, c.club_code,
               creator.username as club_creator
        FROM club_members cm 
        JOIN users u ON cm.user_id = u.id 
        JOIN clubs c ON cm.club_id = c.id 
        JOIN users creator ON c.created_by = creator.id
        WHERE cm.status = 'pending' 
        AND (c.created_by = ? OR ? = 'admin')
        ORDER BY cm.join_date DESC";
        
$stmt = $clubFunctions->db->executeQuery($sql, array($currentUser["id"], $currentUser["role"]));
$pendingRequests = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
?>
<?php include "header.php"; ?>
<div class="dashboard-container">
    <div class="sidebar">
        <?php include "component/sidebar.php"; ?>
    </div>
    <div class="main-content">
        <div class="page-header">
            <h1>📨 Yêu Cầu Tham Gia CLB</h1>
            <a href="dashboard.php" class="btn btn-secondary">← Quay lại Dashboard</a>
        </div>

        <!-- Hiển thị thông báo -->
        <?php
        if (isset($_SESSION["error"])) {
            echo '<div class="alert alert-danger">' . $_SESSION["error"] . '</div>';
            unset($_SESSION["error"]);
        }
        if (isset($_SESSION["success"])) {
            echo '<div class="alert alert-success">' . $_SESSION["success"] . '</div>';
            unset($_SESSION["success"]);
        }
        ?>

        <div class="section">
            <h3>📋 Danh sách yêu cầu chờ duyệt (<?php echo count($pendingRequests); ?>)</h3>
            
            <?php if (!empty($pendingRequests)): ?>
                <div class="requests-list">
                    <?php foreach ($pendingRequests as $request): ?>
                        <div class="request-card">
                            <div class="request-header">
                                <div class="request-user">
                                    <h4><?php echo htmlspecialchars($request["full_name"]); ?></h4>
                                    <span class="user-info">
                                        Mã SV: <?php echo htmlspecialchars($request["student_id"]); ?> | 
                                        Email: <?php echo htmlspecialchars($request["email"]); ?> |
                                        Khoa: <?php echo htmlspecialchars($request["faculty"]); ?>
                                    </span>
                                </div>
                                <span class="request-status pending">⏳ Chờ duyệt</span>
                            </div>
                            
                            <div class="request-club">
                                <strong>🏢 CLB:</strong> <?php echo htmlspecialchars($request["club_name"]); ?> 
                                <span class="club-code">(<?php echo htmlspecialchars($request["club_code"]); ?>)</span>
                            </div>
                            
                            <div class="request-details">
                                <span><strong>📅 Ngày gửi:</strong> <?php echo date("d/m/Y H:i", strtotime($request["join_date"])); ?></span>
                                <span><strong>👤 Vai trò yêu cầu:</strong> 
                                    <?php 
                                    $roleNames = array(
                                        "president" => "Chủ tịch",
                                        "vice_president" => "Phó chủ tịch",
                                        "secretary" => "Thư ký", 
                                        "treasurer" => "Thủ quỹ",
                                        "member" => "Thành viên"
                                    );
                                    echo $roleNames[$request["role"]] ?? $request["role"];
                                    ?>
                                </span>
                                <span><strong>👑 Quản lý CLB:</strong> <?php echo htmlspecialchars($request["club_creator"]); ?></span>
                            </div>
                            
                            <div class="request-actions">
                                <form action="member_requests.php" method="POST" style="display: inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $request["request_id"]; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Xác nhận duyệt yêu cầu này?')">
                                        ✅ Duyệt
                                    </button>
                                </form>
                                <form action="member_requests.php" method="POST" style="display: inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $request["request_id"]; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Xác nhận từ chối yêu cầu này?')">
                                        ❌ Từ chối
                                    </button>
                                </form>
                                <button class="btn btn-sm btn-info" onclick="viewUserProfile(<?php echo $request['user_id']; ?>)">
                                    👤 Xem hồ sơ
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>🎉 Không có yêu cầu tham gia nào chờ duyệt!</p>
                    <p class="text-muted">Tất cả yêu cầu đã được xử lý.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function viewUserProfile(userId) {
    // Có thể mở modal hoặc chuyển trang xem hồ sơ
    alert('Tính năng xem hồ sơ sẽ được phát triển sau. User ID: ' + userId);
    // window.open('user_profile.php?id=' + userId, '_blank');
}
</script>

<style>
.requests-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.request-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #17a2b8;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.request-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}

.request-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #e9ecef;
}

.request-user h4 {
    color: #2c3e50;
    margin: 0 0 0.5rem 0;
    font-size: 1.2rem;
}

.user-info {
    color: #6c757d;
    font-size: 0.9rem;
}

.request-status.pending {
    background: #ffc107;
    color: #212529;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: bold;
}

.request-club {
    font-size: 1.1rem;
    margin-bottom: 1rem;
    color: #495057;
}

.club-code {
    background: #e9ecef;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
    font-size: 0.9rem;
    color: #6c757d;
}

.request-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.5rem;
    margin-bottom: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.request-details span {
    font-size: 0.9rem;
    color: #495057;
}

.request-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.text-muted {
    color: #6c757d !important;
    font-size: 0.9rem;
}

/* Responsive */
@media (max-width: 768px) {
    .request-header {
        flex-direction: column;
        gap: 1rem;
    }
    
    .request-details {
        grid-template-columns: 1fr;
    }
    
    .request-actions {
        flex-direction: column;
    }
    
    .request-actions .btn {
        width: 100%;
        text-align: center;
    }
}
</style>

<?php include "footer.php"; ?>