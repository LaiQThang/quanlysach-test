<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$maDG = $_GET['dg'] ?? '';
$congNo = [];
$tongNo = 0;
$infoDG = null;

if ($maDG) {
    $congNo = getCongNoDocGia($pdo, $maDG);
    $tongNo = getTongCongNo($pdo, $maDG);
    
    $stmt = $pdo->prepare("SELECT dg.*, tv.SoThe, tv.TrangThai as TrangThaiThe, tv.SoTienCoc 
                          FROM DOC_GIA dg JOIN THE_THU_VIEN tv ON dg.MaDG = tv.MaDG 
                          WHERE dg.MaDG = ?");
    $stmt->execute([$maDG]);
    $infoDG = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>📊 Công nợ độc giả</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <h1>📊 Công nợ độc giả</h1>
        
        <!-- SEARCH DG -->
        <div style="background: white; padding: 24px; border-radius: 12px; margin-bottom: 2rem;">
            <form method="GET" style="display: flex; gap: 1rem; max-width: 500px;">
                <input type="text" name="dg" placeholder="Nhập mã DG (VD: DG001)" 
                       value="<?= htmlspecialchars($maDG) ?>" style="flex: 1; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 8px;">
                <button type="submit" class="btn-primary" style="padding: 12px 24px;">🔍 Tìm</button>
            </form>
        </div>

        <?php if ($maDG && $infoDG): ?>
        <!-- INFO DG -->
        <div style="background: white; padding: 24px; border-radius: 12px; margin-bottom: 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <h2>👤 <?= htmlspecialchars($infoDG['HoTen']) ?> (<?= $maDG ?>)</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1rem;">
                <div><strong>Số thẻ:</strong> <?= $infoDG['SoThe'] ?></div>
                <div><strong>Trạng thái thẻ:</strong> <span style="color: <?= $infoDG['TrangThaiThe']=='HoatDong' ? '#10b981' : '#ef4444' ?>"><?= $infoDG['TrangThaiThe'] ?></span></div>
                <div><strong>Cọc hiện tại:</strong> <?= number_format($infoDG['SoTienCoc']) ?>đ</div>
            </div>
        </div>

        <?php if ($congNo): ?>
        <!-- TỔNG NỢ -->
        <div style="background: linear-gradient(135deg, #ef4444, #dc2626); color: white; padding: 24px; border-radius: 12px; text-align: center; margin-bottom: 2rem; font-size: 1.5em; font-weight: 700;">
            💰 Tổng công nợ: <?= number_format($tongNo) ?> VNĐ
        </div>

        <!-- TABLE CÔNG NỢ -->
        <table class="table" style="background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <thead style="background: #f8fafc;">
                <tr>
                    <th>Mã CTMT</th>
                    <th>Sách</th>
                    <th>Hạn trả</th>
                    <th>Phải nộp</th>
                    <th>Đã trả</th>
                    <th style="color: #dc2626;">Còn nợ</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($congNo as $no): ?>
                <tr style="background: #fef3c7;">
                    <td><code><?= htmlspecialchars($no['MaCTMT']) ?></code></td>
                    <td><?= htmlspecialchars($no['TenSach']) ?> (<?= $no['MaBS'] ?>)</td>
                    <td><?= date('d/m/Y', strtotime($no['NgayHenTra'])) ?></td>
                    <td style="color: #ef4444; font-weight: 600;"><?= number_format($no['TienPhatTreHan']) ?>đ</td>
                    <td style="color: #10b981;"><?= number_format($no['DaTra']) ?>đ</td>
                    <td style="color: #dc2626; font-weight: 700; font-size: 1.1em;"><?= number_format($no['ConNo']) ?>đ</td>
                    <td>
                        <a href="tao-giao-dich.php?ctmt=<?= $no['MaCTMT'] ?>&dg=<?= $maDG ?>" 
                           style="background: #10b981; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none;">
                            💳 Trả ngay
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="text-align: center; margin-top: 2rem;">
            <a href="tao-giao-dich.php?dg=<?= $maDG ?>" 
               style="background: linear-gradient(135deg, #b00020, #d32f2f); color: white; padding: 16px 40px; border-radius: 12px; font-size: 1.2em; font-weight: 700; text-decoration: none;">
                💳 TRẢ TẤT CẢ / MỘT PHẦN
            </a>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 4rem; color: #10b981; background: #d1fae5; border-radius: 12px;">
            <div style="font-size: 3em;">✅</div>
            <h3>Không có công nợ</h3>
            <p>Độc giả này đã thanh toán đầy đủ tất cả khoản phạt.</p>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div style="text-align: center; padding: 6rem; color: #64748b;">
            <div style="font-size: 4em; margin-bottom: 1rem;">🔍</div>
            <h2>Nhập mã độc giả để kiểm tra</h2>
            <p>Ví dụ: DG001, DG002, DG003...</p>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
