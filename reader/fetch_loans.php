<?php
require_once '../config.php';
session_start();

header('Content-Type: application/json');

$maDG = $_SESSION['username'] ?? null;
if (!$maDG) {
    echo json_encode([]);
    exit;
}

/* Lấy số thẻ */
$stmt = $pdo->prepare("SELECT SoThe FROM THE_THU_VIEN WHERE MaDG = ?");
$stmt->execute([$maDG]);
$soThe = $stmt->fetchColumn();

if (!$soThe) {
    echo json_encode([]);
    exit;
}

/* Lấy phiếu mượn NHÁP */
$stmt = $pdo->prepare("
    SELECT MaPM
    FROM PHIEU_MUON
    WHERE SoThe = ? AND TrangThaiDuyet = 'NHAP'
");
$stmt->execute([$soThe]);
$maPM = $stmt->fetchColumn();

if (!$maPM) {
    echo json_encode([]);
    exit;
}

/* Lấy danh sách sách trong phiếu NHÁP */
$stmt = $pdo->prepare("
    SELECT 
        bs.MaBS,
        ds.TenSach,
        DATE_FORMAT(ct.NgayHenTra, '%d/%m/%Y') AS NgayHenTra
    FROM CHI_TIET_MUON_TRA ct
    JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    WHERE ct.MaPM = ?
");
$stmt->execute([$maPM]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
