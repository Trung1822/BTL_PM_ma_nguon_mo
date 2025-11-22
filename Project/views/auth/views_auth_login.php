<?php
require_once '../../functions/functions_common.php';
if (isLoggedIn()) redirect('../../views/dashboard/views_dashboard_index.php');
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><title>Đăng nhập</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-primary d-flex align-items-center min-vh-100">
<div class="container"><div class="row justify-content-center"><div class="col-md-4">
    <div class="card shadow"><div class="card-body p-5">
        <h3 class="text-center mb-4">Đăng nhập</h3>
        <?php if($error): ?><div class="alert alert-danger"><?=$error?></div><?php endif; ?>
        <form action="../../handles/handles_login.php" method="POST">
            <input type="text" name="username" class="form-control mb-3" placeholder="Tên đăng nhập / Email" required>
            <input type="password" name="password" class="form-control mb-4" placeholder="Mật khẩu" required>
            <button type="submit" class="btn btn-primary w-100">Đăng nhập</button>
        </form>
    </div></div>
</div></div></div>
</body></html>