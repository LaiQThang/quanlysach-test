<?php
require_once '../config.php';
requireRole(['ThuThu','Admin']);

$stats = [
    // Độc giả chờ duyệt
    'pendingReaders' => $pdo->query("
        SELECT COUNT(*)
        FROM TAI_KHOAN
        WHERE MaDG IS NOT NULL
          AND TrangThai = 'ChoDuyet'
    ")->fetchColumn(),

    // Phiếu mượn chờ duyệt
    'pendingLoans' => $pdo->query("
        SELECT COUNT(*)
        FROM PHIEU_MUON
        WHERE TrangThaiDuyet = 'ChoDuyet'
    ")->fetchColumn(),

    // Sách đến hạn hôm nay
    'todayLoans' => $pdo->query("
        SELECT COUNT(*)
        FROM CHI_TIET_MUON_TRA
        WHERE NgayHenTra = CURDATE()
    ")->fetchColumn(),

    // Tổng doanh thu
    'totalRevenue' => $pdo->query("
        SELECT COALESCE(SUM(SoTien), 0)
        FROM GIAO_DICH
        WHERE LoaiGiaoDich IN ('NopCoc', 'DongPhat')
    ")->fetchColumn()
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>📋 Dashboard Thủ thư</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<div class="dashboard-container">

    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">

        <!-- HEADER -->
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">
                    Chào Thủ thư <?= htmlspecialchars($_SESSION['name']) ?> 👋
                </h1>
                <p class="dashboard-subtitle">Quản lý thư viện hiệu quả</p>
            </div>
            <div class="dashboard-time">
                ⏰ <?= date('d/m/Y H:i') ?>
            </div>
        </div>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['pendingReaders'] ?></div>
                <h3>Độc giả chờ duyệt</h3>
                <p>Mới đăng ký</p>
            </div>

            <div class="stat-card">
                <div class="stat-number"><?= $stats['pendingLoans'] ?></div>
                <h3>Phiếu mượn chờ duyệt</h3>
                <p>Cần xử lý ngay</p>
            </div>

            <div class="stat-card">
                <div class="stat-number"><?= $stats['todayLoans'] ?></div>
                <h3>Sách đến hạn hôm nay</h3>
                <p>Nhắc nhở độc giả</p>
            </div>

            <div class="stat-card">
                <div class="stat-number">
                    <?= number_format($stats['totalRevenue']) ?>₫
                </div>
                <h3>Tổng doanh thu</h3>
                <p>Cọc + Phạt</p>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="stats-grid">

            <a href="readers.php" class="stat-card stat-link">
                <div class="stat-icon">👤</div>
                <h3>Duyệt độc giả</h3>
                <p>(<?= $stats['pendingReaders'] ?> chờ)</p>
            </a>

            <a href="loans.php" class="stat-card stat-link">
                <div class="stat-icon">📋</div>
                <h3>Duyệt phiếu mượn</h3>
                <p>(<?= $stats['pendingLoans'] ?> chờ)</p>
            </a>

        </div>

    </div>
</div>

</body>
</html>
