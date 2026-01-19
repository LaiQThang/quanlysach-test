<?php 
require_once '../config.php'; 
requireRole('Admin');

$totalReaders = $pdo->query("SELECT COUNT(*) FROM DOC_GIA WHERE TrangThaiDangKy = 'DaDuyet'")->fetchColumn();
$activeCards = $pdo->query("SELECT COUNT(*) FROM THE_THU_VIEN WHERE TrangThai = 'HoatDong'")->fetchColumn();
$totalLoans = $pdo->query("SELECT COUNT(*) FROM PHIEU_MUON WHERE TrangThaiDuyet = 'DA_DUYET'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT SUM(SoTien) FROM GIAO_DICH WHERE LoaiGiaoDich IN ('NopCoc', 'DongPhat')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <h1>Tổng quan hệ thống</h1>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($totalReaders) ?></div>
                    <div>Độc giả hoạt động</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($activeCards) ?></div>
                    <div>Thẻ thư viện</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($totalLoans) ?></div>
                    <div>Phiếu mượn</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($totalRevenue ?: 0) ?>đ</div>
                    <div>Doanh thu</div>
                </div>
            </div>

            <!-- Biểu đồ (có thể dùng Chart.js sau) -->
            <div style="background: white; padding: 2rem; border-radius: 12px; margin-top: 2rem;">
                <h2>Phiếu mượn theo trạng thái</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; margin-top: 1.5rem;">
                    <?php 
                    $stats = $pdo->query("SELECT TrangThaiDuyet, COUNT(*) as SoLuong FROM PHIEU_MUON GROUP BY TrangThaiDuyet")->fetchAll();
                    foreach ($stats as $stat): ?>
                    <div style="text-align: center; padding: 1.5rem; background: #f8fafc; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: <?= $stat['TrangThaiDuyet'] == 'DA_DUYET' ? '#10b981' : '#f59e0b' ?>">
                            <?= $stat['SoLuong'] ?>
                        </div>
                        <div style="color: #64748b;"><?= $stat['TrangThaiDuyet'] ?></div>
                    </div>
                    <?php endforeach; ?>
                
                </div>
            </div>

            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <a href="stats.php" class="btn btn-primary">Thống kê chi tiết</a>
                <a href="settings.php" class="btn btn-outline">Cài đặt hệ thống</a>
                <a href="users.php" class="btn btn-outline">Quản lý nhân viên</a>
            </div>
        </div>
    </div>

    <script>
    // Auto refresh stats mỗi 30s
    setTimeout(() => location.reload(), 30000);
    </script>

</body>
</html>
