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