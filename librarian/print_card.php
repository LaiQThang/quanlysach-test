<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$maDG = $_GET['maDG'] ?? '';
if (empty($maDG)) {
    die('Không có mã độc giả');
}

$stmt = $pdo->prepare("
    SELECT dg.*, tt.SoThe, tt.NgayHetHan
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

<!DOCTYPE html>
<html>
<head>
    <title>In thẻ - <?= $reader['HoTen'] ?></title>
    <style>
        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none !important; }
        }
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .card {
            width: 85mm;
            height: 54mm;
            border: 1px solid #000;
            border-radius: 8px;
            padding: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            position: relative;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin: 0 auto;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            border-bottom: 2px solid rgba(255,255,255,0.3);
            padding-bottom: 10px;
        }
        .card-title {
            font-size: 14px;
            font-weight: bold;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        .card-body {
            display: flex;
            justify-content: space-between;
        }
        .card-info {
            flex: 1;
        }
        .info-item {
            margin-bottom: 8px;
        }
        .info-label {
            font-size: 10px;
            opacity: 0.9;
        }
        .info-value {
            font-size: 12px;
            font-weight: bold;
        }
        .qr-code {
            width: 50px;
            height: 50px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }
        .card-footer {
            text-align: center;
            font-size: 9px;
            opacity: 0.8;
            margin-top: 10px;
            border-top: 1px solid rgba(255,255,255,0.3);
            padding-top: 5px;
        }
        .print-btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 20px auto;
            display: block;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <div class="logo">TV</div>
            <div class="card-title">THẺ THƯ VIỆN</div>
        </div>
        <div class="card-body">
            <div class="card-info">
                <div class="info-item">
                    <div class="info-label">Họ tên</div>
                    <div class="info-value"><?= htmlspecialchars($reader['HoTen']) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Mã DG</div>
                    <div class="info-value"><?= htmlspecialchars($reader['MaDG']) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Số thẻ</div>
                    <div class="info-value"><?= htmlspecialchars($reader['SoThe'] ?? 'N/A') ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Hạn thẻ</div>
                    <div class="info-value"><?= date('d/m/Y', strtotime($reader['NgayHetHan'] ?? '')) ?></div>
                </div>
            </div>
            <div class="qr-code">
                <div style="text-align: center; color: black; font-size: 8px;">
                    QR Code<br>
                    <?= substr($reader['SoThe'] ?? '', 0, 8) ?>
                </div>
            </div>
        </div>
        <div class="card-footer">
            Vui lòng mang theo thẻ khi đến thư viện
        </div>
    </div>
    
    <button class="print-btn no-print" onclick="window.print()">🖨️ In thẻ</button>
    
    <script>
        // Tự động in sau 1 giây
        setTimeout(() => {
            window.print();
        }, 1000);
        
        // Đóng cửa sổ sau khi in
        window.onafterprint = function() {
            setTimeout(() => {
                window.close();
            }, 500);
        };
    </script>
</body>
</html>