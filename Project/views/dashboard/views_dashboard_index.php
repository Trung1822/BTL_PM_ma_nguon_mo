<?php 
// ĐÚNG ĐƯỜNG DẪN: phải vào thư mục layout
require_once 'layout/views_dashboard_header.php'; 
?>
<div class="d-flex">
    <!-- Sidebar -->
    <?php require_once 'layout/views_dashboard_sidebar.php'; ?>

    <!-- Main content -->
    <main style="margin-left: 280px; padding: 30px; width: 100%; background:#f8f9fa; min-height:100vh;">
        <div class="container-fluid">
            <h1 class="fw-bold text-primary mb-2">
                Chào mừng trở lại, <strong><?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?></strong>!
            </h1>
            <p class="text-muted">Hôm nay: <?= date('d/m/Y - H:i') ?></p>

            <!-- 4 card thống kê đẹp -->
            <div class="row g-4 mt-4">
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow bg-primary text-white">
                        <div class="card-body text-center py-4">
                            <i class="bi bi-building fs-1"></i>
                            <h2 class="mt-3">50+</h2>
                            <p class="mb-0">Câu lạc bộ</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow bg-success text-white">
                        <div class="card-body text-center py-4">
                            <i class="bi bi-calendar-event fs-1"></i>
                            <h2 class="mt-3">12</h2>
                            <p class="mb-0">Hoạt động tuần này</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow bg-warning text-white">
                        <div class="card-body text-center py-4">
                            <i class="bi bi-people fs-1"></i>
                            <h2 class="mt-3">8</h2>
                            <p class="mb-0">CLB bạn tham gia</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow bg-danger text-white">
                        <div class="card-body text-center py-4">
                            <i class="bi bi-bell fs-1"></i>
                            <h2 class="mt-3">3</h2>
                            <p class="mb-0">Thông báo mới</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5">
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="bi bi-info-circle text-info"></i> Thông báo hệ thống</h5>
                        <p class="text-success">Chào mừng bạn đến với phiên bản mới nhất của CLB Manager!</p>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>