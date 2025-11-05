<?php
// setup_member_management.php
// File setup hoàn chỉnh cho chức năng quản lý thành viên

// Kiểm tra và xác định đường dẫn chính xác
$base_dir = __DIR__;
$config_path = $base_dir . '/../config.php';

if (!file_exists($config_path)) {
    die("❌ Lỗi: Không tìm thấy file config.php tại: " . $config_path);
}

require_once $config_path;

function createMembersPage() {
    $base_dir = __DIR__;
    $code = <<<'EOD'
<?php
require_once "../config.php";
require_once "../function/club_functions.php";
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("login.php");
}

$currentUser = $auth->getCurrentUser();
$clubFunctions = new ClubFunctions();

$club_id = isset($_GET["club_id"]) ? $_GET["club_id"] : null;
$currentClub = null;
$clubMembers = array();
$pendingRequests = array();

if ($club_id) {
    $currentClub = $clubFunctions->getClubById($club_id);
    
    if ($currentClub) {
        $hasAccess = false;
        
        if ($currentUser["role"] == "admin") {
            $hasAccess = true;
        } else {
            $userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
            foreach ($userClubs as $club) {
                if ($club["id"] == $club_id && in_array($club["member_role"], array("president", "vice_president"))) {
                    $hasAccess = true;
                    break;
                }
            }
        }
        
        if (!$hasAccess) {
            $_SESSION["error"] = "Bạn không có quyền quản lý thành viên của CLB này!";
            Helper::redirect("clubs.php");
        }
        
        $clubMembers = $clubFunctions->getClubMembers($club_id);
        
        $sql = "SELECT cm.*, u.student_id, u.username, u.full_name, u.email, u.faculty 
                FROM club_members cm 
                JOIN users u ON cm.user_id = u.id 
                WHERE cm.club_id = ? AND cm.status = 'pending' 
                ORDER BY cm.requested_at DESC";
        $stmt = $clubFunctions->db->executeQuery($sql, array($club_id));
        $pendingRequests = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }
}

$userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
$manageableClubs = array();

foreach ($userClubs as $club) {
    if (in_array($club["member_role"], array("president", "vice_president"))) {
        $manageableClubs[] = $club;
    }
}

if ($currentUser["role"] == "admin") {
    $allClubs = $clubFunctions->getAllClubs();
    foreach ($allClubs as $club) {
        $manageableClubs[] = array(
            "id" => $club["id"],
            "name" => $club["name"],
            "member_role" => "admin"
        );
    }
}
?>
<?php include "header.php"; ?>
<link rel="stylesheet" href="../Css/members.css">
<div class="dashboard-container">
    <div class="sidebar">
        <?php include "component/sidebar.php"; ?>
    </div>
    <div class="main-content">
        <div class="page-header">
            <h1>👥 Quản lý thành viên</h1>
            <button class="btn btn-success" onclick="showQuickAddForm()">
                ➕ Thêm thành viên mới
            </button>
        </div>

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

        <!-- Form thêm thành viên mới vào hệ thống -->
        <div id="quickAddForm" class="section" style="display: none;">
            <div class="section-header">
                <h3>🚀 Thêm thành viên mới vào hệ thống</h3>
                <button type="button" class="btn btn-secondary btn-sm" onclick="hideQuickAddForm()">Đóng</button>
            </div>
            
            <form action="../handle/handle_quick_add_member.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="student_id">Mã số sinh viên:</label>
                        <input type="text" id="student_id" name="student_id" class="form-control" required 
                               placeholder="VD: B20DCCN001">
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Tên đăng nhập:</label>
                        <input type="text" id="username" name="username" class="form-control" required 
                               placeholder="VD: nguyenvana">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Họ và tên:</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" required 
                               placeholder="VD: Nguyễn Văn A">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" class="form-control" required 
                               placeholder="VD: nguyenvana@example.com">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="faculty">Khoa/Viện:</label>
                        <input type="text" id="faculty" name="faculty" class="form-control" required 
                               placeholder="VD: Công nghệ thông tin">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mật khẩu:</label>
                        <input type="password" id="password" name="password" class="form-control" required 
                               placeholder="Nhập mật khẩu">
                    </div>
                </div>

                <div class="form-group">
                    <label for="role">Vai trò trong hệ thống:</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="student">🎓 Sinh viên</option>
                        <option value="club_member">👤 Thành viên CLB</option>
                        <?php if ($currentUser["role"] == "admin"): ?>
                        <option value="club_manager">👑 Quản lý CLB</option>
                        <option value="admin">⚡ Quản trị viên</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">➕ Thêm thành viên</button>
                    <button type="button" class="btn btn-secondary" onclick="hideQuickAddForm()">Hủy</button>
                </div>
            </form>
        </div>

        <!-- Chọn CLB để quản lý -->
        <div class="section">
            <h3>🏢 Chọn Câu lạc bộ để quản lý thành viên</h3>
            <?php if (!empty($manageableClubs)): ?>
                <div class="club-selector">
                    <select id="clubSelector" class="form-control" onchange="changeClub(this.value)">
                        <option value="">-- Chọn CLB để quản lý --</option>
                        <?php foreach ($manageableClubs as $club): ?>
                            <option value="<?php echo $club["id"]; ?>" <?php echo $club_id == $club["id"] ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($club["name"]); ?> 
                                (<?php echo $club["member_role"]; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Bạn không có quyền quản lý thành viên của CLB nào.</p>
                    <div class="action-buttons">
                        <a href="clubs.php" class="btn btn-primary">Khám phá các CLB</a>
                        <button class="btn btn-success" onclick="showQuickAddForm()">
                            ➕ Thêm thành viên mới
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($currentClub): ?>
        <!-- Thông tin CLB -->
        <div class="section">
            <div class="section-header">
                <h3>🏢 <?php echo htmlspecialchars($currentClub["name"]); ?></h3>
                <span class="club-code">Mã: <?php echo $currentClub["club_code"]; ?></span>
            </div>
            <p class="club-description"><?php echo htmlspecialchars($currentClub["description"]); ?></p>
            <div class="club-stats">
                <div class="stat-badge">
                    <span class="stat-number"><?php echo count($clubMembers); ?></span>
                    <span class="stat-label">Thành viên</span>
                </div>
                <div class="stat-badge">
                    <span class="stat-number"><?php echo count($pendingRequests); ?></span>
                    <span class="stat-label">Yêu cầu chờ</span>
                </div>
            </div>
        </div>

        <!-- Yêu cầu tham gia chờ duyệt -->
        <?php if (!empty($pendingRequests)): ?>
        <div class="section">
            <div class="section-header">
                <h3>📨 Yêu cầu tham gia chờ duyệt</h3>
                <span class="badge badge-warning"><?php echo count($pendingRequests); ?></span>
            </div>
            
            <div class="requests-list">
                <?php foreach ($pendingRequests as $request): ?>
                    <div class="request-item">
                        <div class="request-info">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($request["full_name"], 0, 1)); ?>
                            </div>
                            <div class="user-details">
                                <h4><?php echo htmlspecialchars($request["full_name"]); ?></h4>
                                <p class="user-meta">
                                    🎓 Mã SV: <?php echo $request["student_id"]; ?> | 
                                    🏛️ Khoa: <?php echo $request["faculty"]; ?> |
                                    📧 <?php echo $request["email"]; ?>
                                </p>
                                <p class="request-time">
                                    📅 Yêu cầu: <?php echo Helper::formatDate($request["requested_at"], "d/m/Y H:i"); ?>
                                </p>
                            </div>
                        </div>
                        <div class="request-actions">
                            <form action="../handle/handle_member_request.php" method="POST" style="display: inline;">
                                <input type="hidden" name="request_id" value="<?php echo $request["id"]; ?>">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="club_id" value="<?php echo $club_id; ?>">
                                <button type="submit" class="btn btn-success btn-sm">
                                    ✅ Chấp nhận
                                </button>
                            </form>
                            <form action="../handle/handle_member_request.php" method="POST" style="display: inline;">
                                <input type="hidden" name="request_id" value="<?php echo $request["id"]; ?>">
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="club_id" value="<?php echo $club_id; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">
                                    ❌ Từ chối
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Danh sách thành viên CLB -->
        <div class="section">
            <div class="section-header">
                <h3>👥 Danh sách thành viên CLB</h3>
                <span class="member-count"><?php echo count($clubMembers); ?> thành viên</span>
            </div>

            <?php if (!empty($clubMembers)): ?>
                <div class="members-table-container">
                    <table class="members-table">
                        <thead>
                            <tr>
                                <th>Thành viên</th>
                                <th>Thông tin</th>
                                <th>Vai trò</th>
                                <th>Ngày tham gia</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clubMembers as $member): ?>
                                <tr>
                                    <td>
                                        <div class="member-info">
                                            <div class="member-avatar">
                                                <?php echo strtoupper(substr($member["full_name"], 0, 1)); ?>
                                            </div>
                                            <div class="member-details">
                                                <strong><?php echo htmlspecialchars($member["full_name"]); ?></strong>
                                                <div class="member-email"><?php echo $member["email"]; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="member-meta">
                                            <div>🎓 <?php echo $member["student_id"]; ?></div>
                                            <div>🏛️ <?php echo $member["faculty"]; ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="member-role <?php echo $member["role"]; ?>">
                                            <?php 
                                            $roleNames = array(
                                                "president" => "👑 Chủ tịch",
                                                "vice_president" => "⭐ Phó CT",
                                                "secretary" => "📝 Thư ký",
                                                "treasurer" => "💰 Thủ quỹ",
                                                "member" => "👤 Thành viên"
                                            );
                                            echo $roleNames[$member["role"]] ?? $member["role"];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo Helper::formatDate($member["join_date"], "d/m/Y"); ?>
                                    </td>
                                    <td>
                                        <div class="member-actions">
                                            <?php if ($currentUser["role"] == "admin" || in_array($currentUser["member_role"] ?? '', array("president", "vice_president"))): ?>
                                                <?php if ($member["role"] != "president"): ?>
                                                    <button class="btn btn-sm btn-outline" onclick="showEditRoleModal(<?php echo $member['user_id']; ?>, '<?php echo $member['role']; ?>', '<?php echo $member['full_name']; ?>')">
                                                        ✏️ Sửa
                                                    </button>
                                                    <form action="../handle/handle_member_management.php" method="POST" style="display: inline;">
                                                        <input type="hidden" name="user_id" value="<?php echo $member["user_id"]; ?>">
                                                        <input type="hidden" name="club_id" value="<?php echo $club_id; ?>">
                                                        <input type="hidden" name="action" value="remove">
                                                        <button type="submit" class="btn btn-sm btn-danger">
                                                            🗑️ Xóa
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted">Không thể chỉnh sửa</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>CLB chưa có thành viên nào.</p>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal chỉnh sửa vai trò -->
<div id="editRoleModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ Chỉnh sửa vai trò</h3>
            <span class="close" onclick="closeEditRoleModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="editRoleForm" action="../handle/handle_member_management.php" method="POST">
                <input type="hidden" name="user_id" id="editUserId">
                <input type="hidden" name="club_id" value="<?php echo $club_id; ?>">
                <input type="hidden" name="action" value="update_role">
                
                <div class="form-group">
                    <label for="new_role">Vai trò cho <span id="memberName"></span>:</label>
                    <select name="new_role" id="new_role" class="form-control" required>
                        <option value="member">👤 Thành viên</option>
                        <option value="vice_president">⭐ Phó Chủ tịch</option>
                        <option value="secretary">📝 Thư ký</option>
                        <option value="treasurer">💰 Thủ quỹ</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">💾 Lưu</button>
                    <button type="button" class="btn btn-secondary" onclick="closeEditRoleModal()">Hủy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function changeClub(clubId) {
    if (clubId) {
        window.location.href = 'members.php?club_id=' + clubId;
    }
}

function showQuickAddForm() {
    document.getElementById('quickAddForm').style.display = 'block';
    document.getElementById('quickAddForm').scrollIntoView({ behavior: 'smooth' });
}

function hideQuickAddForm() {
    document.getElementById('quickAddForm').style.display = 'none';
}

function showEditRoleModal(userId, currentRole, memberName) {
    document.getElementById('editUserId').value = userId;
    document.getElementById('memberName').textContent = memberName;
    document.getElementById('new_role').value = currentRole;
    document.getElementById('editRoleModal').style.display = 'block';
}

function closeEditRoleModal() {
    document.getElementById('editRoleModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('editRoleModal');
    if (event.target == modal) {
        closeEditRoleModal();
    }
}
</script>

<?php include "footer.php"; ?>
EOD;

    file_put_contents("members.php", $code);
    return "✅ Đã tạo file members.php";
}

function createMembersCSS() {
    $css_code = <<<'EOD'
/* members.css - CSS cho trang quản lý thành viên */

.club-selector {
    max-width: 400px;
    margin-bottom: 1rem;
}

.club-stats {
    display: flex;
    gap: 1rem;
    margin-top: 1rem;
}

.stat-badge {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
    text-align: center;
    min-width: 100px;
    border: 1px solid #e9ecef;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: #667eea;
}

.stat-label {
    font-size: 0.8rem;
    color: #666;
}

.requests-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.request-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #ffc107;
    transition: all 0.3s ease;
}

.request-item:hover {
    background: #e9ecef;
    transform: translateY(-2px);
}

.request-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex: 1;
}

.user-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: #667eea;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.2rem;
    flex-shrink: 0;
}

.user-details h4 {
    margin: 0 0 0.5rem 0;
    color: #2c3e50;
}

.user-meta, .request-time {
    margin: 0.25rem 0;
    font-size: 0.85rem;
    color: #666;
}

.request-actions {
    display: flex;
    gap: 0.5rem;
    flex-shrink: 0;
}

.members-table-container {
    overflow-x: auto;
    margin-top: 1rem;
}

.members-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.members-table th {
    background: #667eea;
    color: white;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    border: none;
}

.members-table td {
    padding: 1rem;
    border-bottom: 1px solid #e9ecef;
    vertical-align: middle;
}

.members-table tr:last-child td {
    border-bottom: none;
}

.members-table tr:hover {
    background: #f8f9fa;
}

.member-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.member-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #667eea;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    flex-shrink: 0;
}

.member-details strong {
    display: block;
    margin-bottom: 0.25rem;
    color: #2c3e50;
}

.member-email {
    font-size: 0.8rem;
    color: #666;
}

.member-meta {
    font-size: 0.85rem;
    color: #666;
}

.member-role {
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

.member-role.president {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.member-role.vice_president {
    background: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.member-role.secretary {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.member-role.treasurer {
    background: #e2e3e5;
    color: #383d41;
    border: 1px solid #d6d8db;
}

.member-role.member {
    background: #f8f9fa;
    color: #6c757d;
    border: 1px solid #e9ecef;
}

.member-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background-color: white;
    padding: 0;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
}

.modal-header {
    padding: 1.5rem;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8f9fa;
    border-radius: 8px 8px 0 0;
}

.modal-header h3 {
    margin: 0;
    color: #2c3e50;
}

.close {
    font-size: 1.5rem;
    cursor: pointer;
    color: #666;
    background: none;
    border: none;
    padding: 0;
}

.close:hover {
    color: #333;
}

.modal-body {
    padding: 1.5rem;
}

.action-buttons {
    display: flex;
    gap: 1rem;
    margin-top: 1rem;
    flex-wrap: wrap;
}

.empty-state {
    text-align: center;
    padding: 2rem;
    color: #666;
}

.empty-state p {
    margin-bottom: 1rem;
}

/* Quick add form styling */
#quickAddForm {
    background: #f0f9ff;
    border-left: 4px solid #0d6efd;
}

/* Responsive design */
@media (max-width: 768px) {
    .request-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .request-actions {
        width: 100%;
        justify-content: flex-end;
    }
    
    .club-stats {
        flex-direction: column;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .action-buttons .btn {
        width: 100%;
        text-align: center;
    }
    
    .member-actions {
        flex-direction: column;
    }
    
    .members-table {
        font-size: 0.8rem;
    }
    
    .member-info {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .modal-content {
        width: 95%;
        margin: 1rem;
    }
}

@media (max-width: 480px) {
    .stat-badge {
        min-width: auto;
        padding: 0.75rem;
    }
    
    .user-avatar {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
    
    .member-avatar {
        width: 35px;
        height: 35px;
        font-size: 0.9rem;
    }
    
    .request-actions {
        flex-direction: column;
    }
    
    .request-actions .btn {
        width: 100%;
        text-align: center;
    }
}

/* Animation for modal */
@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-content {
    animation: modalFadeIn 0.3s ease-out;
}

/* Form styling */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #333;
}

.form-control {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

.form-control:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 1.5rem;
    padding-top: 1rem;
    border-top: 1px solid #e9ecef;
}

/* Badge styling */
.badge {
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
}

.badge-warning {
    background: #fff3cd;
    color: #856404;
}

/* Section styling */
.section {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 1.5rem;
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
    margin: 0;
    color: #2c3e50;
}

.member-count {
    color: #666;
    font-size: 0.9rem;
}

.club-code {
    background: #667eea;
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
}

.club-description {
    color: #666;
    line-height: 1.5;
    margin-bottom: 0;
}
EOD;

    $css_dir = __DIR__ . '/../Css';
    if (!is_dir($css_dir)) {
        mkdir($css_dir, 0755, true);
    }
    file_put_contents($css_dir . '/members.css', $css_code);
    return "✅ Đã tạo file members.css";
}

function createQuickAddMemberHandler() {
    $base_dir = __DIR__;
    $code = <<<'EOD'
<?php
require_once "../config.php";
session_start();

$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("../view/login.php");
}

if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/members.php");
}

$currentUser = $auth->getCurrentUser();

// Chỉ admin và club_manager mới được thêm thành viên mới
if (!in_array($currentUser["role"], array("admin", "club_manager"))) {
    $_SESSION["error"] = "Bạn không có quyền thêm thành viên mới!";
    Helper::redirect("../view/members.php");
}

$student_id = Helper::getPost("student_id");
$username = Helper::getPost("username");
$full_name = Helper::getPost("full_name");
$email = Helper::getPost("email");
$faculty = Helper::getPost("faculty");
$password = Helper::getPost("password");
$role = Helper::getPost("role");

// Kiểm tra dữ liệu
if (empty($student_id) || empty($username) || empty($full_name) || empty($email) || empty($faculty) || empty($password)) {
    $_SESSION["error"] = "Vui lòng điền đầy đủ thông tin!";
    Helper::redirect("../view/members.php");
}

try {
    $db = new Database();
    
    // Kiểm tra username đã tồn tại chưa
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $db->executeQuery($sql, array($username));
    if ($stmt && $stmt->fetch()) {
        $_SESSION["error"] = "Tên đăng nhập đã tồn tại!";
        Helper::redirect("../view/members.php");
    }
    
    // Kiểm tra email đã tồn tại chưa
    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $db->executeQuery($sql, array($email));
    if ($stmt && $stmt->fetch()) {
        $_SESSION["error"] = "Email đã tồn tại!";
        Helper::redirect("../view/members.php");
    }
    
    // Kiểm tra mã sinh viên đã tồn tại chưa
    $sql = "SELECT id FROM users WHERE student_id = ?";
    $stmt = $db->executeQuery($sql, array($student_id));
    if ($stmt && $stmt->fetch()) {
        $_SESSION["error"] = "Mã sinh viên đã tồn tại!";
        Helper::redirect("../view/members.php");
    }
    
    // Mã hóa mật khẩu
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Thêm user mới
    $sql = "INSERT INTO users (student_id, username, password, full_name, email, faculty, role, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
    
    $params = array($student_id, $username, $hashed_password, $full_name, $email, $faculty, $role);
    $result = $db->executeQuery($sql, $params);
    
    if ($result) {
        $_SESSION["success"] = "✅ Đã thêm thành viên mới thành công!";
    } else {
        $_SESSION["error"] = "❌ Lỗi khi thêm thành viên mới!";
    }
    
} catch (Exception $e) {
    $_SESSION["error"] = "Lỗi: " . $e->getMessage();
}

Helper::redirect("../view/members.php");
EOD;

    $handle_dir = __DIR__ . '/../handle';
    if (!is_dir($handle_dir)) {
        mkdir($handle_dir, 0755, true);
    }
    file_put_contents($handle_dir . '/handle_quick_add_member.php', $code);
    return "✅ Đã tạo file handle_quick_add_member.php";
}

function createMemberManagementHandler() {
    $base_dir = __DIR__;
    $code = <<<'EOD'
<?php
require_once "../config.php";
session_start();

$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("../view/login.php");
}

if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/members.php");
}

$currentUser = $auth->getCurrentUser();
$clubFunctions = new ClubFunctions();

$user_id = Helper::getPost("user_id");
$club_id = Helper::getPost("club_id");
$action = Helper::getPost("action");
$new_role = Helper::getPost("new_role");

if (empty($club_id) || empty($action)) {
    $_SESSION["error"] = "Thiếu thông tin cần thiết!";
    Helper::redirect("../view/members.php");
}

try {
    $hasPermission = false;
    
    if ($currentUser["role"] == "admin") {
        $hasPermission = true;
    } else {
        $userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
        foreach ($userClubs as $club) {
            if ($club["id"] == $club_id && in_array($club["member_role"], array("president", "vice_president"))) {
                $hasPermission = true;
                break;
            }
        }
    }
    
    if (!$hasPermission) {
        $_SESSION["error"] = "Bạn không có quyền thực hiện thao tác này!";
        Helper::redirect("../view/members.php?club_id=" . $club_id);
    }
    
    if ($action == "update_role") {
        if (empty($user_id) || empty($new_role)) {
            $_SESSION["error"] = "Vui lòng chọn vai trò mới!";
            Helper::redirect("../view/members.php?club_id=" . $club_id);
        }
        
        $sql = "SELECT role FROM club_members WHERE user_id = ? AND club_id = ?";
        $stmt = $clubFunctions->db->executeQuery($sql, array($user_id, $club_id));
        $currentRole = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC)['role'] : '';
        
        if ($currentRole == 'president') {
            $_SESSION["error"] = "Không thể thay đổi vai trò của Chủ tịch!";
            Helper::redirect("../view/members.php?club_id=" . $club_id);
        }
        
        $sql = "UPDATE club_members SET role = ? WHERE user_id = ? AND club_id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($new_role, $user_id, $club_id));
        
        if ($result) {
            $_SESSION["success"] = "Đã cập nhật vai trò thành công!";
        } else {
            $_SESSION["error"] = "Lỗi khi cập nhật vai trò!";
        }
    } elseif ($action == "remove") {
        if (empty($user_id)) {
            $_SESSION["error"] = "Thiếu thông tin thành viên!";
            Helper::redirect("../view/members.php?club_id=" . $club_id);
        }
        
        $sql = "SELECT role FROM club_members WHERE user_id = ? AND club_id = ?";
        $stmt = $clubFunctions->db->executeQuery($sql, array($user_id, $club_id));
        $currentRole = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC)['role'] : '';
        
        if ($currentRole == 'president') {
            $_SESSION["error"] = "Không thể xóa Chủ tịch khỏi CLB!";
            Helper::redirect("../view/members.php?club_id=" . $club_id);
        }
        
        $sql = "DELETE FROM club_members WHERE user_id = ? AND club_id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($user_id, $club_id));
        
        if ($result) {
            $_SESSION["success"] = "Đã xóa thành viên khỏi CLB!";
        } else {
            $_SESSION["error"] = "Lỗi khi xóa thành viên!";
        }
    }
    
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra: " . $e->getMessage();
}

Helper::redirect("../view/members.php?club_id=" . $club_id);
EOD;

    $handle_dir = __DIR__ . '/../handle';
    if (!is_dir($handle_dir)) {
        mkdir($handle_dir, 0755, true);
    }
    file_put_contents($handle_dir . '/handle_member_management.php', $code);
    return "✅ Đã tạo file handle_member_management.php";
}

function createMemberRequestHandler() {
    $base_dir = __DIR__;
    $code = <<<'EOD'
<?php
require_once "../config.php";
session_start();

$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("../view/login.php");
}

if (!Helper::isPost()) {
    $_SESSION["error"] = "Phương thức không hợp lệ!";
    Helper::redirect("../view/members.php");
}

$currentUser = $auth->getCurrentUser();
$clubFunctions = new ClubFunctions();

$request_id = Helper::getPost("request_id");
$action = Helper::getPost("action");
$club_id = Helper::getPost("club_id");

if (empty($request_id) || empty($action) || empty($club_id)) {
    $_SESSION["error"] = "Thiếu thông tin cần thiết!";
    Helper::redirect("../view/members.php");
}

try {
    $hasPermission = false;
    
    if ($currentUser["role"] == "admin") {
        $hasPermission = true;
    } else {
        $userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
        foreach ($userClubs as $club) {
            if ($club["id"] == $club_id && in_array($club["member_role"], array("president", "vice_president"))) {
                $hasPermission = true;
                break;
            }
        }
    }
    
    if (!$hasPermission) {
        $_SESSION["error"] = "Bạn không có quyền xử lý yêu cầu này!";
        Helper::redirect("../view/members.php?club_id=" . $club_id);
    }
    
    $sql = "SELECT cm.* FROM club_members cm WHERE cm.id = ?";
    $stmt = $clubFunctions->db->executeQuery($sql, array($request_id));
    $request = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    
    if (!$request) {
        $_SESSION["error"] = "Yêu cầu không tồn tại!";
        Helper::redirect("../view/members.php?club_id=" . $club_id);
    }
    
    if ($action == "approve") {
        $sql = "UPDATE club_members SET status = 'active', join_date = NOW() WHERE id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($request_id));
        
        if ($result) {
            $_SESSION["success"] = "Đã chấp nhận yêu cầu tham gia!";
        } else {
            $_SESSION["error"] = "Lỗi khi chấp nhận yêu cầu!";
        }
    } elseif ($action == "reject") {
        $sql = "DELETE FROM club_members WHERE id = ?";
        $result = $clubFunctions->db->executeQuery($sql, array($request_id));
        
        if ($result) {
            $_SESSION["success"] = "Đã từ chối yêu cầu tham gia!";
        } else {
            $_SESSION["error"] = "Lỗi khi từ chối yêu cầu!";
        }
    }
    
} catch (Exception $e) {
    $_SESSION["error"] = "Có lỗi xảy ra: " . $e->getMessage();
}

Helper::redirect("../view/members.php?club_id=" . $club_id);
EOD;

    $handle_dir = __DIR__ . '/../handle';
    if (!is_dir($handle_dir)) {
        mkdir($handle_dir, 0755, true);
    }
    file_put_contents($handle_dir . '/handle_member_request.php', $code);
    return "✅ Đã tạo file handle_member_request.php";
}

// Chạy setup
echo "<pre>";
echo "🚀 Bắt đầu setup chức năng quản lý thành viên...\n\n";

echo createMembersPage() . "\n";
echo createMembersCSS() . "\n";
echo createQuickAddMemberHandler() . "\n";
echo createMemberManagementHandler() . "\n";
echo createMemberRequestHandler() . "\n";

echo "\n🎉 Setup hoàn tất! Các file đã được tạo:\n";
echo "📁 members.php - Trang quản lý thành viên chính\n";
echo "📁 Css/members.css - File CSS cho trang thành viên\n";
echo "📁 handle_quick_add_member.php - Xử lý thêm thành viên mới vào hệ thống\n";
echo "📁 handle_member_management.php - Xử lý quản lý thành viên trong CLB\n";
echo "📁 handle_member_request.php - Xử lý yêu cầu tham gia CLB\n";

echo "\n✅ Tất cả chức năng đã sẵn sàng! Truy cập: members.php\n";
echo "</pre>";