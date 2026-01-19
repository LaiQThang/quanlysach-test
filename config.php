<?php
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');
ob_start();

define('DB_HOST', 'localhost:3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ql_thu_vien');

require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

function isLoggedIn() {
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function requireRole($roles) {
    if (!isLoggedIn() || !in_array(getUserRole(), (array)$roles)) {
        header('Location: /public/login.php');
        exit;
    }
}
function getNextCode($table, $column, $prefix, $length = 3) {
    global $pdo;
    // Lấy giá trị lớn nhất hiện tại
    $stmt = $pdo->prepare("SELECT $column FROM $table WHERE $column LIKE ? ORDER BY $column DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();

    if ($last) {
        $num = (int)substr($last, strlen($prefix)) + 1;
    } else {
        $num = 1;
    }

    return $prefix . str_pad($num, $length, '0', STR_PAD_LEFT);
}

function getRules() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM QUY_DINH");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function redirectByRole() {
    if (!isLoggedIn()) return '/public/login.php';

    return match ($_SESSION['role']) {
        'DOCGIA'        => '/public/index.php',
        'Admin'         => '/admin/index.php',
        'ThuThu'        => '/librarian/index.php',
        'NhanVienSach'  => '/staff/index.php',
        default         => '/public/index.php'
    };
}

// Hàm tạo mã thông báo TB tự động
function generateMaTB() {
    return 'TB' . date('YmdHis') . rand(100, 999);
}

function createNotification($maTK, $tieuDe, $noiDung)
{
    global $pdo; // ← BẮT BUỘC
    if (!($pdo instanceof PDO)) {
        throw new Exception('$pdo không phải PDO object');
    }
    $maTB = generateMaTB();
    $stmt = $pdo->prepare("
        INSERT INTO THONG_BAO (MaTB, MaTK, TieuDe, NoiDung, TrangThai, NgayTao)
        VALUES (?, ?, ?, ?, 'ChuaXem', NOW())
    ");
    $stmt->execute([
        $maTB,
        $maTK,
        $tieuDe,
        $noiDung,
    ]);
}

function getMaTKByMaDG(PDO $pdo, string $maDG)
{
    $stmt = $pdo->prepare("
        SELECT MaTK
        FROM TAI_KHOAN
        WHERE MaDG = ?
        LIMIT 1
    ");
    $stmt->execute([$maDG]);
    return $stmt->fetchColumn();
}

?>
