<div class="sidebar bg-dark text-white p-4" style="width:280px;position:fixed;height:100vh;">
    <h3 class="text-center text-warning"><i class="bi bi-stars"></i> CLB Manager</h3>
    <div class="text-center my-4">
        <img src="../../images/avatars/<?=$_SESSION['avatar']??'default.png'?>" class="rounded-circle" width="90" height="90">
        <h6 class="mt-2"><?=htmlspecialchars($_SESSION['full_name'])?></h6>
        <small><?=getRoleName($_SESSION['role'])?></small>
    </div>
    <hr>
    <a href="views_dashboard_index.php" class="btn btn-primary w-100 mb-2">Dashboard</a>
    <a href="../../handles/handles_logout.php" class="btn btn-danger w-100">Đăng xuất</a>
</div>