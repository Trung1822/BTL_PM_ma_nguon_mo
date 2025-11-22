<?php
require_once '../functions/functions_common.php';
session_destroy();
$_SESSION = [];
redirect('index.php');   // ← Về đúng trang chủ công khai
?>