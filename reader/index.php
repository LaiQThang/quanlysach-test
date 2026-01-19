<?php 
require_once '../config.php'; 
requireRole('DOCGIA');

$maDG = $_SESSION['MaDG'];

/* ===== LẤY SỐ THẺ ĐỘC GIẢ ===== */
$stmtSoThe = $pdo->prepare("
    SELECT SoThe 
    FROM THE_THU_VIEN 
    WHERE MaDG = ? AND TrangThai = 'HoatDong'
");
$stmtSoThe->execute([$maDG]);
$soThe = $stmtSoThe->fetchColumn();

/* ===== PHIẾU CHỜ DUYỆT ===== */
$pending = 0;
if ($soThe) {
    $pendingLoans = $pdo->prepare("
        SELECT COUNT(*) 
        FROM PHIEU_MUON 
        WHERE SoThe = ? AND TrangThaiDuyet = 'CHO_DUYET'
    ");
    $pendingLoans->execute([$soThe]);
    $pending = $pendingLoans->fetchColumn();
}

/* ===== THÔNG BÁO CHƯA XEM ===== */
$notifications = $pdo->prepare("
    SELECT tb.*
    FROM THONG_BAO tb
    JOIN TAI_KHOAN tk ON tb.MaTK = tk.MaTK
    WHERE tk.MaDG = ? AND tb.TrangThai = 'ChuaXem'
    ORDER BY tb.NgayTao DESC
    LIMIT 5
");
$notifications->execute([$maDG]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Trang độc giả - <?= htmlspecialchars($_SESSION['name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-container">
    <?php include '../includes/sidebar-reader.php'; ?>
    
    <div class="main-content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
            <h1>Chào <?= htmlspecialchars($_SESSION['name']) ?>!</h1>
            <div style="display:flex;gap:1rem;">
                <span class="btn btn-outline">Phiếu chờ: <?= (int)$pending ?></span>
                <a href="profile.php" class="btn btn-primary">Hồ sơ</a>
            </div>
        </div>

        <?php if ($notifications->rowCount() > 0): ?>
        <div class="stats-grid">
            <?php foreach ($notifications as $notif): ?>
            <div class="stat-card">
                <h3 style="color:#f59e0b;"><?= htmlspecialchars($notif['TieuDe']) ?></h3>
                <p style="color:#64748b;">
                    <?= htmlspecialchars(mb_substr($notif['NoiDung'], 0, 100)) ?>...
                </p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;">
            <div>
                <h2>Phiếu mượn nhanh</h2>
                <form action="borrow.php" method="GET">
                    <input type="text" name="search" placeholder="Tìm sách để mượn..." style="width:100%;">
                    <button type="submit" class="btn btn-primary">Tìm sách</button>
                </form>
            </div>

            <div>
                <h2>Sách đang mượn</h2>
                <?php
                if ($soThe) {
                    $currentLoans = $pdo->prepare("
                        SELECT ds.TenSach, ctm.NgayHenTra
                        FROM CHI_TIET_MUON_TRA ctm
                        JOIN PHIEU_MUON pm ON ctm.MaPM = pm.MaPM
                        JOIN BAN_SACH bs ON ctm.MaBS = bs.MaBS
                        JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
                        WHERE pm.SoThe = ? AND ctm.NgayTraThucTe IS NULL
                    ");
                    $currentLoans->execute([$soThe]);

                    foreach ($currentLoans as $loan):
                ?>
                <div style="background:#fff;padding:1rem;border-radius:8px;margin-bottom:.5rem;">
                    <strong><?= htmlspecialchars($loan['TenSach']) ?></strong>
                    <span style="float:right;color:#92400e;">
                        Hẹn trả: <?= date('d/m', strtotime($loan['NgayHenTra'])) ?>
                    </span>
                </div>
                <?php endforeach; } ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
