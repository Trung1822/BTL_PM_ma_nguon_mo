<?php
class Helper {
    public static function redirect($url) {
        header("Location: " . $url);
        exit();
    }
    
    public static function showMessage($type, $message) {
        return "<div class=\"alert alert-{$type}\">{$message}</div>";
    }
    
    public static function formatDate($date, $format = "d/m/Y H:i") {
        return date($format, strtotime($date));
    }
    
    public static function sanitize($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }
    
    public static function isPost() {
        return $_SERVER["REQUEST_METHOD"] === "POST";
    }
    
    public static function getPost($key, $default = "") {
        return isset($_POST[$key]) ? self::sanitize($_POST[$key]) : $default;
    }
}
?>