<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../Css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <div class="logo">
                <h1>🏫 <?php echo SITE_NAME; ?></h1>
            </div>
            <nav class="main-nav">
                <?php 
                // Kiểm tra session hợp lệ
                $auth = new Auth();
                $currentUser = $auth->getCurrentUser();
                
                if ($currentUser): ?>
                    <div class="user-info">
                        <span class="welcome">👋 Xin chào, <?php echo htmlspecialchars($currentUser["full_name"]); ?></span>
                        <span class="role">(<?php echo $currentUser["role"]; ?>)</span>
                        <a href="../handle/handle_logout.php" class="logout-btn">🚪 Đăng xuất</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="login-btn">🔐 Đăng nhập</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main>