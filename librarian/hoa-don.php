<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$maGD = $_GET['magd'] ?? '';
$giaoDich = null;
$chiTiet = [];
$infoDG = null;

if ($maGD) {
    // 1. Lấy GIAO DỊCH
    $stmt = $pdo->prepare("
        SELECT gd.*, dg.HoTen, dg.MaDG, COALESCE(nv.HoTen, 'Hệ thống') as NVLapHD 
        FROM GIAO_DICH gd 
        JOIN THE_THU_VIEN tv ON gd.SoThe = tv.SoThe
        JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
        LEFT JOIN NHAN_VIEN nv ON gd.MaNV = nv.MaNV
        WHERE gd.MaGD = ?
    ");
    $stmt->execute([$maGD]);
    $giaoDich = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 2. Lấy CHI TIẾT (nếu có giao dịch)
    if ($giaoDich) {
        $chiTiet = getChiTietGiaoDich($pdo, $maGD);
        
        // 3. Lấy INFO ĐỘC GIẢ
        $stmtDG = $pdo->prepare("
            SELECT dg.*, tv.SoThe 
            FROM DOC_GIA dg 
            JOIN THE_THU_VIEN tv ON dg.MaDG = tv.MaDG 
            WHERE tv.SoThe = ?
        ");
        $stmtDG->execute([$giaoDich['SoThe']]);
        $infoDG = $stmtDG->fetch(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= $maGD ? 'Hóa đơn #' . htmlspecialchars($maGD) : 'Hóa đơn thanh toán' ?></title>
    <style>
        @media print { 
            body * { visibility: hidden; } 
            .print-area, .print-area * { visibility: visible; } 
            .print-area { position: absolute; left: 0; top: 0; width: 100%; } 
            .print-controls { display: none; }
        }
        body { 
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif; 
            max-width: 600px; 
            margin: 20px auto; 
            padding: 20px; 
            background: #f5f5f5;
        }
        .print-area { 
            background: white; 
            padding: 40px; 
            border-radius: 12px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
        }
        .header { 
            text-align: center; 
            border-bottom: 4px solid #b00020; 
            padding-bottom: 25px; 
            margin-bottom: 35px; 
        }
        .logo { 
            font-size: 2.4em; 
            font-weight: bold; 
            color: #b00020; 
            margin-bottom: 12px; 
            letter-spacing: 2px;
        }
        .info-table { width: 100%; }
        .info-table td { 
            padding: 14px 0; 
            border-bottom: 1px solid #eee; 
            vertical-align: top;
        }
        .info-table td:first-child { 
            width: 130px; 
            font-weight: 600; 
            color: #374151;
        }
        .items-table { 
            width: 100%; 
            margin: 35px 0; 
            border-collapse: collapse; 
        }
        .items-table th { 
            background: linear-gradient(135deg, #f8f9fa, #f1f5f9); 
            padding: 16px 12px; 
            text-align: left; 
            font-weight: 600; 
            border-bottom: 2px solid #e5e7eb;
        }
        .items-table td { 
            padding: 14px 12px; 
            border-bottom: 1px solid #f3f4f6; 
        }
        .total-row td { 
            font-weight: bold; 
            font-size: 1.4em; 
            color: #b00020; 
            border-top: 3px solid #b00020; 
            padding: 20px 12px !important;
        }
        .print-controls { 
            text-align: center; 
            margin-bottom: 30px; 
        }
        .btn-print { 
            background: linear-gradient(135deg, #10b981, #059669); 
            color: white; 
            padding: 14px 32px; 
            border: none; 
            border-radius: 10px; 
            font-size: 1.1em; 
            cursor: pointer; 
            margin: 0 12px; 
            text-decoration: none; 
            display: inline-block;
            font-weight: 600;
        }
        .btn-print:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(16,185,129,0.3); }
        .error-box { 
            background: #fee2e2; 
            color: #dc2626; 
            padding: 40px; 
            border-radius: 12px; 
            text-align: center; 
            border-left: 6px solid #ef4444;
        }
        .money { font-weight: 700; color: #059669; }
    </style>
</head>
<body>
    <div class="print-controls">
        <?php if ($maGD): ?>
            <button class="btn-print" onclick="window.print()">🖨️ In hóa đơn</button>
        <?php endif; ?>
        <a href="transactions.php" class="btn-print">← Quay lại danh sách</a>
    </div>

    <div class="print-area">
        <?php if ($maGD && $giaoDich && $infoDG): ?>
            <!-- ✅ HÓA ĐƠN CHÍNH THỨC -->
            <div class="header">
                <div class="logo">🏛️ THƯ VIỆN</div>
                <div style="font-size: 1.5em; margin: 18px 0; font-weight: 700;">HÓA ĐƠN THANH TOÁN</div>
                <div style="font-size: 1.2em; color: #666; margin-bottom: 8px;">
                    Mã GD: <strong style="font-size: 1.3em; color: #b00020;"><?= htmlspecialchars($maGD) ?></strong>
                </div>
                <div style="color: #666;">Ngày in: <?= date('d/m/Y H:i:s') ?></div>
            </div>

            <table class="info-table">
                <tr><td><strong>👤 Độc giả:</strong></td><td><?= htmlspecialchars($infoDG['HoTen'] ?? $giaoDich['HoTen']) ?></td></tr>
                <tr><td><strong>Mã DG:</strong></td><td><code><?= htmlspecialchars($infoDG['MaDG'] ?? '-') ?></code></td></tr>
                <tr><td><strong>Số thẻ:</strong></td><td><code><?= htmlspecialchars($infoDG['SoThe'] ?? $giaoDich['SoThe']) ?></code></td></tr>
                <tr><td><strong>📋 Loại GD:</strong></td>
                    <td>
                        <span style="padding: 8px 16px; border-radius: 25px; font-weight: 700;
                            <?= $giaoDich['LoaiGiaoDich']=='NopCoc' ? 'background: #d1fae5; color: #047857;' : 
                               ($giaoDich['LoaiGiaoDich']=='DongPhat' ? 'background: #fee2e2; color: #dc2626;' : 'background: #dbeafe; color: #1d4ed8;') ?>">
                            <?= $giaoDich['LoaiGiaoDich'] ?>
                        </span>
                    </td>
                </tr>
                <tr><td><strong>📅 Ngày GD:</strong></td><td><?= date('d/m/Y H:i', strtotime($giaoDich['NgayGiaoDich'])) ?></td></tr>
                <?php if ($giaoDich['NVLapHD']): ?>
                <tr><td><strong>👨‍💼 NV lập:</strong></td><td><?= htmlspecialchars($giaoDich['NVLapHD']) ?></td></tr>
                <?php endif; ?>
            </table>

            <?php if (!empty($chiTiet)): ?>
            <!-- CHI TIẾT SÁCH -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 100px;">Mã CTMT</th>
                        <th>Tên sách</th>
                        <th style="width: 80px;">Mã BS</th>
                        <th style="width: 140px;">Số tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $tongTien = 0; 
                    foreach($chiTiet as $item): 
                        $tongTien += $item['SoTienTra'];
                    ?>
                    <tr>
                        <td style="font-family: monospace; font-size: 0.9em;"><code><?= htmlspecialchars($item['MaCTMT']) ?></code></td>
                        <td><?= htmlspecialchars($item['TenSach']) ?></td>
                        <td style="font-family: monospace;"><code><?= htmlspecialchars($item['MaBS']) ?></code></td>
                        <td style="text-align: right; font-weight: 700; color: #059669;"><?= number_format($item['SoTienTra']) ?>đ</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3" style="text-align: right; padding-right: 20px;">TỔNG CỘNG:</td>
                        <td style="text-align: right;"><?= number_format($tongTien) ?> VNĐ</td>
                    </tr>
                </tfoot>
            </table>
            <?php else: ?>
            <!-- GIAO DỊCH KHÔNG CHI TIẾT (Nộp cọc/Hoàn cọc) -->
            <div style="background: #f8fafc; padding: 30px; border-radius: 12px; text-align: center; margin: 30px 0;">
                <div style="font-size: 3em; color: #10b981; margin-bottom: 20px;">💰</div>
                <div style="font-size: 2.5em; font-weight: 800; color: #059669; margin-bottom: 10px;">
                    <?= number_format($giaoDich['SoTien']) ?> VNĐ
                </div>
                <div style="color: #666; font-size: 1.1em;">
                    <?= $giaoDich['LoaiGiaoDich'] == 'NopCoc' ? 'NỘP CỌC THẺ' : 'HOÀN CỌC THẺ' ?>
                </div>
            </div>
            <?php endif; ?>

            <div style="margin-top: 50px; text-align: center; font-size: 1em; color: #666; border-top: 2px solid #eee; padding-top: 25px;">
                <p>Cảm ơn quý độc giả đã thanh toán đúng hạn!</p>
                <p style="margin-top: 15px;"><strong>🏛️ Thư viện</strong> - <?= date('Y') ?></p>
            </div>

        <?php else: ?>
            <!-- ❌ KHÔNG TÌM THẤY -->
            <div class="error-box">
                <div style="font-size: 5em; margin-bottom: 20px;">❌</div>
                <h2 style="margin-bottom: 15px;">Không tìm thấy hóa đơn</h2>
                <p style="font-size: 1.2em; margin-bottom: 25px;">
                    Mã giao dịch <code style="background: #fee2e2; padding: 4px 8px; border-radius: 4px; color: #dc2626;"><?= htmlspecialchars($maGD) ?></code> 
                    không tồn tại hoặc không hợp lệ.
                </p>
                <a href="transactions.php" style="background: linear-gradient(135deg, #b00020, #dc2626); color: white; padding: 16px 32px; border-radius: 10px; text-decoration: none; font-size: 1.1em; font-weight: 600;">
                    ← Quay lại danh sách giao dịch
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
