<?php
require_once '../functions/functions_common.php';
require_once '../functions/functions_auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Auth();
    $result = $auth->login($_POST['username'] ?? '', $_POST['password'] ?? '');

    if ($result['success']) {
        redirect('/Project/views/dashboard/views_dashboard_index.php');
    } else {
        $_SESSION['error'] = $result['message'];
        redirect('/Project/views/auth/views_auth_login.php');
    }
}
?>