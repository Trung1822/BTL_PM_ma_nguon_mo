<div class="sidebar bg-dark text-white p-4" style="width:280px;position:fixed;height:100vh;">
    <h3 class="text-center text-warning"><i class="bi bi-stars"></i> CLB Manager</h3>
    <div class="text-center my-4">
        <img src="../../images/avatars/<?=$_SESSION['avatar']??'default.png'?>" class="rounded-circle" width="90" height="90">
        <h6 class="mt-2"><?=htmlspecialchars($_SESSION['full_name'])?></h6>
        <small><?=getRoleName($_SESSION['role'])?></small>
    </div>
    <hr>
    <a href="/Project/views/dashboard/views_dashboard_index.php" class="btn btn-primary w-100 mb-2">Dashboard</a>
    <a href="../club/views_club_list.php" class="list-group-item list-group-item-action text-white bg-dark border-0">
    <i class="bi bi-building"></i> Danh sách CLB</a>
    <a href="/Project/handles/handles_logout.php" class="btn btn-danger w-100 mt-3">
    <i class="bi bi-box-arrow-right"></i> Đăng xuất
</a>
</div>