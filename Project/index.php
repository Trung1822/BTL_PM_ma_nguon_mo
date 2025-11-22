<?php
// index.php - Trang chủ công khai - ĐÃ FIX HOÀN HẢO: không giật, ảnh hiện, đường dẫn đúng
require_once __DIR__ . '/functions/functions_common.php';
require_once __DIR__ . '/database.php';

if (isLoggedIn()) {
    redirect('views/dashboard/views_dashboard_index.php');
}

$clubs = [];
$db_error = false;

try {
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn) {
        $stmt = $conn->query("SELECT * FROM clubs WHERE status = 'active' ORDER BY current_members DESC LIMIT 6");
        $clubs = $stmt->fetchAll();
    } else {
        $db_error = true;
    }
} catch (Exception $e) {
    $db_error = true;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CLB Manager - Hệ thống Quản lý Câu lạc bộ Sinh viên</title>
    
    <!-- Bootstrap 5 + Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    
    <!-- Chỉ dùng 1 file CSS duy nhất cho trang chủ -->
    <link rel="stylesheet" href="Css/style_index.css?v=<?= time() ?>">
</head>
<body>

    <!-- Navbar cố định -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
                <i class="bi bi-stars text-warning me-2"></i> CLB Manager
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="#features">Tính năng</a></li>
                    <li class="nav-item"><a class="nav-link" href="#clubs">Câu lạc bộ</a></li>
                    <li class="nav-item ms-3">
                        <a href="views/auth/views_auth_login.php" class="btn btn-outline-light px-4">Đăng nhập</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a href="views/auth/register.php" class="btn btn-primary px-4">Đăng ký</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <section class="hero text-center text-white d-flex align-items-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <h1 class="display-3 fw-bold mb-4">
                        Kết nối đam mê<br>
                        <span class="text-gradient">Quản lý chuyên nghiệp</span>
                    </h1>
                    <p class="lead mb-5">
                        Hệ thống quản lý câu lạc bộ sinh viên hiện đại nhất – nơi mọi hoạt động được tổ chức dễ dàng.
                    </p>
                    <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
                        <a href="view/auth/register.php" class="btn btn-primary btn-lg px-5 py-3">
                            <i class="bi bi-person-plus me-2"></i> Tham gia ngay
                        </a>
                        <a href="#clubs" class="btn btn-outline-light btn-lg px-5 py-3">
                            <i class="bi bi-search me-2"></i> Xem các CLB
                        </a>
                    </div>
                    <div class="mt-5">
                        <p class="text-white-50 mb-0">Hơn <strong>50+</strong> câu lạc bộ đang hoạt động</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Tính năng -->
    <section id="features" class="py-5 bg-light">
        <div class="container py-5 text-center">
            <h2 class="fw-bold">Tại sao chọn CLB Manager?</h2>
            <p class="text-muted">Hệ thống được sinh viên xây dựng cho sinh viên</p>
            <div class="row g-5 mt-3">
                <div class="col-md-4">
                    <div class="feature-card p-4 rounded shadow-sm bg-white h-100">
                        <div class="icon-box bg-primary text-white"><i class="bi bi-people fs-2"></i></div>
                        <h5 class="mt-4">Quản lý thành viên thông minh</h5>
                        <p class="text-muted">Phê duyệt, phân quyền dễ dàng cho từng câu lạc bộ</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card p-4 rounded shadow-sm bg-white h-100">
                        <div class="icon-box bg-success text-white"><i class="bi bi-calendar-event fs-2"></i></div>
                        <h5 class="mt-4">Lịch hoạt động rõ ràng</h5>
                        <p class="text-muted">Tạo sự kiện, đăng ký tham gia, điểm danh tự động</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card p-4 rounded shadow-sm bg-white h-100">
                        <div class="icon-box bg-warning text-white"><i class="bi bi-graph-up-arrow fs-2"></i></div>
                        <h5 class="mt-4">Báo cáo & tài chính minh bạch</h5>
                        <p class="text-muted">Quản lý thu chi, báo cáo hoạt động chi tiết</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Danh sách CLB nổi bật -->
    <section id="clubs" class="py-5">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Các câu lạc bộ nổi bật</h2>
                <p class="text-muted">Khám phá và tham gia ngay hôm nay!</p>
            </div>

            <?php if ($db_error): ?>
                <div class="alert alert-warning text-center">
                    <i class="bi bi-exclamation-triangle"></i> 
                    <strong>Chưa kết nối được dữ liệu!</strong><br>
                    Vui lòng khởi động MySQL và import database.
                </div>
            <?php elseif (empty($clubs)): ?>
                <p class="text-center text-muted py-5">Chưa có câu lạc bộ nào hoạt động.</p>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($clubs as $club): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="club-card h-100 shadow-sm rounded overflow-hidden">
                            <div class="club-logo">
                                  <img src="image/logos/<?= htmlspecialchars($club['logo'] ?? 'default-club.png') ?>" 
                                     alt="<?= htmlspecialchars($club['name']) ?>"
                                     onerror="this.src='images/logos/default-club.png'">
                            </div>
                            <div class="p-4">
                                <h5 class="fw-bold"><?= htmlspecialchars($club['name']) ?></h5>
                                <p class="text-muted small">
                                    <?= htmlspecialchars(substr($club['description'], 0, 110)) ?>...
                                </p>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <small class="text-primary">
                                        <i class="bi bi-people"></i> 
                                        <?= $club['current_members'] ?>/<?= $club['max_members'] ?> thành viên
                                    </small>
                                    <a href="view/auth/login.php" class="btn btn-sm btn-outline-primary">
                                        Xem chi tiết
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="text-center mt-5">
                <a href="view/auth/login.php" class="btn btn-primary btn-lg px-5">
                    Xem tất cả câu lạc bộ <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container text-center">
            <p class="mb-1">&copy; 2025 CLB Manager • Phát triển bởi sinh viên với ❤️</p>
            <p class="small text-white-50">Liên hệ: support@clubmanager.vn</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Hiệu ứng navbar mượt mà -->
    <script>
        const navbar = document.querySelector('.navbar');
        let lastScroll = 0;

        window.addEventListener('scroll', () => {
            const currentScroll = window.pageYOffset;
            
            if (currentScroll <= 0) {
                navbar.classList.remove('scrolled');
                return;
            }
            
            if (currentScroll > lastScroll && !navbar.classList.contains('scrolled')) {
                navbar.classList.add('scrolled');
            } else if (currentScroll < lastScroll && navbar.classList.contains('scrolled')) {
                navbar.classList.remove('scrolled');
            }
            lastScroll = currentScroll;
        });
    </script>
</body>
</html>