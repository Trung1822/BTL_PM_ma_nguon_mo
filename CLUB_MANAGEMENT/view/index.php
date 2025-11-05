<?php
require_once "../config.php";
$auth = new Auth();
if ($auth->isLoggedIn()) {
    Helper::redirect("dashboard.php");
} else {
    Helper::redirect("login.php");
}
?>