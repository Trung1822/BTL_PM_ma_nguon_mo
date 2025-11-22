<?php
require_once '../../functions/functions_common.php';
if (!isLoggedIn()) redirect('../../views/auth/views_auth_login.php');

$db = new Database();
$conn = $db->getConnection();

// === PHÂN TRANG + TÌM KIẾM + LỌC ===
$search   = trim($_GET['search'] ?? '');
$faculty  = trim($_GET['faculty'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 9;
$offset   = ($page - 1) * $perPage;

// Query lấy danh sách CLB + đếm thành viên từ club_members
$sql = "SELECT c.*, 
               COALESCE(cm.member_count, 0) AS member_count
        FROM clubs c
        LEFT JOIN (
            SELECT club_id, COUNT(*) AS member_count 
            FROM club_members 
            WHERE status = 'active' 
            GROUP BY club_id
        ) cm ON c.id = cm.club_id
        WHERE c.status = 'active'";

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(c.name LIKE ? OR c.short_name LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($faculty !== '') {
    $where[] = "c.faculty = ?";
    $params[] = $faculty;
}

if (!empty($where)) {
    $sql .= " AND " . implode(" AND ", $where);
}

$sql .= " ORDER BY member_count DESC, c.name ASC LIMIT $perPage OFFSET $offset";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$clubs = $stmt->fetchAll();

// Đếm tổng số CLB
$countSql = "SELECT COUNT(*) FROM clubs c WHERE c.status = 'active'";
if (!empty($where)) {
    $countSql .= " AND " . implode(" AND ", $where);
}
$countStmt = $conn->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$pages = ceil($total / $perPage);

// Lấy danh sách khoa
$faculties = $conn->query("SELECT DISTINCT faculty FROM clubs WHERE faculty IS NOT NULL AND faculty != '' ORDER BY faculty")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách Câu lạc bộ - CLB Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .club-card{border-radius:18px;overflow:hidden;box-shadow:0 8px 30px rgba(0,0,0,.12);transition:.3s}
        .club-card:hover{transform:translateY(-10px);box-shadow:0 25px 50px rgba(0,0,0,.25)}
        .club-logo{height:200px;object-fit:cover;background:#f0f0f0}
    </style>
</head>
<body class="bg-light">
    <div class="d-flex">
        <?php require_once '../dashboard/layout/views_dashboard_sidebar.php'; ?>

        <main style="margin-left:280px;padding:40px;min-height:100vh">
            <div class="container-fluid">
                <h1 class="fw-bold text-primary mb-4"><i class="bi bi-building"></i> Danh sách Câu lạc bộ</h1>

                <!-- Form tìm kiếm + lọc -->
                <form class="row g-3 mb-5">
                    <div class="col-md-5">
                        <input type="text" name="search" class="form-control form-control-lg" placeholder="Tìm tên CLB..." value="<?=htmlspecialchars($search)?>">
                    </div>
                    <div class="col-md-4">
                        <select name="faculty" class="form-select form-select-lg">
                            <option value="">Tất cả khoa</option>
                            <?php foreach($faculties as $f): ?>
                                <option value="<?=htmlspecialchars($f)?>" <?=($faculty==$f?'selected':'')?>><?=htmlspecialchars($f)?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-search"></i> Tìm kiếm</button>
                    </div>
                </form>

                <!-- Danh sách CLB -->
                <?php if(empty($clubs)): ?>
                    <div class="text-center py-5">
                        <h4 class="text-muted">Không tìm thấy câu lạc bộ nào</h4>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach($clubs as $c): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card club-card h-100 border-0">
                                <img src="../../images/logos/<?=htmlspecialchars($c['logo']??'default-club.png')?>" class="card-img-top club-logo" alt="<?=htmlspecialchars($c['name'])?>">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title fw-bold mb-2"><?=htmlspecialchars($c['name'])?></h5>
                                    <p class="text-muted small"><i class="bi bi-mortarboard-fill"></i> <?=htmlspecialchars($c['faculty']??'Chưa xác định')?></p>
                                    <p class="text-muted small flex-grow-1"><?=mb_substr(htmlspecialchars($c['description']??'Chưa có mô tả'),0,110,'UTF-8')?>...</p>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <span class="badge bg-primary fs-6"><i class="bi bi-people"></i> <?= (int)$c['member_count'] ?> thành viên</span>
                                        <a href="views_club_detail.php?id=<?=$c['id']?>" class="btn btn-outline-primary btn-sm">Xem chi tiết →</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Phân trang -->
                    <?php if($pages > 1): ?>
                    <nav class="mt-5 d-flex justify-content-center">
                        <ul class="pagination pagination-lg">
                            <?php for($i=1; $i<=$pages; $i++): ?>
                            <li class="page-item <?=($i==$page?'active':'')?>">
                                <a class="page-link" href="?page=<?=$i?>&search=<?=urlencode($search)?>&faculty=<?=urlencode($faculty)?>"><?=$i?></a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>