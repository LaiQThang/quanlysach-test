<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$maDG = $_GET['maDG'] ?? '';
if (!$maDG) {
    die('Thiếu mã độc giả');
}

$stmt = $pdo->prepare("
    SELECT dg.*, tt.*
    FROM DOC_GIA dg
    LEFT JOIN THE_THU_VIEN tt ON dg.MaDG = tt.MaDG
    WHERE dg.MaDG = ?
");
$stmt->execute([$maDG]);
$reader = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reader) {
    die('Không tìm thấy độc giả');
}
?>

<div class="card-preview">
    <div class="card-header">
        <div class="card-title">Thẻ thư viện</div>
        <a href="print_card.php?maDG=<?= $maDG ?>" target="_blank" 
           class="btn btn-primary" style="padding: 6px 12px; font-size: 14px;">
            <i class="fas fa-print"></i> In thẻ
        </a>
    </div>
    <div class="card-body">
        <div>
            <div class="card-info">
                <div class="card-label">Họ và tên</div>
                <div class="card-value"><?= htmlspecialchars($reader['HoTen'] ?? 'N/A') ?></div>
            </div>
            <div class="card-info">
                <div class="card-label">Mã độc giả</div>
                <div class="card-value"><?= htmlspecialchars($reader['MaDG']) ?></div>
            </div>
            <div class="card-info">
                <div class="card-label">Số thẻ</div>
                <div class="card-value"><?= htmlspecialchars($reader['SoThe'] ?? 'Chưa có thẻ') ?></div>
            </div>
            <div class="card-info">
                <div class="card-label">Ngày cấp</div>
                <div class="card-value"><?= $reader['NgayCap'] ? date('d/m/Y', strtotime($reader['NgayCap'])) : '-' ?></div>
            </div>
            <div class="card-info">
                <div class="card-label">Hạn thẻ</div>
                <div class="card-value"><?= date('d/m/Y', strtotime($reader['NgayHetHan'] ?? '')) ?></div>
            </div>
            <div class="card-info">
                <div class="card-label">Tiền cọc</div>
                <div class="card-value"><?= number_format($reader['SoTienCoc'] ?? 0) ?> VNĐ</div>
            </div>
        </div>
        <div class="card-qr">
            <div class="qr-placeholder">
                <i class="fas fa-qrcode fa-3x"></i>
                <div style="margin-top: 10px; font-size: 12px;"><?= substr($reader['SoThe'] ?? '', 0, 8) ?></div>
            </div>
        </div>
    </div>
</div>
<div style="text-align: center; margin-top: 20px;">
    <button onclick="closeModal()" class="btn btn-outline">Đóng</button>
</div>