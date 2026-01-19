<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$maGD = $_GET['magd'] ?? '';
if (!$maGD) {
    header('Location: transactions.php');
    exit;
}

// ✅ SỬA LỖI: Query chuẩn + Kiểm tra dữ liệu
$stmt = $pdo->prepare("
    SELECT gd.*, dg.HoTen, dg.MaDG, COALESCE(nv.HoTen, 'Hệ thống') as NVLap 
    FROM GIAO_DICH gd 
    JOIN THE_THU_VIEN tv ON gd.SoThe = tv.SoThe
    JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
    LEFT JOIN NHAN_VIEN nv ON gd.MaNV = nv.MaNV
    WHERE gd.MaGD = ?
");
$stmt->execute([$maGD]);
$giaoDich = $stmt->fetch(PDO::FETCH_ASSOC);

$chiTiet = getChiTietGiaoDich($pdo, $maGD);
?>
<!DOCTYPE html>
<html>
<head>
    <title>📋 Chi tiết GD #<?= htmlspecialchars($maGD) ?></title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem; }
        .badge { padding: 8px 16px; border-radius: 25px; font-weight: 600; font-size: 0.9em; }
        .badge-nopcoc { background: #d1fae5; color: #047857; }
        .badge-dongphat { background: #fee2e2; color: #dc2626; }
        .badge-hoancoc { background: #dbeafe; color: #1d4ed8; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1>📋 Chi tiết giao dịch #<?= htmlspecialchars($maGD) ?></h1>
            <div>
                <a href="hoa-don.php?magd=<?= urlencode($maGD) ?>" target="_blank" 
                   class="btn-primary" style="margin-right: 1rem; padding: 12px 24px;">🖨️ In hóa đơn</a>
                <a href="transactions.php" class="btn" style="padding: 12px 24px;">← Danh sách</a>
            </div>
        </div>

        <?php if ($giaoDich && !empty($chiTiet)): ?>
        <!-- INFO GIAO DỊCH -->
        <div style="background: white; padding: 30px; border-radius: 16px; margin-bottom: 2rem; box-shadow: 0 10px 40px rgba(0,0,0,0.08);">
            <div class="info-grid">
                <div>
                    <h3 style="color: #1e293b; margin-bottom: 1.5rem;">💰 Thông tin giao dịch</h3>
                    <div style="display: flex; flex-wrap: wrap; gap: 20px; font-size: 1.1em;">
                        <div><strong>Mã GD:</strong> <code style="color: #b00020; font-size: 1.2em;"><?= htmlspecialchars($giaoDich['MaGD']) ?></code></div>
                        <div><strong>Loại:</strong> 
                            <span class="badge badge-<?= strtolower($giaoDich['LoaiGiaoDich']) ?>">
                                <?= $giaoDich['LoaiGiaoDich'] ?>
                            </span>
                        </div>
                        <div><strong>Số tiền:</strong> 
                            <span style="font-size: 2em; font-weight: 800; color: #10b981;"><?= number_format($giaoDich['SoTien']) ?>đ</span>
                        </div>
                        <div><strong>Thời gian:</strong> <?= date('d/m/Y H:i:s', strtotime($giaoDich['NgayGiaoDich'])) ?></div>
                    </div>
                </div>
                <div>
                    <h3 style="color: #1e293b; margin-bottom: 1.5rem;">👤 Độc giả</h3>
                    <div style="font-size: 1.2em;">
                        <div style="font-weight: 700; font-size: 1.4em; color: #1e293b; margin-bottom: 8px;">
                            <?= htmlspecialchars($giaoDich['HoTen']) ?>
                        </div>
                        <div><strong>Mã DG:</strong> <code><?= $giaoDich['MaDG'] ?></code></div>
                    </div>
                </div>
                <div>
                    <h3 style="color: #1e293b; margin-bottom: 1.5rem;">👨‍💼 Nhân viên</h3>
                    <div style="font-size: 1.1em;">
                        <div><strong>NV lập:</strong> <?= htmlspecialchars($giaoDich['NVLap']) ?></div>
                        <div><strong>Mã NV:</strong> <?= htmlspecialchars($giaoDich['MaNV'] ?? '-') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CHI TIẾT THANH TOÁN -->
        <div style="background: white; padding: 30px; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.08);">
            <h3 style="margin-bottom: 2rem; color: #1e293b; display: flex; align-items: center; gap: 12px;">
                📋 Chi tiết thanh toán <span style="background: #e2e8f0; padding: 6px 12px; border-radius: 20px; font-size: 0.95em; font-weight: 600;"><?= count($chiTiet) ?> khoản</span>
            </h3>
            
            <div style="overflow-x: auto;">
                <table class="table" style="min-width: 900px; border-collapse: collapse;">
                    <thead style="background: linear-gradient(135deg, #f8fafc, #f1f5f9);">
                        <tr>
                            <th style="padding: 18px 12px; border: 1px solid #e2e8f0;">Mã CTTT</th>
                            <th style="padding: 18px 12px; border: 1px solid #e2e8f0;">Mã CTMT</th>
                            <th style="padding: 18px 12px; border: 1px solid #e2e8f0;">Tên sách</th>
                            <th style="padding: 18px 12px; border: 1px solid #e2e8f0;">Mã BS</th>
                            <th style="padding: 18px 12px; border: 1px solid #e2e8f0; width: 140px;">Phải nộp</th>
                            <th style="padding: 18px 12px; border: 1px solid #e2e8f0; width: 140px;">Đã trả</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($chiTiet as $item): ?>
                        <tr style="border: 1px solid #f1f5f9;">
                            <td style="padding: 16px 12px; font-family: monospace; font-size: 0.9em; background: #f8fafc;">
                                <?= htmlspecialchars($item['MaCTTT']) ?>
                            </td>
                            <td style="padding: 16px 12px; font-family: monospace;">
                                <code><?= htmlspecialchars($item['MaCTMT']) ?></code>
                            </td>
                            <td style="padding: 16px 12px;"><?= htmlspecialchars($item['TenSach']) ?></td>
                            <td style="padding: 16px 12px; font-family: monospace;">
                                <code><?= htmlspecialchars($item['MaBS']) ?></code>
                            </td>
                            <td style="padding: 16px 12px; color: #ef4444; font-weight: 700; text-align: right;">
                                <?= number_format($item['TienPhatTreHan']) ?>đ
                            </td>
                            <td style="padding: 16px 12px; color: #10b981; font-weight: 800; font-size: 1.1em; text-align: right;">
                                <?= number_format($item['SoTienTra']) ?>đ
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 6rem; background: white; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); color: #ef4444;">
            <div style="font-size: 5em; margin-bottom: 2rem;">❌</div>
            <h2>Không tìm thấy giao dịch</h2>
            <p>Mã giao dịch <code><?= htmlspecialchars($maGD) ?></code> không tồn tại hoặc không có chi tiết thanh toán.</p>
            <a href="transactions.php" class="btn-primary" style="display: inline-block; padding: 16px 40px; margin-top: 2rem;">← Quay lại danh sách</a>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
