<?php
require_once "../config.php";
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("login.php");
}

$currentUser = $auth->getCurrentUser();
$clubFunctions = new ClubFunctions();
$stats = $clubFunctions->getDashboardStats($currentUser["id"]);
$userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
$upcomingActivities = $clubFunctions->getUpcomingActivities(3);

// Khởi tạo biến với giá trị mặc định
$pendingClubsCount = 0;
$pendingRequestsCount = 0;

// Lấy số CLB chờ duyệt (chỉ cho admin)
if ($currentUser["role"] == "admin") {
    $sql = "SELECT COUNT(*) as count FROM clubs WHERE status = 'pending'";
    $stmt = $clubFunctions->db->executeQuery($sql);
    if ($stmt) {
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $pendingClubsCount = $result["count"];
    }
}

// Lấy số yêu cầu tham gia CLB chờ duyệt (cho club manager và admin)
if (in_array($currentUser["role"], array("admin", "club_manager"))) {
    $sql = "SELECT COUNT(*) as count FROM club_members cm 
            JOIN clubs c ON cm.club_id = c.id 
            WHERE cm.status = 'pending' 
            AND (c.created_by = ? OR ? = 'admin')";
    $stmt = $clubFunctions->db->executeQuery($sql, array($currentUser["id"], $currentUser["role"]));
    if ($stmt) {
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $pendingRequestsCount = $result["count"];
    }
}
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
                $roleNames = array(
                    "admin" => "Quản trị viên",
                    "club_manager" => "Quản lý CLB", 
                    "club_member" => "Thành viên CLB",
                    "student" => "Sinh viên"
                );
                echo $roleNames[$currentUser["role"]] ?? $currentUser["role"];
                ?>
            </p>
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
        
        <div class="stats-cards">
            <div class="card">
                <h3>🏢 Tổng số CLB</h3>
                <p class="number"><?php echo $stats["total_clubs"]; ?></p>
                <a href="clubs.php" class="btn-link">Xem tất cả</a>
            </div>
            <div class="card">
                <h3>👥 CLB của tôi</h3>
                <p class="number"><?php echo $stats["my_clubs"]; ?></p>
                <a href="clubs.php" class="btn-link">Quản lý</a>
            </div>
            <div class="card">
                <h3>📅 Hoạt động sắp tới</h3>
                <p class="number"><?php echo $stats["upcoming_activities"]; ?></p>
                <a href="activities.php" class="btn-link">Xem lịch</a>
            </div>
            
            <?php if ($currentUser["role"] == "admin" && $pendingClubsCount > 0): ?>
            <div class="card pending-card">
                <h3>⏳ CLB chờ duyệt</h3>
                <p class="number"><?php echo $pendingClubsCount; ?></p>
                <a href="pending_clubs.php" class="btn btn-sm btn-warning">Xử lý ngay</a>
            </div>
            <?php endif; ?>
            
            <?php if ($pendingRequestsCount > 0): ?>
            <div class="card request-card">
                <h3>📨 Yêu cầu tham gia</h3>
                <p class="number"><?php echo $pendingRequestsCount; ?></p>
                <a href="member_requests.php" class="btn btn-sm btn-info">Xem yêu cầu</a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Bảng thông báo thời gian setup -->
<div class="section time-setup-panel">
    <div class="section-header">
        <h3>🕐 Bảng thời gian setup hoạt động</h3>
        <span class="current-time" id="currentTime">
            <?php echo date('d/m/Y H:i:s'); ?>
        </span>
    </div>
    
    <div class="time-suggestions">
        <h4>⏰ Mốc thời gian đề xuất:</h4>
        <div class="time-grid">
            <?php
            $now = new DateTime();
            $timeSuggestions = array();
            
            // Tạo các mốc thời gian đề xuất
            $intervals = array(
                '30 phút sau' => 'PT30M',
                '1 giờ sau' => 'PT1H',
                '2 giờ sau' => 'PT2H',
                '3 giờ sau' => 'PT3H',
                '6 giờ sau' => 'PT6H',
                'Ngày mai cùng giờ' => 'P1D',
                '2 ngày sau' => 'P2D',
                '3 ngày sau' => 'P3D',
                '1 tuần sau' => 'P1W'
            );
            
            foreach ($intervals as $label => $interval) {
                $suggestedTime = clone $now;
                $suggestedTime->add(new DateInterval($interval));
                $timeSuggestions[$label] = $suggestedTime;
            }
            ?>
            
            <?php foreach ($timeSuggestions as $label => $time): ?>
                <div class="time-suggestion-item" data-time="<?php echo $time->format('Y-m-d\TH:i'); ?>">
                    <div class="time-label"><?php echo $label; ?></div>
                    <div class="time-value"><?php echo $time->format('d/m/Y H:i'); ?></div>
                    <button class="btn btn-sm btn-outline copy-time-btn" 
                            data-start="<?php echo $time->format('Y-m-d\TH:i'); ?>"
                            data-end="<?php echo $time->add(new DateInterval('PT2H'))->format('Y-m-d\TH:i'); ?>">
                        📋 Copy
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="quick-time-setup">
        <h4>🚀 Setup nhanh cho hoạt động:</h4>
        <div class="setup-actions">
            <button class="btn btn-success" onclick="setupActivityTime('meeting')">
                🤝 Setup Meeting (1.5h)
            </button>
            <button class="btn btn-info" onclick="setupActivityTime('workshop')">
                🔧 Setup Workshop (3h)
            </button>
            <button class="btn btn-warning" onclick="setupActivityTime('event')">
                🎉 Setup Event (4h)
            </button>
            <button class="btn btn-primary" onclick="setupActivityTime('custom')">
                ⚙️ Tùy chỉnh
            </button>
        </div>
    </div>
    
    <div class="time-info">
        <div class="info-item">
            <span class="info-label">🕐 Thời gian hiện tại:</span>
            <span class="info-value" id="liveCurrentTime"><?php echo date('H:i:s'); ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">📅 Ngày hiện tại:</span>
            <span class="info-value"><?php echo date('d/m/Y'); ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">⏳ Timezone:</span>
            <span class="info-value"><?php echo date_default_timezone_get(); ?></span>
        </div>
    </div>
</div>
        <!-- Quick Actions -->
        <div class="quick-actions">
            <h3>🚀 Thao tác nhanh</h3>
            <div class="action-buttons">
                <?php if (in_array($currentUser["role"], array("admin", "club_manager"))): ?>
                    <a href="clubs.php?action=create" class="btn btn-primary">
                        🏢 Tạo CLB mới
                    </a>
                <?php endif; ?>
                
                <a href="activities.php" class="btn btn-success">
                    📅 Tạo hoạt động
                </a>
                
                <?php if ($currentUser["role"] == "admin" && $pendingClubsCount > 0): ?>
                    <a href="pending_clubs.php" class="btn btn-warning">
                        ⏳ Duyệt CLB (<?php echo $pendingClubsCount; ?>)
                    </a>
                <?php endif; ?>
                
                <?php if ($pendingRequestsCount > 0): ?>
                    <a href="member_requests.php" class="btn btn-info">
                        📨 Xử lý yêu cầu (<?php echo $pendingRequestsCount; ?>)
                    </a>
                <?php endif; ?>
                
                <a href="profile.php" class="btn btn-outline">
                    👤 Cập nhật hồ sơ
                </a>
            </div>
        </div>

        <div class="dashboard-sections">
            <!-- CLB của tôi -->
        <div class="section">
            <div class="section-header">
                <h3>🏢 Câu lạc bộ của tôi</h3>
                <a href="clubs.php" class="btn-link">Xem tất cả</a>
            </div>
            <?php if (!empty($userClubs)): ?>
                <div class="club-list">
                    <?php foreach (array_slice($userClubs, 0, 5) as $club): ?>
                        <div class="club-item">
                            <div class="club-item-header">
                                <h4><?php echo htmlspecialchars($club["name"]); ?></h4>
                                <span class="member-role">
                                    <?php 
                                    $roleNames = array(
                                        "president" => "👑 Chủ tịch",
                                        "vice_president" => "⭐ Phó CT",
                                        "secretary" => "📝 Thư ký", 
                                        "treasurer" => "💰 Thủ quỹ",
                                        "member" => "👤 Thành viên"
                                    );
                                    echo $roleNames[$club["member_role"]] ?? $club["member_role"];
                                    ?>
                                </span>
                            </div>
                            <p class="club-item-description"><?php echo htmlspecialchars(substr($club["description"] ?? '', 0, 100)); ?><?php echo strlen($club["description"] ?? '') > 100 ? '...' : ''; ?></p>
                            <div class="club-item-info">
                                <span>👥 <?php echo $club["current_members"] ?? 0; ?> thành viên</span>
                                <span>📅 Tham gia: 
                                    <?php 
                                    if (!empty($club["join_date"])) {
                                        echo date("d/m/Y", strtotime($club["join_date"]));
                                    } else {
                                        echo "Chưa xác định";
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="club-item-actions">
                                <a href="club_detail.php?id=<?php echo $club["id"]; ?>" class="btn btn-sm btn-outline">Chi tiết</a>
                                <?php if (in_array($club["member_role"], array("president", "vice_president"))): ?>
                                    <a href="manage_club.php?id=<?php echo $club["id"]; ?>" class="btn btn-sm btn-outline">Quản lý</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Bạn chưa tham gia câu lạc bộ nào.</p>
                    <a href="clubs.php" class="btn btn-primary">Khám phá các CLB</a>
                </div>
            <?php endif; ?>
        </div>
            
            <!-- Hoạt động sắp tới -->
            <div class="section">
                <div class="section-header">
                    <h3>📅 Hoạt động sắp diễn ra</h3>
                    <a href="activities.php" class="btn-link">Xem tất cả</a>
                </div>
                <?php if (!empty($upcomingActivities)): ?>
                    <div class="activity-list">
                        <?php foreach ($upcomingActivities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-item-header">
                                    <h4><?php echo htmlspecialchars($activity["title"]); ?></h4>
                                    <span class="activity-type <?php echo $activity["activity_type"]; ?>">
                                        <?php 
                                        $typeNames = array(
                                            "meeting" => "🤝",
                                            "event" => "🎉", 
                                            "workshop" => "🔧",
                                            "competition" => "🏆",
                                            "volunteer" => "❤️"
                                        );
                                        echo $typeNames[$activity["activity_type"]] ?? "📅";
                                        ?>
                                    </span>
                                </div>
                                <p class="activity-item-description"><?php echo htmlspecialchars(substr($activity["description"], 0, 80)); ?><?php echo strlen($activity["description"]) > 80 ? '...' : ''; ?></p>
                                <div class="activity-item-info">
                                    <span>🏢 <?php echo htmlspecialchars($activity["club_name"]); ?></span>
                                    <span>🕒 <?php echo Helper::formatDate($activity["start_time"], "d/m H:i"); ?></span>
                                    <span>📍 <?php echo htmlspecialchars($activity["location"]); ?></span>
                                </div>
                                <div class="activity-item-actions">
                                    <button class="btn btn-sm btn-primary">Tham gia</button>
                                    <button class="btn btn-sm btn-outline">Chi tiết</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Không có hoạt động sắp diễn ra.</p>
                        <a href="activities.php" class="btn btn-success">Tạo hoạt động mới</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Thống kê nâng cao cho Admin -->
        <?php if ($currentUser["role"] == "admin"): ?>
        <div class="section">
            <h3>📈 Thống kê hệ thống</h3>
            <div class="advanced-stats">
                <div class="stat-item">
                    <span class="stat-label">Tổng số người dùng</span>
                    <span class="stat-value">
                        <?php
                        $sql = "SELECT COUNT(*) as count FROM users";
                        $stmt = $clubFunctions->db->executeQuery($sql);
                        $result = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : array("count" => 0);
                        echo $result["count"];
                        ?>
                    </span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">CLB đang hoạt động</span>
                    <span class="stat-value">
                        <?php
                        $sql = "SELECT COUNT(*) as count FROM clubs WHERE status = 'active'";
                        $stmt = $clubFunctions->db->executeQuery($sql);
                        $result = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : array("count" => 0);
                        echo $result["count"];
                        ?>
                    </span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Hoạt động trong tháng</span>
                    <span class="stat-value">
                        <?php
                        $sql = "SELECT COUNT(*) as count FROM activities WHERE MONTH(start_time) = MONTH(NOW()) AND YEAR(start_time) = YEAR(NOW())";
                        $stmt = $clubFunctions->db->executeQuery($sql);
                        $result = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : array("count" => 0);
                        echo $result["count"];
                        ?>
                    </span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">CLB chờ duyệt</span>
                    <span class="stat-value"><?php echo $pendingClubsCount; ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
// Cập nhật thời gian thực
function updateCurrentTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('vi-VN');
    const dateString = now.toLocaleDateString('vi-VN');
    
    document.getElementById('liveCurrentTime').textContent = timeString;
    document.getElementById('currentTime').textContent = dateString + ' ' + timeString;
}

// Cập nhật mỗi giây
setInterval(updateCurrentTime, 1000);

// Copy thời gian để sử dụng
document.addEventListener('DOMContentLoaded', function() {
    const copyButtons = document.querySelectorAll('.copy-time-btn');
    
    copyButtons.forEach(button => {
        button.addEventListener('click', function() {
            const startTime = this.getAttribute('data-start');
            const endTime = this.getAttribute('data-end');
            
            // Lưu vào localStorage để sử dụng ở activities.php
            localStorage.setItem('suggestedStartTime', startTime);
            localStorage.setItem('suggestedEndTime', endTime);
            
            // Hiển thị thông báo
            showNotification('🎯 Đã copy thời gian! Chuyển đến trang Activities để sử dụng.', 'success');
            
            // Tự động chuyển hướng sau 2 giây
            setTimeout(() => {
                window.location.href = 'activities.php';
            }, 2000);
        });
    });
});

// Setup nhanh cho các loại hoạt động
function setupActivityTime(activityType) {
    const now = new Date();
    let startTime, endTime;
    
    switch(activityType) {
        case 'meeting':
            startTime = new Date(now.getTime() + 60 * 60 * 1000); // 1 giờ sau
            endTime = new Date(startTime.getTime() + 1.5 * 60 * 60 * 1000); // 1.5 giờ
            break;
        case 'workshop':
            startTime = new Date(now.getTime() + 2 * 60 * 60 * 1000); // 2 giờ sau
            endTime = new Date(startTime.getTime() + 3 * 60 * 60 * 1000); // 3 giờ
            break;
        case 'event':
            startTime = new Date(now.getTime() + 24 * 60 * 60 * 1000); // 1 ngày sau
            endTime = new Date(startTime.getTime() + 4 * 60 * 60 * 1000); // 4 giờ
            break;
        case 'custom':
            // Mở form tùy chỉnh
            openCustomTimeForm();
            return;
    }
    
    // Lưu thời gian
    localStorage.setItem('suggestedStartTime', startTime.toISOString().slice(0, 16));
    localStorage.setItem('suggestedEndTime', endTime.toISOString().slice(0, 16));
    
    showNotification(`🎯 Đã setup thời gian cho ${activityType}! Chuyển đến Activities...`, 'success');
    
    setTimeout(() => {
        window.location.href = 'activities.php';
    }, 1500);
}

// Form tùy chỉnh thời gian
function openCustomTimeForm() {
    const customTime = prompt('Nhập số giờ sau từ bây giờ để bắt đầu (ví dụ: 2 cho 2 giờ sau):', '2');
    
    if (customTime && !isNaN(customTime)) {
        const hours = parseInt(customTime);
        const duration = prompt('Nhập thời lượng hoạt động (giờ):', '2');
        
        if (duration && !isNaN(duration)) {
            const startTime = new Date(Date.now() + hours * 60 * 60 * 1000);
            const endTime = new Date(startTime.getTime() + duration * 60 * 60 * 1000);
            
            localStorage.setItem('suggestedStartTime', startTime.toISOString().slice(0, 16));
            localStorage.setItem('suggestedEndTime', endTime.toISOString().slice(0, 16));
            
            showNotification('🎯 Đã setup thời gian tùy chỉnh! Chuyển đến Activities...', 'success');
            
            setTimeout(() => {
                window.location.href = 'activities.php';
            }, 1500);
        }
    }
}

// Hiển thị thông báo
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Tự động xóa sau 5 giây
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Kiểm tra nếu có thời gian đã lưu khi vào trang
window.addEventListener('load', function() {
    if (localStorage.getItem('suggestedStartTime')) {
        console.log('Có thời gian đã setup sẵn:', {
            start: localStorage.getItem('suggestedStartTime'),
            end: localStorage.getItem('suggestedEndTime')
        });
    }
});
</script>
<style>
/* Stats Cards */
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
    position: relative;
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
    margin: 0.5rem 0;
}

.pending-card .number {
    color: #ffc107;
}

.request-card .number {
    color: #17a2b8;
}

.btn-link {
    color: #667eea;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 600;
}

.btn-link:hover {
    text-decoration: underline;
}

/* Quick Actions */
.quick-actions {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
}

.quick-actions h3 {
    color: #2c3e50;
    margin-bottom: 1rem;
}

.action-buttons {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

/* Dashboard Sections */
.dashboard-sections {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.section {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #f0f0f0;
}

.section-header h3 {
    color: #2c3e50;
    margin: 0;
}

/* Club List */
.club-list, .activity-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.club-item, .activity-item {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #667eea;
    transition: background-color 0.3s ease;
}

.club-item:hover, .activity-item:hover {
    background: #e9ecef;
}

.club-item-header, .activity-item-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.5rem;
}

.club-item-header h4, .activity-item-header h4 {
    color: #2c3e50;
    margin: 0;
    font-size: 1rem;
}

.member-role {
    background: #667eea;
    color: white;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: bold;
}

.activity-type {
    font-size: 1.2rem;
}

.club-item-description, .activity-item-description {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
    line-height: 1.4;
}

.club-item-info, .activity-item-info {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.club-item-info span, .activity-item-info span {
    font-size: 0.8rem;
    color: #6c757d;
    background: white;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
}

.club-item-actions, .activity-item-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-sm {
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
}

.btn-outline {
    background: transparent;
    border: 1px solid #667eea;
    color: #667eea;
}

.btn-outline:hover {
    background: #667eea;
    color: white;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 2rem;
    color: #666;
}

.empty-state p {
    margin-bottom: 1rem;
}

/* Advanced Stats */
.advanced-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
}

.stat-item {
    text-align: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.stat-label {
    display: block;
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 0.5rem;
}

.stat-value {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: #667eea;
}

/* Responsive */
@media (max-width: 768px) {
    .dashboard-sections {
        grid-template-columns: 1fr;
    }
    
    .stats-cards {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .action-buttons .btn {
        width: 100%;
        text-align: center;
    }
    
    .advanced-stats {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .stats-cards {
        grid-template-columns: 1fr;
    }
    
    .club-item-header, .activity-item-header {
        flex-direction: column;
        gap: 0.5rem;
    }
}
/* Time Setup Panel */
.time-setup-panel {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    color: white;
}

.time-setup-panel .section-header h3 {
    color: white;
}

.current-time {
    background: rgba(255,255,255,0.2);
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: bold;
    font-family: 'Courier New', monospace;
}

.time-suggestions {
    margin: 1.5rem 0;
}

.time-suggestions h4 {
    color: white;
    margin-bottom: 1rem;
    opacity: 0.9;
}

.time-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.time-suggestion-item {
    background: rgba(255,255,255,0.1);
    padding: 1rem;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.2);
    transition: all 0.3s ease;
    cursor: pointer;
}

.time-suggestion-item:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-2px);
}

.time-label {
    font-weight: bold;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.time-value {
    font-family: 'Courier New', monospace;
    font-size: 0.85rem;
    opacity: 0.9;
    margin-bottom: 0.5rem;
}

.quick-time-setup {
    margin: 1.5rem 0;
}

.quick-time-setup h4 {
    color: white;
    margin-bottom: 1rem;
    opacity: 0.9;
}

.setup-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.setup-actions .btn {
    background: rgba(255,255,255,0.2);
    border: 1px solid rgba(255,255,255,0.3);
    color: white;
    transition: all 0.3s ease;
}

.setup-actions .btn:hover {
    background: rgba(255,255,255,0.3);
    transform: translateY(-2px);
}

.time-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    background: rgba(255,255,255,0.1);
    padding: 1rem;
    border-radius: 8px;
    margin-top: 1rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-label {
    font-size: 0.8rem;
    opacity: 0.8;
}

.info-value {
    font-family: 'Courier New', monospace;
    font-weight: bold;
    font-size: 0.9rem;
}

/* Notifications */
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: white;
    padding: 1rem;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    z-index: 1000;
    max-width: 400px;
    border-left: 4px solid #28a745;
}

.notification.success {
    border-left-color: #28a745;
}

.notification.error {
    border-left-color: #dc3545;
}

.notification-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
}

.notification-content button {
    background: none;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    color: #666;
}

/* Responsive */
@media (max-width: 768px) {
    .time-grid {
        grid-template-columns: 1fr;
    }
    
    .setup-actions {
        flex-direction: column;
    }
    
    .time-info {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include "footer.php"; ?>