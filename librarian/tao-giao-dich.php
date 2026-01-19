<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$maDG = $_GET['dg'] ?? '';
$sothe = $_GET['sothe'] ?? '';
$maCTMT = $_GET['ctmt'] ?? '';

if ($_POST) {
    $selectedItems = $_POST['items'] ?? [];
    $items = [];
    
    foreach ($selectedItems as $maCTMT) {
        $soTien = (float)$_POST["sotien_$maCTMT"];
        $items[] = ['MaCTMT' => $maCTMT, 'SoTienTra' => $soTien];
    }
    
    try {
        $maGD = taoGiaoDichDongPhat($pdo, $sothe, $_SESSION['username'], $items);
        $_SESSION['success'] = "Tạo giao dịch thành công! Mã GD: $maGD";
        header('Location: hoa-don.php?magd=' . $maGD);
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

$congNo = $maDG ? getCongNoDocGia($pdo, $maDG) : [];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Tạo giao dịch</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php if (isset($_SESSION['success'])): ?>
        <div style="background: #d1fae5; color: #166534; padding: 16px; border-radius: 8px; margin-bottom: 2rem;">
            <?= $_SESSION['success'] ?> <a href="cong-no.php">← Quay lại</a>
            <?php unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
        <div style="background: #fee2e2; color: #dc2626; padding: 16px; border-radius: 8px; margin-bottom: 2rem;">
            <?= $_SESSION['error'] ?> <?php unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>

        <h1>💳 Tạo giao dịch đóng phạt</h1>
        
        <form method="POST">
            <table class="table">
                <thead>
                    <tr>
                        <th>Chọn</th>
                        <th>Mã CTMT</th>
                        <th>Sách</th>
                        <th>Còn nợ</th>
                        <th>Trả lần này</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($congNo): foreach ($congNo as $no): ?>
                    <tr>
                        <td><input type="checkbox" name="items[]" value="<?= $no['MaCTMT'] ?>" checked onchange="updateTotal()"></td>
                        <td><code><?= $no['MaCTMT'] ?></code></td>
                        <td><?= htmlspecialchars($no['TenSach']) ?></td>
                        <td style="color: #ef4444; font-weight: 600;"><?= number_format($no['ConNo']) ?>đ</td>
                        <td>
                            <input type="number" name="sotien_<?= $no['MaCTMT'] ?>" 
                                   value="<?= $no['ConNo'] ?>" min="0" max="<?= $no['ConNo'] ?>" 
                                   step="1000" style="width: 120px; padding: 8px;" onchange="updateTotal()" required>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>

            <div style="background: #f8fafc; padding: 20px; border-radius: 12px; margin: 2rem 0; text-align: right;">
                <strong>Tổng thanh toán: <span id="tongTien" style="font-size: 1.5em; color: #10b981;">0 VNĐ</span></strong>
            </div>

            <input type="hidden" name="sothe" value="<?= htmlspecialchars($sothe) ?>">
            <button type="submit" class="btn-primary" style="padding: 16px 40px; font-size: 1.2em;">
                💰 XÁC NHẬN GIAO DỊCH
            </button>
            <a href="cong-no.php?dg=<?= $maDG ?>" class="btn" style="margin-left: 1rem;">← Hủy</a>
        </form>
    </div>
</div>

<script>
let tongTien = 0;
function updateTotal() {
    tongTien = 0;
    document.querySelectorAll('input[name^="sotien_"]').forEach(input => {
        tongTien += parseFloat(input.value) || 0;
    });
    document.getElementById('tongTien').textContent = new Intl.NumberFormat('vi-VN').format(tongTien) + ' VNĐ';
}
updateTotal();
</script>
</body>
</html>
