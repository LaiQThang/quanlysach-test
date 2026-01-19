<?php require_once '../config.php'; requireRole(['NhanVienSach','Admin']);
if($_POST['action']=='add_copies') {
    $maDS = $_POST['mads'];
    $soluong = $_POST['soluong'];
    for($i=1;$i<=$soluong;$i++) {
        $maBS = $maDS.'-'.str_pad($i,2,'0',STR_PAD_LEFT);
        $pdo->prepare("INSERT IGNORE INTO BAN_SACH (MaBS,MaDS,TinhTrang,TrangThai) VALUES(?,?,?,?)")
            ->execute([$maBS,$maDS,'Moi','CoSan']);
    }
    $success = "Thêm $soluong bản sách thành công!";
}
$copies = $pdo->query("SELECT bs.*, ds.TenSach FROM BAN_SACH bs JOIN DAU_SACH ds ON bs.MaDS=bs.MaDS ORDER BY bs.MaBS")->fetchAll();
$books = $pdo->query("SELECT MaDS,TenSach FROM DAU_SACH WHERE TrangThai='HoatDong'")->fetchAll();
?>
<!DOCTYPE html>
<html><head><title>Quản lý bản sách</title><link rel="stylesheet" href="../assets/css/dashboard.css"></head>
<body>
<div class="dashboard-container"><?php include '../includes/sidebar.php'; ?>
<div class="main-content">
    <?php if($success) echo "<div style='background:#d1fae5;color:#065f46;padding:1rem;border-radius:8px;'>$success</div>"; ?>
    
    <!-- Add copies -->
    <div style="background:white;padding:2rem;border-radius:12px;margin-bottom:2rem;">
        <h2>Thêm bản sách mới</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_copies">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;">
                <div class="form-group">
                    <label>Đầu sách</label>
                    <select name="mads" required>
                        <?php foreach($books as $book): ?><option value="<?= $book['MaDS'] ?>"><?= $book['MaDS'] ?> - <?= $book['TenSach'] ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Số lượng bản</label>
                    <input type="number" name="soluong" min="1" max="20" value="1">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Thêm bản sách</button>
        </form>
    </div>
    
    <!-- Copies list -->
    <table class="table">
        <thead><tr><th>Mã bản sách</th><th>Đầu sách</th><th>Tình trạng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
            <?php foreach($copies as $copy): ?>
            <tr>
                <td><code><?= $copy['MaBS'] ?></code></td>
                <td><?= htmlspecialchars($copy['TenSach']) ?></td>
                <td>
                    <span style="padding:4px 12px;border-radius:20px;background:#<?= $copy['TinhTrang']=='Moi' ? 'd1fae5' : ($copy['TinhTrang']=='Tot' ? 'fef3c7' : 'fee2e2') ?>;">
                        <?= $copy['TinhTrang'] ?>
                    </span>
                </td>
                <td>
                    <span style="padding:4px 12px;border-radius:20px;background:#<?= $copy['TrangThai']=='CoSan' ? 'd1fae5' : 'fee2e2' ?>;">
                        <?= $copy['TrangThai'] ?>
                    </span>
                </td>
                <td>
                    <select onchange="updateStatus('<?= $copy['MaBS'] ?>',this.value)">
                        <option value="CoSan" <?= $copy['TrangThai']=='CoSan'?'selected':'' ?>>Có sẵn</option>
                        <option value="DangMuon" <?= $copy['TrangThai']=='DangMuon'?'selected':'' ?>>Đang mượn</option>
                        <option value="BaoTri" <?= $copy['TrangThai']=='BaoTri'?'selected':'' ?>>Bảo trì</option>
                    </select>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div></div>
<script>
function updateStatus(mabs,status) {
    fetch('copies.php?action=update_status',{method:'POST',body:new URLSearchParams({mabs,status})})
    .then(()=>location.reload());
}
</script>
</body>
</html>
