<?php
$host = 'localhost:3306';
$user = 'root';
$pass = '';
$dbname = 'ql_thu_vien';

try {
    // Kết nối đến MySQL mà không chỉ định DB
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES 'utf8mb4'");

    // Tạo DB nếu chưa tồn tại
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    echo "Kết nối thành công và database '$dbname' đã được tạo nếu chưa tồn tại.";
} catch (PDOException $e) {
    die("Kết nối thất bại: " . $e->getMessage());
}

function logMsg($msg, $type = 'success') {
    $icon = $type === 'error' ? '❌' : '✅';
    echo "$icon $msg\n";
}
?>