<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$maDG = $_GET['maDG'] ?? '';
if (!$maDG) {
    die('Thiếu mã độc giả');
}

/* ===== Độc giả ===== */
$stmt = $pdo->prepare("
    SELECT dg.*, nv.HoTen AS TenNVDuyet
    FROM DOC_GIA dg
    LEFT JOIN NHAN_VIEN nv ON dg.MaNV_Duyet = nv.MaNV
    WHERE dg.MaDG = ?
");
$stmt->execute([$maDG]);
$reader = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reader) {
    die('Không tìm thấy độc giả');
}

/* ===== Thẻ thư viện ===== */
$stmt = $pdo->prepare("SELECT * FROM THE_THU_VIEN WHERE MaDG = ?");
$stmt->execute([$maDG]);
$card = $stmt->fetch(PDO::FETCH_ASSOC);

/* ===== Tài khoản ===== */
$stmt = $pdo->prepare("SELECT * FROM TAI_KHOAN WHERE MaDG = ?");
$stmt->execute([$maDG]);
$account = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<h3>Thông tin cá nhân</h3>
<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Họ tên:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= htmlspecialchars($reader['HoTen']) ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Mã DG:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= htmlspecialchars($reader['MaDG']) ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>CCCD:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= htmlspecialchars($reader['CCCD']) ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Ngày sinh:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= $reader['NgaySinh'] ? date('d/m/Y', strtotime($reader['NgaySinh'])) : '-' ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Giới tính:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= $reader['GioiTinh'] ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Địa chỉ:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= htmlspecialchars($reader['DiaChi']) ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>SĐT:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= htmlspecialchars($reader['SoDienThoai']) ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Email:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= htmlspecialchars($reader['Email']) ?></td></tr>
</table>

<?php if ($card): ?>
<h3>Thông tin thẻ</h3>
<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Số thẻ:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= $card['SoThe'] ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Ngày cấp:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= date('d/m/Y', strtotime($card['NgayCap'])) ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Hạn thẻ:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= date('d/m/Y', strtotime($card['NgayHetHan'])) ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Tiền cọc:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= number_format($card['SoTienCoc']) ?> VNĐ</td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Trạng thái:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= $card['TrangThai'] ?></td></tr>
</table>
<?php endif; ?>

<?php if ($account): ?>
<h3>Thông tin tài khoản</h3>
<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Tên đăng nhập:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= $account['MaDangNhap'] ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Vai trò:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= $account['VaiTro'] ?></td></tr>
    <tr><td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Trạng thái:</strong></td><td style="padding: 8px; border-bottom: 1px solid #eee;"><?= $account['TrangThai'] ?></td></tr>
</table>
<?php endif; ?>

<div style="text-align: center; margin-top: 20px;">
    <button onclick="closeModal()" class="btn btn-outline">Đóng</button>
</div>