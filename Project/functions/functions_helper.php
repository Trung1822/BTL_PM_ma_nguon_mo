<?php
// functions/functions_helper.php
require_once __DIR__ . '/functions_common.php';

// Hàm rút gọn hiển thị thông báo
function alert($message, $type = 'success') {
    echo "<div class='alert alert-$type alert-dismissible fade show'>
            $message
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}

// Hàm format ngày tiếng Việt
function formatDateVN($date) {
    return date('d/m/Y H:i', strtotime($date));
}

// Hàm kiểm tra quyền (admin only)
function requireAdmin() {
    if ($_SESSION['role'] !== 'admin') {
        redirect('../../views/dashboard/views_dashboard_index.php');
    }
}
?>