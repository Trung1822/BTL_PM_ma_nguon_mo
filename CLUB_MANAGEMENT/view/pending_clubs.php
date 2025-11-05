<?php
require_once "../config.php";
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("login.php");
}

$currentUser = $auth->getCurrentUser();
// Chỉ admin mới được truy cập
if ($currentUser["role"] != "admin") {
    $_SESSION["error"] = "Bạn không có quyền truy cập trang này!";
    Helper::redirect("dashboard.php");
}

$clubFunctions = new ClubFunctions();

// Xử lý duyệt/từ chối CLB
if (isset($_POST["action"])) {
    $club_id = Helper::getPost("club_id");
    $action = Helper::getPost("action");
    
    if ($action == "approve") {
        $sql = "UPDATE clubs SET status = 'active' WHERE id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($club_id));
        if ($result) {
            $_SESSION["success"] = "Đã duyệt câu lạc bộ!";
        }
    } elseif ($action == "reject") {
        $sql = "UPDATE clubs SET status = 'inactive' WHERE id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($club_id));
        if ($result) {
            $_SESSION["success"] = "Đã từ chối câu lạc bộ!";
        }
    }
    
    Helper::redirect("pending_clubs.php");
}

// Lấy danh sách CLB chờ duyệt
$sql = "SELECT c.*, u.username as created_by_username, u.full_name as created_by_name 
        FROM clubs c 
        JOIN users u ON c.created_by = u.id 
        WHERE c.status = 'pending' 
        ORDER BY c.created_at DESC";
$stmt = $clubFunctions->db->executeQuery($sql);
$pendingClubs = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
?>
<?php include "header.php"; ?>
<div class="dashboard-container">
    <div class="sidebar">
        <?php include "component/sidebar.php"; ?>
    </div>
    <div class="main-content">
        <div class="page-header">
            <h1>⏳ CLB Chờ Duyệt</h1>
            <a href="clubs.php" class="btn btn-secondary">← Quay lại</a>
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
            <h3>📋 Danh sách CLB chờ duyệt (<?php echo count($pendingClubs); ?>)</h3>
            
            <?php if (!empty($pendingClubs)): ?>
                <div class="club-grid">
                    <?php foreach ($pendingClubs as $club): ?>
                        <div class="club-card pending-card">
                            <div class="club-header">
                                <h4><?php echo htmlspecialchars($club["name"]); ?></h4>
                                <span class="club-status pending">⏳ Chờ duyệt</span>
                            </div>
                            <div class="club-code">Mã: <?php echo htmlspecialchars($club["club_code"]); ?></div>
                            <p class="club-description"><?php echo htmlspecialchars($club["description"]); ?></p>
                            <div class="club-info">
                                <span>🏛️ <?php echo htmlspecialchars($club["faculty"]); ?></span>
                                <span>👤 Tạo bởi: <?php echo htmlspecialchars($club["created_by_name"]); ?></span>
                                <span>📅 Ngày tạo: <?php echo date("d/m/Y", strtotime($club["created_at"])); ?></span>
                                <span>👥 Số thành viên tối đa: <?php echo $club["max_members"]; ?></span>
                            </div>
                            <div class="club-actions">
                                <form action="pending_clubs.php" method="POST" style="display: inline;">
                                    <input type="hidden" name="club_id" value="<?php echo $club["id"]; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Xác nhận duyệt CLB này?')">✅ Duyệt</button>
                                </form>
                                <form action="pending_clubs.php" method="POST" style="display: inline;">
                                    <input type="hidden" name="club_id" value="<?php echo $club["id"]; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Xác nhận từ chối CLB này?')">❌ Từ chối</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>🎉 Không có CLB nào chờ duyệt!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.pending-card {
    border-left: 4px solid #ffc107;
}

.club-status.pending {
    background: #ffc107;
    color: #212529;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}
</style>

<?php include "footer.php"; ?>