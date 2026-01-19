<?php
require_once '../config.php';
requireRole('DOCGIA');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$maCTMT = $_POST['MaCTMT'] ?? null;
if (!$maCTMT) exit('Thiếu mã CTMT');

$maPGH = 'PGH' . time();

$stmt = $pdo->prepare("
    INSERT INTO PHIEU_GIA_HAN (MaPGH, MaCTMT, NgayYeuCau)
    VALUES (?, ?, CURDATE())
");
$stmt->execute([$maPGH, $maCTMT]);

$_SESSION['success'] = '📨 Yêu cầu gia hạn đã được gửi, chờ thủ thư duyệt';
echo 'OK';
