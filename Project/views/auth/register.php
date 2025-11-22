<?php
require_once __DIR__ . '/../../functions/functions_common.php';
if (isLoggedIn()) redirect('../../views/dashboard/views_dashboard_index.php');
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - CLB Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea, #764ba2); min-height: 100vh; display: flex; align-items: center; }
        .card { border-radius: 20px; box-shadow: 0 20px 50px rgba(0,0,0,0.4); }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-primary text-white text-center py-4">
                    <h3><i class="bi bi-person-plus"></i> Đăng ký thành viên</h3>
                </div>
                <div class="card-body p-5">
                    <form action="../../handle/register.php" method="POST">
                        <div class="row g-3">
                            <div class="col-12"><input type="text" name="full_name" class="form-control" placeholder="Họ và tên" required></div>
                            <div class="col-12"><input type="text" name="student_id" class="form-control" placeholder="Mã số sinh viên" required></div>
                            <div class="col-12"><input type="email" name="email" class="form-control" placeholder="Email sinh viên" required></div>
                            <div class="col-12"><input type="password" name="password" class="form-control" placeholder="Mật khẩu" required></div>
                            <div class="col-12"><input type="password" name="password_confirm" class="form-control" placeholder="Nhập lại mật khẩu" required></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg w-100 mt-4">Đăng ký ngay</button>
                    </form>
                    <div class="text-center mt-3">
                        <a href="login.php" class="text-primary">Đã có tài khoản? Đăng nhập</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>