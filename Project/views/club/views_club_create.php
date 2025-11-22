<?php
require_once '../../functions/functions_common.php';
if (!isLoggedIn() || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'club_manager')) redirect('../../views/dashboard/views_dashboard_index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->getConnection();

    $stmt = $conn->prepare("INSERT INTO clubs (name, short_name, logo, faculty, description, founded_date, member_count, status) VALUES (?, ?, ?, ?, ?, ?, 0, 'pending')");
    $stmt->execute([$_POST['name'], $_POST['short_name'], $_POST['logo'] ?? 'default-club.png', $_POST['faculty'], $_POST['description'], $_POST['founded_date']]);
    redirect('../club/views_club_list.php');
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo CLB Mới - CLB Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../css/dashboard.css?v=<?= time() ?>">
</head>
<body>
    <div class="d-flex">
        <?php require_once '../dashboard/layout/views_dashboard_sidebar.php'; ?>

        <main class="flex-grow-1 p-5 bg-light">
            <div class="container-fluid">
                <h1 class="fw-bold mb-4"><i class="bi bi-plus-circle text-success"></i> Tạo Câu lạc bộ Mới</h1>

                <div class="card border-0 shadow">
                    <div class="card-body p-5">
                        <form method="POST">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Tên CLB <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Tên viết tắt</label>
                                    <input type="text" name="short_name" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Khoa <span class="text-danger">*</span></label>
                                    <input type="text" name="faculty" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Ngày thành lập</label>
                                    <input type="date" name="founded_date" class="form-control">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold">Mô tả</label>
                                    <textarea name="description" class="form-control" rows="5"></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold">Logo (tên file)</label>
                                    <input type="text" name="logo" class="form-control" placeholder="it-club.png (tải lên images/logos/)">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success btn-lg w-100 mt-5">
                                <i class="bi bi-check-circle"></i> Tạo CLB
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>