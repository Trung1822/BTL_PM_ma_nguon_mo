<nav class="sidebar-nav">
    <ul>
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link">
                <span class="nav-icon">📊</span>
                <span class="nav-text">Dashboard</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="clubs.php" class="nav-link">
                <span class="nav-icon">🏢</span>
                <span class="nav-text">Câu lạc bộ</span>
            </a>
        </li>
        
        <?php if ($currentUser["role"] == "admin"): ?>
        <li class="nav-item">
            <a href="pending_clubs.php" class="nav-link">
                <span class="nav-icon">⏳</span>
                <span class="nav-text">Duyệt CLB</span>
                <?php
                // Hiển thị badge nếu có CLB chờ duyệt
                $clubFunctions = new ClubFunctions();
                $sql = "SELECT COUNT(*) as count FROM clubs WHERE status = 'pending'";
                $stmt = $clubFunctions->db->executeQuery($sql);
                $pendingCount = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC)['count'] : 0;
                if ($pendingCount > 0): ?>
                    <span class="nav-badge"><?php echo $pendingCount; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <?php endif; ?>
        
        <?php 
        // Hiển thị menu quản lý thành viên nếu user có quyền
        $showMemberManagement = false;
        if ($currentUser["role"] == "admin") {
            $showMemberManagement = true;
        } else {
            $clubFunctions = new ClubFunctions();
            $userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
            foreach ($userClubs as $club) {
                if (in_array($club["member_role"], array("president", "vice_president"))) {
                    $showMemberManagement = true;
                    break;
                }
            }
        }
        ?>
        
        <?php if ($showMemberManagement): ?>
        <li class="nav-item">
            <a href="members.php" class="nav-link">
                <span class="nav-icon">👥</span>
                <span class="nav-text">Quản lý thành viên</span>
            </a>
        </li>
        <?php endif; ?>

        <?php 
        // Hiển thị yêu cầu tham gia nếu user có quyền
        $showMemberRequests = false;
        $pendingRequestsCount = 0;
        
        if ($currentUser["role"] == "admin") {
            $showMemberRequests = true;
            $sql = "SELECT COUNT(*) as count FROM club_members cm 
                    JOIN clubs c ON cm.club_id = c.id 
                    WHERE cm.status = 'pending'";
            $stmt = $clubFunctions->db->executeQuery($sql);
            $pendingRequestsCount = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC)['count'] : 0;
        } else {
            $userClubs = $clubFunctions->getUserClubs($currentUser["id"]);
            foreach ($userClubs as $club) {
                if (in_array($club["member_role"], array("president", "vice_president"))) {
                    $showMemberRequests = true;
                    $sql = "SELECT COUNT(*) as count FROM club_members 
                            WHERE club_id = ? AND status = 'pending'";
                    $stmt = $clubFunctions->db->executeQuery($sql, array($club["id"]));
                    $clubPendingCount = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC)['count'] : 0;
                    $pendingRequestsCount += $clubPendingCount;
                }
            }
        }
        ?>
        
        <?php if ($showMemberRequests): ?>
        <li class="nav-item">
            <a href="member_requests.php" class="nav-link">
                <span class="nav-icon">📨</span>
                <span class="nav-text">Yêu cầu tham gia</span>
                <?php if ($pendingRequestsCount > 0): ?>
                    <span class="nav-badge"><?php echo $pendingRequestsCount; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <?php endif; ?>
        
        <li class="nav-item">
            <a href="activities.php" class="nav-link">
                <span class="nav-icon">📅</span>
                <span class="nav-text">Hoạt động</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="finance.php" class="nav-link">
                <span class="nav-icon">💰</span>
                <span class="nav-text">Tài chính</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="announcements.php" class="nav-link">
                <span class="nav-icon">📢</span>
                <span class="nav-text">Thông báo</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="profile.php" class="nav-link">
                <span class="nav-icon">👤</span>
                <span class="nav-text">Hồ sơ</span>
            </a>
        </li>
        
        <?php if ($currentUser["role"] == "admin"): ?>
        <li class="nav-item">
            <a href="settings.php" class="nav-link">
                <span class="nav-icon">⚙️</span>
                <span class="nav-text">Cài đặt</span>
            </a>
        </li>
        <?php endif; ?>
        
        <li class="nav-item">
            <a href="../handle/handle_logout.php" class="nav-link logout-link">
                <span class="nav-icon">🚪</span>
                <span class="nav-text">Đăng xuất</span>
            </a>
        </li>
    </ul>
</nav>

<style>
.sidebar-nav {
    padding: 1rem 0;
}

.sidebar-nav ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin-bottom: 0.5rem;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 0.75rem 1rem;
    color: #333;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.3s ease;
    position: relative;
}

.nav-link:hover {
    background: #667eea;
    color: white;
    transform: translateX(5px);
}

.nav-link.active {
    background: #667eea;
    color: white;
    font-weight: 600;
}

.nav-icon {
    font-size: 1.2rem;
    margin-right: 0.75rem;
    width: 24px;
    text-align: center;
}

.nav-text {
    flex: 1;
    font-size: 0.9rem;
}

.nav-badge {
    background: #e74c3c;
    color: white;
    border-radius: 12px;
    padding: 0.2rem 0.5rem;
    font-size: 0.7rem;
    font-weight: bold;
    min-width: 20px;
    text-align: center;
}

.logout-link {
    margin-top: 2rem;
    border-top: 1px solid #e9ecef;
    padding-top: 1rem;
}

.logout-link:hover {
    background: #e74c3c;
    color: white;
}

/* Responsive */
@media (max-width: 768px) {
    .nav-text {
        font-size: 0.8rem;
    }
    
    .nav-icon {
        font-size: 1rem;
        margin-right: 0.5rem;
    }
    
    .nav-link {
        padding: 0.5rem 0.75rem;
    }
}

/* Animation */
.nav-link {
    animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Highlight current page */
.nav-link[href*="<?php echo basename($_SERVER['PHP_SELF']); ?>"] {
    background: #667eea;
    color: white;
    font-weight: 600;
}
</style>

<script>
// Thêm active class cho menu item hiện tại
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.nav-link');
    
    navLinks.forEach(link => {
        const linkHref = link.getAttribute('href');
        if (linkHref === currentPage || 
            (currentPage === '' && linkHref === 'dashboard.php') ||
            (linkHref.includes(currentPage) && currentPage !== '')) {
            link.classList.add('active');
        }
    });
});
</script>