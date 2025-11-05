<?php
require_once "../config.php";
require_once "../function/club_functions.php";
$auth = new Auth();
if (!$auth->validateSession()) {
    Helper::redirect("login.php");
}

$currentUser = $auth->getCurrentUser();
$clubFunctions = new ClubFunctions();

// Lấy tất cả activities (không phân biệt CLB)
$upcomingActivities = $clubFunctions->getAllActivities(10);

// Lấy danh sách CLB mà user có quyền tạo hoạt động
$userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
$manageableClubs = array();

foreach ($userClubs as $club) {
    if (in_array($club["member_role"], array("president", "vice_president"))) {
        $manageableClubs[] = $club;
    }
}

// Admin có thể tạo hoạt động cho mọi CLB
if ($currentUser["role"] == "admin") {
    $allClubs = $clubFunctions->getAllClubs();
    foreach ($allClubs as $club) {
        $manageableClubs[] = array(
            "id" => $club["id"],
            "name" => $club["name"],
            "member_role" => "admin"
        );
    }
} else {
    foreach ($userClubs as $club) {
        if (in_array($club["member_role"], array("president", "vice_president"))) {
            $manageableClubs[] = $club;
        }
    }
}
?>
<?php include "header.php"; ?>
<div class="dashboard-container">
    <div class="sidebar">
        <?php include "component/sidebar.php"; ?>
    </div>
    <div class="main-content">
        <div class="page-header">
            <h1>📅 Hoạt động</h1>
            <?php if (!empty($manageableClubs)): ?>
                <button class="btn btn-primary" onclick="showCreateActivityForm()">+ Tạo hoạt động</button>
            <?php endif; ?>
        </div>

        <!-- Form tạo hoạt động -->
        <div id="createActivityForm" style="display: none; margin-bottom: 2rem; padding: 1.5rem; background: #f8f9fa; border-radius: 8px;">
            <h3>🎯 Tạo hoạt động mới</h3>
            
            <?php if (empty($manageableClubs)): ?>
                <div class="alert alert-warning">
                    <p>Bạn cần là Chủ tịch hoặc Phó Chủ tịch của một CLB để tạo hoạt động.</p>
                    <a href="clubs.php" class="btn btn-sm btn-outline">Tham gia CLB ngay</a>
                </div>
            <?php else: ?>
                <form action="../handle/handle_create_activity.php" method="POST">
                    <div class="form-group">
                        <label for="activity_title">Tiêu đề hoạt động:</label>
                        <input type="text" id="activity_title" name="title" required placeholder="Ví dụ: Workshop Lập trình Web cơ bản">
                    </div>
                    
                    <div class="form-group">
                        <label for="activity_description">Mô tả chi tiết:</label>
                        <textarea id="activity_description" name="description" rows="4" placeholder="Mô tả chi tiết về hoạt động, nội dung, đối tượng tham gia..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="activity_type">Loại hoạt động:</label>
                            <select id="activity_type" name="activity_type" required>
                                <option value="">-- Chọn loại hoạt động --</option>
                                <option value="meeting">🤝 Meeting/Buổi họp</option>
                                <option value="event">🎉 Sự kiện</option>
                                <option value="workshop">🔧 Workshop/Đào tạo</option>
                                <option value="competition">🏆 Cuộc thi</option>
                                <option value="volunteer">❤️ Hoạt động tình nguyện</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="club_id">Câu lạc bộ tổ chức:</label>
                            <select id="club_id" name="club_id" required>
                                <option value="">-- Chọn CLB --</option>
                                <?php foreach ($manageableClubs as $club): ?>
                                    <option value="<?php echo $club["id"]; ?>">
                                        <?php echo htmlspecialchars($club["name"]); ?> 
                                        (<?php echo $club["member_role"]; ?>)
                                    </option>
                                <?php endforeach; ?>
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
                        <label for="location">Địa điểm tổ chức:</label>
                        <input type="text" id="location" name="location" placeholder="Ví dụ: Phòng A1.201, Hội trường lớn...">
                    </div>
                    
                    <div class="form-group">
                        <label for="max_participants">Số người tham gia tối đa:</label>
                        <input type="number" id="max_participants" name="max_participants" value="50" min="1" max="1000">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">🎯 Tạo hoạt động</button>
                        <button type="button" class="btn btn-secondary" onclick="hideCreateActivityForm()">Hủy</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Danh sách hoạt động -->
        <div class="section">
            <h3>📅 Hoạt động sắp tới</h3>
            <?php if (!empty($upcomingActivities)): ?>
                <!-- Hiển thị danh sách hoạt động -->
                <div class="activity-list">
                    <?php foreach ($upcomingActivities as $activity): ?>
                        <div class="activity-card">
                            <div class="activity-header">
                                <h4><?php echo htmlspecialchars($activity["title"]); ?></h4>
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
                            <p class="activity-description"><?php echo htmlspecialchars($activity["description"]); ?></p>
                            <div class="activity-info">
                                <span>🏢 <?php echo htmlspecialchars($activity["club_name"]); ?></span>
                                <span>📅 <?php echo Helper::formatDate($activity["start_time"], "d/m/Y H:i"); ?></span>
                                <span>📍 <?php echo htmlspecialchars($activity["location"]); ?></span>
                                <span>👥 <?php echo $activity["current_participants"]; ?>/<?php echo $activity["max_participants"]; ?> người</span>
                            </div>
                            <div class="activity-actions">
                                <button class="btn btn-sm btn-primary">Tham gia</button>
                                <button class="btn btn-sm btn-info">Chi tiết</button>
                                <?php if ($currentUser["role"] == "admin"): ?>
                                    <button class="btn btn-sm btn-warning">Chỉnh sửa</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div style="text-align: center; padding: 2rem;">
                        <h4 style="color: #666; margin-bottom: 1rem;">📭 Chưa có hoạt động sắp tới</h4>
                        <p style="color: #888; margin-bottom: 1.5rem;">
                            <?php if ($currentUser["role"] == "admin"): ?>
                                Là Admin, bạn có thể tạo hoạt động cho bất kỳ CLB nào!
                            <?php else: ?>
                                Hãy là người đầu tiên tạo hoạt động cho CLB!
                            <?php endif; ?>
                        </p>
                        
                        <?php if (!empty($manageableClubs)): ?>
                            <button class="btn btn-success" onclick="showCreateActivityForm()">
                                🎯 Tạo hoạt động ngay
                            </button>
                            <p style="margin-top: 1rem; font-size: 0.9rem; color: #666;">
                                <?php if ($currentUser["role"] == "admin"): ?>
                                    Bạn có thể tạo hoạt động cho <?php echo count($manageableClubs); ?> CLB
                                <?php else: ?>
                                    Bạn có quyền tạo hoạt động cho <?php echo count($manageableClubs); ?> CLB
                                <?php endif; ?>
                            </p>
                        <?php else: ?>
                            <div style="background: #fff3cd; padding: 1rem; border-radius: 8px; border-left: 4px solid #ffc107;">
                                <p style="margin: 0; color: #856404;">
                                    <strong>💡 Để tạo hoạt động:</strong><br>
                                    - Tham gia CLB với vai trò <strong>Chủ tịch</strong> hoặc <strong>Phó chủ tịch</strong><br>
                                    - Hoặc đề xuất hoạt động với quản lý CLB
                                </p>
                                <a href="clubs.php" class="btn btn-warning btn-sm" style="margin-top: 0.5rem;">
                                    📋 Xem các CLB có thể tham gia
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showCreateActivityForm() {
    document.getElementById("createActivityForm").style.display = "block";
    
    // Ưu tiên sử dụng thời gian từ dashboard
    const savedStartTime = localStorage.getItem('suggestedStartTime');
    const savedEndTime = localStorage.getItem('suggestedEndTime');
    
    if (savedStartTime && savedEndTime) {
        // Sử dụng thời gian đã lưu từ dashboard
        document.getElementById('start_time').value = savedStartTime;
        document.getElementById('end_time').value = savedEndTime;
        
        // Xóa thời gian đã lưu sau khi sử dụng
        localStorage.removeItem('suggestedStartTime');
        localStorage.removeItem('suggestedEndTime');
    } else {
        // Mặc định: 2 giờ sau từ bây giờ
        const now = new Date();
        const startTime = new Date(now.getTime() + 2 * 60 * 60 * 1000);
        const endTime = new Date(startTime.getTime() + 2 * 60 * 60 * 1000);
        
        document.getElementById('start_time').value = formatDateTimeLocal(startTime);
        document.getElementById('end_time').value = formatDateTimeLocal(endTime);
    }
    
    // Đặt min attribute
    const now = new Date();
    document.getElementById('start_time').min = formatDateTimeLocal(now);
}

function hideCreateActivityForm() {
    document.getElementById("createActivityForm").style.display = "none";
    document.querySelector('#createActivityForm form').reset();
}

function formatDateTimeLocal(date) {
    return date.toISOString().slice(0, 16);
}

// Kiểm tra thời gian khi form submit
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('#createActivityForm form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const startTime = new Date(document.getElementById('start_time').value);
            const endTime = new Date(document.getElementById('end_time').value);
            const now = new Date();
            
            if (startTime <= now) {
                e.preventDefault();
                alert('Thời gian bắt đầu phải sau thời điểm hiện tại!');
                return false;
            }
            
            if (endTime <= startTime) {
                e.preventDefault();
                alert('Thời gian kết thúc phải sau thời gian bắt đầu!');
                return false;
            }
        });
    }
});
</script>

<style>
/* Cải thiện dropdown */
.form-group select {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    background: white;
    transition: border-color 0.3s ease;
}

.form-group select:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Alert warning */
.alert-warning {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    color: #856404;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
}

/* Responsive cho datetime input */
input[type="datetime-local"] {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

input[type="datetime-local"]:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Placeholder đẹp hơn */
input::placeholder, textarea::placeholder {
    color: #6c757d;
    opacity: 0.7;
}
</style>

<?php include "footer.php"; ?>