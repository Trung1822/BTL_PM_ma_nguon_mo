<?php
require_once '../functions/functions_common.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_unset();
    session_destroy();
}
header("Location: /Project/index.php");
exit();
?>