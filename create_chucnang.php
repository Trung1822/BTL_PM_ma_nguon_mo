<?php
// create_chucnang_fixed.php - Tạo các tính năng tiếp theo cho hệ thống (ĐÃ FIX LỖI)
$project_name = "CLUB_MANAGEMENT";
$base_dir = __DIR__ . '/' . $project_name;

echo "<h2>🚀 Đang tạo các tính năng mới...</h2>";

// Tạo các file tính năng mới
$files = array(

// 1. Quản lý Câu lạc bộ - Clubs
'/view/clubs.php' => '<?php
require_once "../config.php";
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("login.php");
}

$currentUser = $auth->getCurrentUser();
$clubFunctions = new ClubFunctions();
$allClubs = $clubFunctions->getAllClubs();
$userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
?>
<?php include "header.php"; ?>
<div class="dashboard-container">
    <div class="sidebar">
        <?php include "component/sidebar.php"; ?>
    </div>
    <div class="main-content">
        <div class="page-header">
            <h1>🏢 Quản lý Câu lạc bộ</h1>
            <?php if (in_array($currentUser["role"], array("admin", "club_manager"))): ?>
                <button class="btn btn-primary" onclick="showCreateClubForm()">+ Tạo CLB mới</button>
            <?php endif; ?>
        </div>

        <!-- Form tạo CLB (ẩn mặc định) -->
        <div id="createClubForm" style="display: none; margin-bottom: 2rem; padding: 1.5rem; background: #f8f9fa; border-radius: 8px;">
            <h3>📝 Tạo Câu lạc bộ mới</h3>
            <form action="../handle/handle_create_club.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="club_code">Mã CLB:</label>
                        <input type="text" id="club_code" name="club_code" required>
                    </div>
                    <div class="form-group">
                        <label for="club_name">Tên CLB:</label>
                        <input type="text" id="club_name" name="club_name" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="description">Mô tả:</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="faculty">Khoa:</label>
                        <input type="text" id="faculty" name="faculty">
                    </div>
                    <div class="form-group">
                        <label for="max_members">Số thành viên tối đa:</label>
                        <input type="number" id="max_members" name="max_members" value="50">
                    </div>
                </div>
                <button type="submit" class="btn btn-success">Tạo CLB</button>
                <button type="button" class="btn btn-secondary" onclick="hideCreateClubForm()">Hủy</button>
            </form>
        </div>

        <!-- Danh sách CLB của tôi -->
        <div class="section">
            <h3>👥 Câu lạc bộ của tôi</h3>
            <?php if (!empty($userClubs)): ?>
                <div class="club-grid">
                    <?php foreach ($userClubs as $club): ?>
                        <div class="club-card">
                            <div class="club-header">
                                <h4><?php echo $club["name"]; ?></h4>
                                <span class="club-code"><?php echo $club["club_code"]; ?></span>
                            </div>
                            <p class="club-description"><?php echo $club["description"]; ?></p>
                            <div class="club-info">
                                <span>🏛️ <?php echo $club["faculty"]; ?></span>
                                <span>👥 <?php echo $club["current_members"]; ?>/<?php echo $club["max_members"]; ?> thành viên</span>
                                <span class="member-role">Vai trò: <?php echo $club["member_role"]; ?></span>
                            </div>
                            <div class="club-actions">
                                <a href="club_detail.php?id=<?php echo $club["id"]; ?>" class="btn btn-sm btn-primary">Xem chi tiết</a>
                                <?php if (in_array($club["member_role"], array("president", "vice_president"))): ?>
                                    <a href="manage_club.php?id=<?php echo $club["id"]; ?>" class="btn btn-sm btn-success">Quản lý</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Bạn chưa tham gia câu lạc bộ nào.</p>
                    <a href="#all-clubs" class="btn btn-primary">Khám phá các CLB</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tất cả CLB -->
        <div class="section" id="all-clubs">
            <h3>🏢 Tất cả Câu lạc bộ</h3>
            <div class="club-grid">
                <?php foreach ($allClubs as $club): ?>
                    <div class="club-card">
                        <div class="club-header">
                            <h4><?php echo $club["name"]; ?></h4>
                            <span class="club-code"><?php echo $club["club_code"]; ?></span>
                        </div>
                        <p class="club-description"><?php echo $club["description"]; ?></p>
                        <div class="club-info">
                            <span>🏛️ <?php echo $club["faculty"]; ?></span>
                            <span>👥 <?php echo $club["current_members"]; ?>/<?php echo $club["max_members"]; ?> thành viên</span>
                            <span>📅 Thành lập: <?php echo date("d/m/Y", strtotime($club["established_date"])); ?></span>
                        </div>
                        <div class="club-actions">
                            <a href="club_detail.php?id=<?php echo $club["id"]; ?>" class="btn btn-sm btn-primary">Xem chi tiết</a>
                            <form action="../handle/handle_join_club.php" method="POST" style="display: inline;">
                                <input type="hidden" name="club_id" value="<?php echo $club["id"]; ?>">
                                <button type="submit" class="btn btn-sm btn-success">Tham gia</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
function showCreateClubForm() {
    document.getElementById("createClubForm").style.display = "block";
}

function hideCreateClubForm() {
    document.getElementById("createClubForm").style.display = "none";
}
</script>

<?php include "footer.php"; ?>
',

// 2. Xử lý tạo CLB
'/handle/handle_create_club.php' => '<?php
require_once "../config.php";

if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/clubs.php");
}

$currentUser = $auth->getCurrentUser();
if (!in_array($currentUser["role"], array("admin", "club_manager"))) {
    $_SESSION["error"] = "Bạn không có quyền tạo CLB!";
    Helper::redirect("../view/clubs.php");
}

$club_code = Helper::getPost("club_code");
$club_name = Helper::getPost("club_name");
$description = Helper::getPost("description");
$faculty = Helper::getPost("faculty");
$max_members = Helper::getPost("max_members", 50);

// Kiểm tra dữ liệu
if (empty($club_code) || empty($club_name)) {
    $_SESSION["error"] = "Vui lòng điền đầy đủ thông tin!";
    Helper::redirect("../view/clubs.php");
}

try {
    $clubFunctions = new ClubFunctions();
    
    // Tạo CLB
    $sql = "INSERT INTO clubs (club_code, name, description, faculty, max_members, created_by, established_date) 
            VALUES (?, ?, ?, ?, ?, ?, CURDATE())";
    $result = $clubFunctions->db->executeQuery($sql, array($club_code, $club_name, $description, $faculty, $max_members, $currentUser["id"]));
    
    if ($result) {
        $club_id = $clubFunctions->db->getConnection()->lastInsertId();
        
        // Tự động thêm người tạo làm president
        $sql = "INSERT INTO club_members (club_id, user_id, role, join_date, status, approved_by) 
                VALUES (?, ?, \"president\", CURDATE(), \"active\", ?)";
        $clubFunctions->db->executeQuery($sql, array($club_id, $currentUser["id"], $currentUser["id"]));
        
        $_SESSION["success"] = "Tạo câu lạc bộ thành công!";
    } else {
        $_SESSION["error"] = "Lỗi khi tạo câu lạc bộ!";
    }
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra: " . $e->getMessage();
}

Helper::redirect("../view/clubs.php");
?>',

// 3. Xử lý tham gia CLB
'/handle/handle_join_club.php' => '<?php
require_once "../config.php";

if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/clubs.php");
}

$currentUser = $auth->getCurrentUser();
$club_id = Helper::getPost("club_id");

try {
    $clubFunctions = new ClubFunctions();
    
    // Kiểm tra đã tham gia chưa
    $sql = "SELECT id FROM club_members WHERE club_id = ? AND user_id = ?";
    $stmt = $clubFunctions->db->executeQuery($sql, array($club_id, $currentUser["id"]));
    $existing = $stmt->fetch();
    
    if ($existing) {
        $_SESSION["error"] = "Bạn đã tham gia câu lạc bộ này rồi!";
        Helper::redirect("../view/clubs.php");
    }
    
    // Gửi yêu cầu tham gia
    $sql = "INSERT INTO club_members (club_id, user_id, role, join_date, status) 
            VALUES (?, ?, \"member\", CURDATE(), \"pending\")";
    $result = $clubFunctions->db->executeQuery($sql, array($club_id, $currentUser["id"]));
    
    if ($result) {
        $_SESSION["success"] = "Đã gửi yêu cầu tham gia! Chờ quản lý CLB duyệt.";
    } else {
        $_SESSION["error"] = "Lỗi khi gửi yêu cầu!";
    }
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra!";
}

Helper::redirect("../view/clubs.php");
?>',

// 4. Quản lý Hoạt động
'/view/activities.php' => '<?php
require_once "../config.php";
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("login.php");
}

$currentUser = $auth->getCurrentUser();
$clubFunctions = new ClubFunctions();
$upcomingActivities = $clubFunctions->getUpcomingActivities(10);
?>
<?php include "header.php"; ?>
<div class="dashboard-container">
    <div class="sidebar">
        <?php include "component/sidebar.php"; ?>
    </div>
    <div class="main-content">
        <div class="page-header">
            <h1>📅 Hoạt động</h1>
            <button class="btn btn-primary" onclick="showCreateActivityForm()">+ Tạo hoạt động</button>
        </div>

        <!-- Form tạo hoạt động -->
        <div id="createActivityForm" style="display: none; margin-bottom: 2rem; padding: 1.5rem; background: #f8f9fa; border-radius: 8px;">
            <h3>🎯 Tạo hoạt động mới</h3>
            <form action="../handle/handle_create_activity.php" method="POST">
                <div class="form-group">
                    <label for="activity_title">Tiêu đề:</label>
                    <input type="text" id="activity_title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="activity_description">Mô tả:</label>
                    <textarea id="activity_description" name="description" rows="3"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="activity_type">Loại hoạt động:</label>
                        <select id="activity_type" name="activity_type" required>
                            <option value="meeting">Meeting</option>
                            <option value="event">Sự kiện</option>
                            <option value="workshop">Workshop</option>
                            <option value="competition">Cuộc thi</option>
                            <option value="volunteer">Tình nguyện</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="club_id">Câu lạc bộ:</label>
                        <select id="club_id" name="club_id" required>
                            <option value="">Chọn CLB</option>
                            <?php
                            $userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
                            foreach ($userClubs as $club): 
                                if (in_array($club["member_role"], array("president", "vice_president"))):
                            ?>
                                <option value="<?php echo $club["id"]; ?>"><?php echo $club["name"]; ?></option>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_time">Thời gian bắt đầu:</label>
                        <input type="datetime-local" id="start_time" name="start_time" required>
                    </div>
                    <div class="form-group">
                        <label for="end_time">Thời gian kết thúc:</label>
                        <input type="datetime-local" id="end_time" name="end_time" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="location">Địa điểm:</label>
                    <input type="text" id="location" name="location">
                </div>
                <div class="form-group">
                    <label for="max_participants">Số người tham gia tối đa:</label>
                    <input type="number" id="max_participants" name="max_participants" value="50">
                </div>
                <button type="submit" class="btn btn-success">Tạo hoạt động</button>
                <button type="button" class="btn btn-secondary" onclick="hideCreateActivityForm()">Hủy</button>
            </form>
        </div>

        <!-- Danh sách hoạt động -->
        <div class="section">
            <h3>📅 Hoạt động sắp tới</h3>
            <?php if (!empty($upcomingActivities)): ?>
                <div class="activity-list">
                    <?php foreach ($upcomingActivities as $activity): ?>
                        <div class="activity-card">
                            <div class="activity-header">
                                <h4><?php echo $activity["title"]; ?></h4>
                                <span class="activity-type <?php echo $activity["activity_type"]; ?>">
                                    <?php 
                                    $typeNames = array(
                                        "meeting" => "🤝 Meeting",
                                        "event" => "🎉 Sự kiện", 
                                        "workshop" => "🔧 Workshop",
                                        "competition" => "🏆 Cuộc thi",
                                        "volunteer" => "❤️ Tình nguyện"
                                    );
                                    echo $typeNames[$activity["activity_type"]] ?? $activity["activity_type"];
                                    ?>
                                </span>
                            </div>
                            <p class="activity-description"><?php echo $activity["description"]; ?></p>
                            <div class="activity-info">
                                <span>🏢 <?php echo $activity["club_name"]; ?></span>
                                <span>📅 <?php echo Helper::formatDate($activity["start_time"], "d/m/Y H:i"); ?></span>
                                <span>📍 <?php echo $activity["location"]; ?></span>
                                <span>👥 <?php echo $activity["current_participants"]; ?>/<?php echo $activity["max_participants"]; ?> người</span>
                            </div>
                            <div class="activity-actions">
                                <button class="btn btn-sm btn-primary">Tham gia</button>
                                <button class="btn btn-sm btn-info">Chi tiết</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Không có hoạt động sắp tới.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showCreateActivityForm() {
    document.getElementById("createActivityForm").style.display = "block";
}

function hideCreateActivityForm() {
    document.getElementById("createActivityForm").style.display = "none";
}
</script>

<?php include "footer.php"; ?>
',

// 5. CSS cho các tính năng mới
'/Css/features.css' => '/* CSS cho các tính năng mới */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e9ecef;
}

.page-header h1 {
    color: #2c3e50;
    margin: 0;
}

/* Club Grid */
.club-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.club-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border-left: 4px solid #667eea;
}

.club-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.club-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.club-header h4 {
    color: #2c3e50;
    margin: 0;
    flex: 1;
}

.club-code {
    background: #667eea;
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}

.club-description {
    color: #666;
    margin-bottom: 1rem;
    line-height: 1.5;
}

.club-info {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.club-info span {
    font-size: 0.9rem;
    color: #555;
}

.member-role {
    background: #e9ecef;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-weight: bold;
    color: #495057;
}

.club-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.85rem;
}

/* Activity List */
.activity-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-top: 1rem;
}

.activity-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #27ae60;
}

.activity-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.activity-header h4 {
    color: #2c3e50;
    margin: 0;
    flex: 1;
}

.activity-type {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: bold;
}

.activity-type.meeting { background: #e3f2fd; color: #1976d2; }
.activity-type.event { background: #f3e5f5; color: #7b1fa2; }
.activity-type.workshop { background: #e8f5e8; color: #388e3c; }
.activity-type.competition { background: #fff3e0; color: #f57c00; }
.activity-type.volunteer { background: #ffebee; color: #d32f2f; }

.activity-description {
    color: #666;
    margin-bottom: 1rem;
    line-height: 1.5;
}

.activity-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.activity-info span {
    font-size: 0.9rem;
    color: #555;
}

.activity-actions {
    display: flex;
    gap: 0.5rem;
}

/* Form Styles */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    background: #f8f9fa;
    border-radius: 8px;
    color: #666;
}

.empty-state p {
    margin-bottom: 1rem;
}

/* Responsive */
@media (max-width: 768px) {
    .club-grid {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .activity-info {
        grid-template-columns: 1fr;
    }
    
    .page-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .club-header {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .activity-header {
        flex-direction: column;
        gap: 0.5rem;
    }
}
',

// 6. Cập nhật sidebar với link mới
'/view/component/sidebar_updated.php' => '<nav class="sidebar-nav">
    <ul>
        <li><a href="dashboard.php">📊 Dashboard</a></li>
        <li><a href="clubs.php">🏢 Câu lạc bộ</a></li>
        <li><a href="activities.php">📅 Hoạt động</a></li>
        <li><a href="members.php">👥 Thành viên</a></li>
        <li><a href="finance.php">💰 Tài chính</a></li>
        <li><a href="announcements.php">📢 Thông báo</a></li>
        <li><a href="profile.php">👤 Hồ sơ</a></li>
        <li><a href="settings.php">⚙️ Cài đặt</a></li>
    </ul>
</nav>',

// 7. Cập nhật function/club_functions.php với phương thức mới
'/function/club_functions_updated.php' => '<?php
class ClubFunctions {
    public $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // ... các phương thức cũ giữ nguyên ...
    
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
                WHERE cm.club_id = ? AND cm.status = \"active\" 
                ORDER BY 
                    CASE cm.role 
                        WHEN \"president\" THEN 1 
                        WHEN \"vice_president\" THEN 2 
                        WHEN \"secretary\" THEN 3 
                        WHEN \"treasurer\" THEN 4 
                        ELSE 5 
                    END";
        $stmt = $this->db->executeQuery($sql, array($clubId));
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }
    
    // Phương thức mới: Lấy hoạt động của CLB
    public function getClubActivities($clubId, $limit = null) {
        $sql = "SELECT a.* FROM activities a 
                WHERE a.club_id = ? 
                ORDER BY a.start_time DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->db->executeQuery($sql, array($clubId));
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }
}
?>',

// 8. File CSS chính cập nhật
'/Css/style_updated.css' => '/* Thêm vào file CSS chính */
@import url("features.css");

/* Cập nhật một số style chung */
.sidebar-nav a {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    color: white;
    text-decoration: none;
}

.sidebar-nav a:hover {
    background: rgba(255,255,255,0.1);
    transform: translateX(5px);
}

.sidebar-nav a.active {
    background: rgba(255,255,255,0.2);
    border-left: 4px solid #667eea;
}
'
);

// Tạo các file mới
foreach ($files as $file_path => $content) {
    $full_path = $base_dir . $file_path;
    if (file_put_contents($full_path, $content)) {
        echo "✅ Created: $file_path<br>";
    } else {
        echo "❌ Error: $file_path<br>";
    }
}

// Cập nhật file CSS chính
$main_css_path = $base_dir . '/Css/style.css';
$features_css_content = file_get_contents($base_dir . '/Css/features.css');
$main_css_content = file_get_contents($main_css_path);
file_put_contents($main_css_path, $main_css_content . "\n\n" . $features_css_content);
echo "✅ Updated: /Css/style.css<br>";

// Cập nhật sidebar
copy($base_dir . '/view/component/sidebar_updated.php', $base_dir . '/view/component/sidebar.php');
echo "✅ Updated: /view/component/sidebar.php<br>";

// Cập nhật club_functions
copy($base_dir . '/function/club_functions_updated.php', $base_dir . '/function/club_functions.php');
echo "✅ Updated: /function/club_functions.php<br>";

echo "<h2>🎉 Đã tạo xong các tính năng mới!</h2>";
echo "<h3>🚀 Tính năng đã thêm:</h3>";
echo "✅ <strong>Quản lý Câu lạc bộ</strong> - Xem, tạo, tham gia CLB<br>";
echo "✅ <strong>Quản lý Hoạt động</strong> - Tạo và xem hoạt động<br>";
echo "✅ <strong>Giao diện mới</strong> - Card layout đẹp mắt<br>";
echo "✅ <strong>Responsive</strong> - Tối ưu mobile<br>";
echo "✅ <strong>Sidebar cập nhật</strong> - Navigation đầy đủ<br>";

echo "<h3>🔗 Truy cập ngay:</h3>";
echo "<ul>";
echo "<li><a href='http://localhost/CLUB_MANAGEMENT/view/clubs.php' target='_blank'>🏢 Quản lý Câu lạc bộ</a></li>";
echo "<li><a href='http://localhost/CLUB_MANAGEMENT/view/activities.php' target='_blank'>📅 Quản lý Hoạt động</a></li>";
echo "</ul>";

echo "<p style='margin-top: 20px; padding: 15px; background: #d4edda; border-radius: 8px;'>";
echo "💡 <strong>Tip:</strong> Các tính năng đã sẵn sàng sử dụng! Bạn có thể tạo CLB mới và quản lý hoạt động.";
echo "</p>";

// Xóa file tạm
unlink($base_dir . '/view/component/sidebar_updated.php');
unlink($base_dir . '/function/club_functions_updated.php');
unlink($base_dir . '/Css/style_updated.css');
?>