<?php
require_once '../config.php';
requireRole('DOCGIA');

if (!isset($_GET['MaCTMT'])) {
    die('❌ Thiếu mã chi tiết mượn');
}

$maCTMT = $_GET['MaCTMT'];
$maDG = $_SESSION['MaDG'];

$stmt = $pdo->prepare("
    SELECT 
        ct.MaCTMT,
        ct.NgayHenTra,
        ds.TenSach,
        bs.MaBS
    FROM CHI_TIET_MUON_TRA ct
    JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
    JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
    JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    WHERE ct.MaCTMT = ?
      AND tv.MaDG = ?
      AND ct.NgayTraThucTe IS NULL
");

$stmt->execute([$maCTMT, $maDG]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$book) {
    die('❌ Không tìm thấy sách để gia hạn');
}
?>

<div>
    <p><strong>Tên sách:</strong> <?= htmlspecialchars($book['TenSach']) ?></p>
    <p><strong>Mã sách:</strong> <?= htmlspecialchars($book['MaBS']) ?></p>
    <p><strong>Hạn hiện tại:</strong> <?= date('d/m/Y', strtotime($book['NgayHenTra'])) ?></p>
    <p><strong>Hạn mới:</strong> <?= date('d/m/Y', strtotime($book['NgayHenTra'].' +7 days')) ?></p>
