<?php 
require_once '../config.php'; 
requireRole(['NhanVienSach', 'Admin']);

$totalBooks = $pdo->query("SELECT COUNT(*) FROM DAU_SACH WHERE TrangThai = 'HoatDong'")->fetchColumn();
$availableCopies = $pdo->query("SELECT COUNT(*) FROM BAN_SACH WHERE TrangThai = 'CoSan'")->fetchColumn();
$newBooks = $pdo->query("SELECT COUNT(*) FROM DAU_SACH WHERE NgayNhap >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Quản lý sách - Dashboard</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <!-- <link rel="stylesheet" href="../assets/css/style.css"> -->
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <h1>Thống kê sách</h1>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($totalBooks) ?></div>
                    <div>Đầu sách</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($availableCopies) ?></div>
                    <div>Bản sách sẵn sàng</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($newBooks) ?></div>
                    <div>Sách mới (30 ngày)</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <div>
                    <h2>Sách sắp hết</h2>
                    <table class="table">
                        <thead>
                            <tr><th>Tên sách</th><th>Còn lại</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            $lowStock = $pdo->query("SELECT ds.TenSach, COUNT(bs.MaBS) as SoLuong 
                                                   FROM DAU_SACH ds 
                                                   LEFT JOIN BAN_SACH bs ON ds.MaDS = bs.MaDS AND bs.TrangThai = 'CoSan'
                                                   GROUP BY ds.MaDS HAVING SoLuong < 3 ORDER BY SoLuong LIMIT 5");
                            foreach ($lowStock as $book): ?>
                            <tr>
                                <td><?= htmlspecialchars($book['TenSach']) ?></td>
                                <td style="color: #ef4444; font-weight: 600;"><?= $book['SoLuong'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div>
                    <h2>Sách phổ biến</h2>
                    <table class="table">
                        <thead>
                            <tr><th>Tên sách</th><th>Lượt mượn</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            $popular = $pdo->query("SELECT ds.TenSach, COUNT(ctm.MaCTMT) as LuotMuon 
                                                  FROM DAU_SACH ds 
                                                  LEFT JOIN BAN_SACH bs ON ds.MaDS = bs.MaDS
                                                  LEFT JOIN CHI_TIET_MUON_TRA ctm ON bs.MaBS = ctm.MaBS 
                                                  WHERE ctm.TrangThaiDuyet = 'DA_DUYET'
                                                  GROUP BY ds.MaDS ORDER BY LuotMuon DESC LIMIT 5");
                            foreach ($popular as $book): ?>
                            <tr>
                                <td><?= htmlspecialchars($book['TenSach']) ?></td>
                                <td><?= $book['LuotMuon'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="margin-top: 3rem;">
                <a href="books.php" class="btn btn-primary">Quản lý đầu sách</a>
                <a href="copies.php" class="btn btn-outline" style="margin-left: 1rem;">Quản lý bản sách</a>
            </div>
        </div>
    </div>
</body>
</html>
