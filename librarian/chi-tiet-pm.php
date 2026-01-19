<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$maPM = $_GET['mapm'] ?? '';
if (!$maPM) {
    header('Location: loans.php');
    exit;
}

// Lấy thông tin phiếu mượn
$stmt = $pdo->prepare("
    SELECT pm.*, dg.HoTen, dg.MaDG, tv.SoThe
    FROM PHIEU_MUON pm
    JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
    JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
    WHERE pm.MaPM = ?
");
$stmt->execute([$maPM]);
$phieuMuon = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$phieuMuon) {
    $_SESSION['error'] = "Phiếu mượn không tồn tại";
    header('Location: loans.php');
    exit;
}

// Lấy chi tiết sách mượn
$chiTiet = $pdo->prepare("
    SELECT ct.*, bs.TinhTrang, ds.TenSach, ds.HinhAnh,
           GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') AS TacGia
    FROM CHI_TIET_MUON_TRA ct
    JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    LEFT JOIN VIET_SACH vs ON ds.MaDS = vs.MaDS
    LEFT JOIN TAC_GIA tg ON vs.MaTG = tg.MaTG
    WHERE ct.MaPM = ?
    GROUP BY ct.MaCTMT
");
$chiTiet->execute([$maPM]);
$sachMuon = $chiTiet->fetchAll(PDO::FETCH_ASSOC);

// Xử lý duyệt phiếu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
    try {
        $pdo->beginTransaction();
        
        $pdo->prepare("UPDATE PHIEU_MUON SET TrangThaiDuyet='DaDuyet' WHERE MaPM=?")->execute([$maPM]);
        $pdo->prepare("UPDATE CHI_TIET_MUON_TRA SET TrangThaiDuyet='DaDuyet', MaNV=? WHERE MaPM=?")
            ->execute([$_SESSION['username'], $maPM]);
        $pdo->prepare("UPDATE BAN_SACH SET TrangThai='DangMuon' WHERE MaBS IN (SELECT MaBS FROM CHI_TIET_MUON_TRA WHERE MaPM=?)")
            ->execute([$maPM]);
        
        $pdo->commit();
        $_SESSION['success'] = "Đã duyệt phiếu mượn thành công!";
        header("Location: loans.php");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Lỗi khi duyệt phiếu: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>📋 Chi tiết phiếu mượn #<?= htmlspecialchars($maPM) ?></title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem; }
        .book-card { border: 1px solid #ddd; border-radius: 8px; padding: 1rem; margin: 0.5rem 0; background: #f9f9f9; }
        .book-card img { max-width: 80px; height: auto; float: left; margin-right: 1rem; }
        .book-info { overflow: hidden; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1>📋 Chi tiết phiếu mượn #<?= htmlspecialchars($maPM) ?></h1>
            <div>
                <a href="loans.php" class="btn" style="padding: 12px 24px;">← Danh sách phiếu</a>
            </div>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= $_SESSION['error'] ?> <?php unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="info-grid">
            <div class="card">
                <h3>Thông tin phiếu mượn</h3>
                <p><strong>Mã phiếu:</strong> <?= htmlspecialchars($phieuMuon['MaPM']) ?></p>
                <p><strong>Độc giả:</strong> <?= htmlspecialchars($phieuMuon['HoTen']) ?> (<?= $phieuMuon['SoThe'] ?>)</p>
                <p><strong>Ngày mượn:</strong> <?= date('d/m/Y H:i', strtotime($phieuMuon['NgayMuon'])) ?></p>
                <p><strong>Trạng thái:</strong> 
                    <span class="badge badge-<?= $phieuMuon['TrangThaiDuyet'] == 'ChoDuyet' ? 'warning' : 'success' ?>">
                        <?= $phieuMuon['TrangThaiDuyet'] == 'ChoDuyet' ? 'Chờ duyệt' : 'Đã duyệt' ?>
                    </span>
                </p>
            </div>
        </div>

        <h2>📚 Danh sách sách mượn (<?= count($sachMuon) ?> cuốn)</h2>
        <?php foreach($sachMuon as $sach): ?>
        <div class="book-card">
            <img src="../assets/image/<?= htmlspecialchars($sach['HinhAnh'] ?: 'default.jpg') ?>" alt="Ảnh sách">
            <div class="book-info">
                <h4><?= htmlspecialchars($sach['TenSach']) ?></h4>
                <p><strong>Mã bản sách:</strong> <?= htmlspecialchars($sach['MaBS']) ?></p>
                <p><strong>Tác giả:</strong> <?= htmlspecialchars($sach['TacGia'] ?: 'Không rõ') ?></p>
                <p><strong>Tình trạng:</strong> <?= htmlspecialchars($sach['TinhTrang']) ?></p>
                <p><strong>Ngày hẹn trả:</strong> <?= date('d/m/Y', strtotime($sach['NgayHenTra'])) ?></p>
                <p><strong>Trạng thái duyệt:</strong> 
                    <span class="badge badge-<?= $sach['TrangThaiDuyet'] == 'ChoDuyet' ? 'warning' : 'success' ?>">
                        <?= $sach['TrangThaiDuyet'] == 'ChoDuyet' ? 'Chờ duyệt' : 'Đã duyệt' ?>
                    </span>
                </p>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ($phieuMuon['TrangThaiDuyet'] == 'ChoDuyet'): ?>
        <div style="margin-top: 2rem; text-align: center;">
            <form method="POST">
                <button type="submit" name="approve" class="btn btn-primary" style="padding: 12px 24px; font-size: 1.1em;">
                    ✅ Duyệt phiếu mượn
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>