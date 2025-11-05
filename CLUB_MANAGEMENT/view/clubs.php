<?php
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
                    <textarea id="description" name="description" rows="6" placeholder="Mô tả chi tiết về câu lạc bộ, mục tiêu, hoạt động, lợi ích cho thành viên..." style="width: 100%; resize: vertical; min-height: 120px;"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="faculty">Khoa:</label>
                        <input type="text" id="faculty" name="faculty">
                    </div>
                    <div class="form-group">
                        <label for="max_members">Số thành viên tối đa:</label>
                        <input type="number" id="max_members" name="max_members" value="50" min="10" max="500">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Tạo CLB</button>
                    <button type="button" class="btn btn-secondary" onclick="hideCreateClubForm()">Hủy</button>
                </div>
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
    // Tự động focus vào ô đầu tiên
    document.getElementById("club_code").focus();
}

function hideCreateClubForm() {
    document.getElementById("createClubForm").style.display = "none";
    // Reset form khi ẩn
    document.querySelector('#createClubForm form').reset();
}
</script>

<?php include "footer.php"; ?>