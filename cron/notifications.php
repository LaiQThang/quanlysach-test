<?php
// Chạy hàng ngày 8h sáng: 0 8 * * * php /path/to/thuvien/cron/notifications.php
require_once '../config.php';

// 1. Nhắc nhở sắp đến hạn trả (trước 7 ngày)
$reminderLoans = $pdo->query("
    SELECT dg.MaDG, dg.HoTen, ds.TenSach, ctm.NgayHenTra
    FROM CHI_TIET_MUON_TRA ctm 
    JOIN PHIEU_MUON pm ON ctm.MaPM = pm.MaPM
    JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
    JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
    JOIN BAN_SACH bs ON ctm.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    WHERE ctm.NgayTraThucTe IS NULL 
    AND ctm.NgayHenTra = DATE_ADD(CURDATE(), INTERVAL 7 DAY)
");

while ($loan = $reminderLoans->fetch()) {
    $maTK = $pdo->query("SELECT MaTK FROM TAI_KHOAN WHERE MaDangNhap = '{$loan['MaDG']}'")->fetchColumn();
    if ($maTK) {
        $maTB = 'TB' . str_pad(rand(1,999), 3, '0', STR_PAD_LEFT);
        $noiDung = "Nhắc nhở: Sách '{$loan['TenSach']}' cần trả trước " . date('d/m/Y', strtotime($loan['NgayHenTra']));
        $pdo->prepare("INSERT INTO THONG_BAO (MaTB, MaTK, TieuDe, NoiDung, TrangThai) VALUES (?, ?, '⏰ Nhắc trả sách', ?, 'ChuaXem')")
            ->execute([$maTB, $maTK, $noiDung]);
    }
}

// 2. Cập nhật phạt trễ hạn (hàng ngày)
$overdueLoans = $pdo->query("
    SELECT ctm.MaCTMT, ctm.MaBS, bs.MaDS, ds.GiaSach, DATEDIFF(CURDATE(), ctm.NgayHenTra) as SoNgayTre
    FROM CHI_TIET_MUON_TRA ctm 
    JOIN BAN_SACH bs ON ctm.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    WHERE ctm.NgayTraThucTe IS NULL AND ctm.NgayHenTra < CURDATE()
");

$tienPhatNgay = $pdo->query("SELECT GiaTri FROM QUY_DINH WHERE MaQD = 'QD05'")->fetchColumn();
while ($overdue = $overdueLoans->fetch()) {
    $tienPhat = $overdue['SoNgayTre'] * $tienPhatNgay;
    $pdo->prepare("UPDATE CHI_TIET_MUON_TRA SET TienPhatTreHan = ? WHERE MaCTMT = ?")
        ->execute([$tienPhat, $overdue['MaCTMT']]);
    
    // Cập nhật BAN_SACH quá hạn
    $pdo->prepare("UPDATE BAN_SACH SET TrangThai = 'DangMuon' WHERE MaBS = ?")->execute([$overdue['MaBS']]);
}

echo date('Y-m-d H:i:s') . " - Cron notifications & phạt hoàn tất\n";
?>
