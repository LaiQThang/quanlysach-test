<?php
require_once '../config.php';

header('Content-Type: text/plain');

$maDG = $_SESSION['username'];

// Lấy số thẻ từ mã độc giả
$stmt = $pdo->prepare("SELECT SoThe FROM THE_THU_VIEN WHERE MaDG = ?");
$stmt->execute([$maDG]);
$soThe = $stmt->fetchColumn();

if (!$soThe) {
    echo 'Không tìm thấy thẻ thư viện!';
    exit;
}

// Cập nhật trạng thái phiếu mượn
$stmt = $pdo->prepare("UPDATE PHIEU_MUON SET TrangThaiDuyet = 'DA_MUON' WHERE SoThe = ? AND TrangThaiDuyet = 'CHO_DUYET'");
$stmt->execute([$soThe]);

echo 'Phiếu mượn đã được xác nhận thành công!';