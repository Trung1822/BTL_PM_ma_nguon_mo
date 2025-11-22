<?php
require_once '../../functions/functions_common.php';
if (!isLoggedIn()) redirect('../../views/auth/views_auth_login.php');

$db = new Database();
$conn = $db->getConnection();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('views_club_list.php');

$stmt = $conn->prepare("SELECT * FROM clubs WHERE id = ?");
$stmt->execute([$id]);
$club = $stmt->fetch();
if (!$club) redirect('views_club_list.php');

// Đếm TẤT CẢ thành viên (kể cả pending, NULL)
$countStmt = $conn->prepare("SELECT COUNT(*) FROM club_members WHERE club_id = ?");
$countStmt->execute([$id]);
$member_count = $countStmt->fetchColumn();

$user_id = $_SESSION['user_id'];
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

// PHÂN TRANG
$itemsPerPage = 10;
$page = max(1, (int)($_GET['member_page'] ?? 1));
$offset = ($page - 1) * $itemsPerPage;

// LẤY TẤT CẢ THÀNH VIÊN (bỏ lọc status để test phân trang chắc chắn hiện)
$membersStmt = $conn->prepare("
    SELECT u.id, u.full_name, u.username, cm.role, COALESCE(cm.status,'active') AS status
    FROM club_members cm 
    JOIN users u ON cm.user_id = u.id 
    WHERE cm.club_id = ?
    ORDER BY 
        CASE cm.role WHEN 'president' THEN 1 WHEN 'vice_president' THEN 2 ELSE 3 END,
        u.full_name ASC
    LIMIT ? OFFSET ?
");
$membersStmt->bindParam(1, $id, PDO::PARAM_INT);
$membersStmt->bindParam(2, $itemsPerPage, PDO::PARAM_INT);
$membersStmt->bindParam(3, $offset, PDO::PARAM_INT);
$membersStmt->execute();
$members = $membersStmt->fetchAll();

$totalPages = ceil($member_count / $itemsPerPage);
$base = '/Project';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=htmlspecialchars($club['name'])?> - CLB Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .club-banner{height:320px;object-fit:cover;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,.2)}
        .info-card{background:white;border-radius:18px;padding:30px;box-shadow:0 8px 25px rgba(0,0,0,.1)}
        .member-item{transition:all .25s;border-left:4px solid transparent}
        .member-item:hover{transform:translateY(-3px);box-shadow:0 8px 25px rgba(0,0,0,.12)!important;border-left-color:#0d6efd;background:#f1f3ff!important}
        .pagination .page-link{border-radius:8px;margin:0 4px;color:#0d6efd;font-weight:500}
        .pagination .page-item.active .page-link{background:#0d6efd;border-color:#0d6efd;color:white}
    </style>
</head>
<body class="bg-light">
<div class="d-flex">
    <?php require_once '../dashboard/layout/views_dashboard_sidebar.php'; ?>

    <main style="margin-left:280px;padding:40px;min-height:100vh">
        <div class="container-fluid">
            <a href="<?= $base ?>/views/club/views_club_list.php" class="text-muted text-decoration-none mb-3 d-block">
                Quay lại danh sách CLB
            </a>
            <h1 class="fw-bold display-5 text-primary"><?=htmlspecialchars($club['name'])?></h1>

            <div class="row g-5 mt-3">
                <div class="col-lg-8">
                    <img src="<?= $base ?>/images/logos/<?=htmlspecialchars($club['logo']??'default-club.png')?>" 
                         class="club-banner w-100" alt="Logo" onerror="this.src='<?= $base ?>/images/logos/default-club.png'">
                    <div class="info-card mt-4">
                        <h4>Giới thiệu về câu lạc bộ</h4>
                        <p class="lead text-dark"><?=nl2br(htmlspecialchars($club['description']??'Chưa có mô tả'))?></p>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="info-card h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="text-info mb-0">Thành viên (<?=$member_count?>)</h4>
                            <?php if($isAdmin): ?>
                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#manageMembersModal">
                                    Quản lý
                                </button>
                            <?php endif; ?>
                        </div>

                        <div class="flex-grow-1" style="max-height:540px;overflow-y:auto">
                            <?php foreach($members as $m): ?>
                                <div class="d-flex align-items-center mb-3 p-3 rounded member-item bg-light">
                                    <div class="me-3 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                         style="width:44px;height:44px;font-size:0.95rem">
                                        <?=strtoupper(substr($m['full_name'],0,2))?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <strong><?=htmlspecialchars($m['full_name'])?></strong><br>
                                        <small class="text-muted">@<?=htmlspecialchars($m['username'])?></small>
                                    </div>
                                    <span class="badge <?=$m['role']=='president'?'bg-danger':($m['role']=='vice_president'?'bg-warning text-dark':'bg-secondary')?>">
                                        <?=$m['role']=='president'?'Chủ nhiệm':($m['role']=='vice_president'?'Phó chủ nhiệm':'Thành viên')?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- PHÂN TRANG -->
                        <?php if($totalPages > 1): ?>
                        <div class="mt-4 pt-3 border-top text-center">
                            <nav>
                                <ul class="pagination pagination-sm justify-content-center mb-0">
                                    <li class="page-item <?=$page<=1?'disabled':''?>">
                                        <a class="page-link" href="?id=<?=$id?>&member_page=<?=max(1,$page-1)?>">Trước</a>
                                    </li>
                                    <?php for($i=1;$i<=$totalPages;$i++): ?>
                                        <li class="page-item <?=$i==$page?'active':''?>">
                                            <a class="page-link" href="?id=<?=$id?>&member_page=<?=$i?>"><?=$i?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?=$page>=$totalPages?'disabled':''?>">
                                        <a class="page-link" href="?id=<?=$id?>&member_page=<?=$page+1?>">Sau</a>
                                    </li>
                                </ul>
                            </nav>
                            <small class="text-muted">Trang <?=$page?> / <?=$totalPages?> (<?=count($members)?> người hiện tại)</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Modal Quản lý thành viên (giữ nguyên như cũ) -->
<?php if($isAdmin): ?>
<div class="modal fade" id="manageMembersModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Quản lý thành viên</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Form thêm -->
                <form action="<?= $base ?>/handles/handles_add_member.php" method="POST" class="mb-4">
                    <input type="hidden" name="club_id" value="<?=$id?>">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <select name="user_id" class="form-select" required>
                                <option value="">Chọn sinh viên...</option>
                                <?php
                                $avail = $conn->prepare("SELECT u.id,u.full_name,u.username FROM users u LEFT JOIN club_members cm ON u.id=cm.user_id AND cm.club_id=? WHERE cm.user_id IS NULL");
                                $avail->execute([$id]);
                                foreach($avail->fetchAll() as $u): ?>
                                    <option value="<?=$u['id']?>"><?=htmlspecialchars($u['full_name'])?> (@<?=$u['username']?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="role" class="form-select">
                                <option value="member">Thành viên</option>
                                <option value="vice_president">Phó chủ nhiệm</option>
                                <option value="president">Chủ nhiệm</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-success w-100">Thêm</button>
                        </div>
                    </div>
                </form>

                <!-- Danh sách hiện tại -->
                <div style="max-height:400px;overflow-y:auto">
                    <?php
                    $all = $conn->prepare("SELECT u.id,u.full_name,u.username,cm.role,cm.status FROM club_members cm JOIN users u ON cm.user_id=u.id WHERE cm.club_id=? ORDER BY CASE cm.role WHEN 'president' THEN 1 WHEN 'vice_president' THEN 2 ELSE 3 END");
                    $all->execute([$id]);
                    foreach($all->fetchAll() as $m): ?>
                        <div class="d-flex align-items-center mb-2 p-2 border rounded <?= $m['status']!='active'?'bg-warning-subtle':'' ?>">
                            <div class="flex-grow-1">
                                <strong><?=htmlspecialchars($m['full_name'])?></strong> 
                                <small class="text-muted">@<?=htmlspecialchars($m['username'])?></small>
                                <?= $m['status']!='active'?'<span class="badge bg-warning text-dark ms-2">Chờ duyệt</span>':'' ?>
                            </div>
                            <form action="<?= $base ?>/handles/handles_update_role.php" method="POST" class="d-inline mx-2">
                                <input type="hidden" name="club_id" value="<?=$id?>"><input type="hidden" name="user_id" value="<?=$m['id']?>">
                                <select name="role" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()">
                                    <option value="member" <?= $m['role']=='member'?'selected':'' ?>>Thành viên</option>
                                    <option value="vice_president" <?= $m['role']=='vice_president'?'selected':'' ?>>Phó chủ nhiệm</option>
                                    <option value="president" <?= $m['role']=='president'?'selected':'' ?>>Chủ nhiệm</option>
                                </select>
                            </form>
                            <form action="<?= $base ?>/handles/handles_remove_member.php" method="POST" class="d-inline" onsubmit="return confirm('Xóa thật không?')">
                                <input type="hidden" name="club_id" value="<?=$id?>"><input type="hidden" name="user_id" value="<?=$m['id']?>">
                                <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>