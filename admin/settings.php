<?php 
require_once '../config.php'; 
requireRole('Admin');

if ($_POST) {
    foreach ($_POST['quy_dinh'] as $maQD => $giatri) {
        $pdo->prepare("UPDATE QUY_DINH SET GiaTri = ?, NgayCapNhat = NOW() WHERE MaQD = ?")
            ->execute([$giatri, $maQD]);
    }
    echo "<script>alert('Cập nhật thành công!');</script>";
}

$rules = $pdo->query("SELECT * FROM QUY_DINH ORDER BY MaQD")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Cài đặt hệ thống</title><link rel="stylesheet" href="../assets/css/dashboard.css"></head>
<body>
<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <h1>Cài đặt quy định</h1>
        <form method="POST">
            <table class="table" style="max-width: 800px;">
                <thead><tr><th>Quy định</th><th>Giá trị</th><th>Đơn vị</th></tr></thead>
                <tbody>
                    <?php foreach ($rules as $rule): ?>
                    <tr>
                        <td style="font-weight: 500;"><?= $rule['TenQD'] ?></td>
                        <td><input type="number" name="quy_dinh[<?= $rule['MaQD'] ?>]" value="<?= $rule['GiaTri'] ?>" style="width: 150px;" required></td>
                        <td><?= $rule['DonVi'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Lưu thay đổi</button>
        </form>
    </div>
</div>
</body>
</html>
