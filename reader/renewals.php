<?php
require_once '../config.php';
requireRole('DOCGIA');

$maDG = $_SESSION['MaDG'];

/* ===== THÔNG TIN ĐỘC GIẢ ===== */
$stmtUser = $pdo->prepare("
    SELECT dg.HoTen, dg.Email
    FROM DOC_GIA dg
    WHERE dg.MaDG = ?
");
$stmtUser->execute([$maDG]);
$profile = $stmtUser->fetch(PDO::FETCH_ASSOC);

/* ===== DANH SÁCH SÁCH SẮP HẾT HẠN (≤ 3 NGÀY) ===== */
$stmt = $pdo->prepare("
    SELECT
    ct.MaCTMT,
    ds.MaDS,
    ds.TenSach,
    pm.NgayMuon,
    ct.NgayHenTra,
    DATEDIFF(ct.NgayHenTra, CURDATE()) AS SoNgayConLai
    FROM DOC_GIA dg
    JOIN THE_THU_VIEN tv ON dg.MaDG = tv.MaDG
    JOIN PHIEU_MUON pm ON tv.SoThe = pm.SoThe
    JOIN CHI_TIET_MUON_TRA ct ON pm.MaPM = ct.MaPM
    JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    WHERE dg.MaDG = ?
    AND pm.TrangThaiDuyet = 'DaDuyet'
    AND ct.TrangThaiDuyet = 'DaDuyet'
    AND ct.NgayTraThucTe IS NULL
    AND DATEDIFF(ct.NgayHenTra, CURDATE()) BETWEEN 0 AND 50
    AND NOT EXISTS (
    SELECT 1
    FROM PHIEU_GIA_HAN pgh
    WHERE pgh.MaCTMT = ct.MaCTMT
    AND pgh.TrangThaiDuyet IN ('ChoDuyet','DaDuyet')
)
ORDER BY ct.NgayHenTra ASC
");
$stmt->execute([$maDG]);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
$requests = $pdo->query("
    SELECT 
        pgh.MaPGH,
        pgh.MaCTMT,
        pgh.NgayYeuCau,
        dg.HoTen,
        ds.TenSach,
        ct.NgayHenTra
    FROM PHIEU_GIA_HAN pgh
    JOIN CHI_TIET_MUON_TRA ct ON pgh.MaCTMT = ct.MaCTMT
    JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
    JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
    JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
    JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    WHERE pgh.TrangThaiDuyet = 'ChoDuyet'
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sách sắp hết hạn</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<?php include '../includes/header.php'; ?>

<section class="container">
<div class="dashboard-container">

<!-- ===== SIDEBAR ===== -->
<?php include '../includes/sidebar-reader.php'; ?>

<!-- ===== MAIN ===== -->
<div class="main-content loan-page">

<h1 class="loan-title">📚 Sách sắp hết hạn trả</h1>

<div class="loan-table">
    <div class="loan-table-header">
        <div>Mã sách</div>
        <div>Tên sách</div>
        <div>Ngày mượn</div>
        <div>Hạn trả</div>
        <div>Trạng thái</div>
        <div>Thao tác</div>
    </div>

    <?php if (empty($books)): ?>
        <div class="loan-table-row">
            <div style="grid-column:1/-1;text-align:center">
                🎉 Bạn không có sách nào sắp hết hạn
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($books as $b): ?>
        <div class="loan-table-row">
            <div><?= $b['MaDS'] ?></div>
            <div><?= htmlspecialchars($b['TenSach']) ?></div>
            <div><?= date('d/m/Y', strtotime($b['NgayMuon'])) ?></div>
            <div><?= date('d/m/Y', strtotime($b['NgayHenTra'])) ?></div>
            <div>
                <?php if ($b['SoNgayConLai'] == 0): ?>
                    <span style="color:red;font-weight:600">Hết hạn hôm nay</span>
                <?php else: ?>
                    <span style="color:#d97706">
                        Còn <?= $b['SoNgayConLai'] ?> ngày
                    </span>
                <?php endif; ?>
            </div>
            <div>
                <button class="btn-renew"
                    data-id="<?= $b['MaCTMT'] ?>">
                    Gia hạn
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</div>
</div>

</section>
<!-- MODAL -->
<div id="renewModal" class="modal">
    <div class="modal-box">
        <h2>📚 Gia hạn sách</h2>

        <div id="renewContent">
            <!-- AJAX load -->
        </div>

        <div class="modal-actions">
            <button onclick="closeModal()" class="btn btn-cancel">Hủy</button>
            <button id="confirmRenew" class="btn btn-confirm">Xác nhận</button>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<style>
.dashboard-container {
    display: flex;
}

.sidebar {
    width: 280px;
    flex-shrink: 0;
}

.main-content {
    flex: 1;
    padding: 2rem;
}

.loan-page {
    max-width: 1000px;
    margin: 0 auto;
    padding-top: 2rem;
}

.loan-title {
    text-align: center;
    font-size: 1.8rem;
    font-weight: 600;
    margin-bottom: 2.5rem;
}

.loan-table {
    border: 2px solid #111;
    border-radius: 16px;
    overflow: hidden;
}

.loan-table-header,
.loan-table-row {
    display: grid;
    grid-template-columns: 1fr 2fr 1.2fr 1.2fr 1.5fr 2fr;
    padding: 1rem 1.5rem;
    align-items: center;
}

.loan-table-header {
    font-weight: 600;
    border-bottom: 1px solid #999;
}

.loan-table-row {
    border-bottom: 1px solid #ddd;
}

.loan-table-row:last-child {
    border-bottom: none;
}

.btn-renew {
    background: black;
    color: white;
    border: none;
    padding: 6px 14px;
    border-radius: 20px;
    cursor: pointer;
}
.btn-confirm {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: #fff;
    border: none;
    padding: 0.7rem 2.2rem;
    border-radius: 999px;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
}

/* Hover */
.btn-confirm:hover {
    background: linear-gradient(135deg, #1d4ed8, #1e3a8a);
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(37, 99, 235, 0.45);
}

/* Active (khi bấm) */
.btn-confirm:active {
    transform: translateY(0);
    box-shadow: 0 6px 14px rgba(37, 99, 235, 0.3);
}

/* Disabled (nếu cần) */
.btn-confirm:disabled {
    background: #94a3b8;
    cursor: not-allowed;
    box-shadow: none;
}
.btn-gray {
    background: #999;
    color: white;
    border: none;
    padding: 6px 14px;
    border-radius: 20px;
    cursor: pointer;
    margin-left: 5px;
}

.loan-actions {
    display: flex;
    justify-content: space-between;
    margin-top: 3rem;
}

.btn-submit {
    background: black;
    color: white;
    border: none;
    padding: 0.7rem 2.5rem;
    border-radius: 20px;
    cursor: pointer;
}

.btn-cancel {
    background: #999;
    color: white;
    border: none;
    padding: 0.7rem 2.5rem;
    border-radius: 20px;
    cursor: pointer;
}
.modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.4);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 999;
}

.modal-box {
    background: #fff;
    padding: 2rem;
    width: 500px;
    border-radius: 16px;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 1.5rem;
    gap: 1rem;
}

</style>
</body>
</html>
<script>
let currentMaCTMT = null;

document.querySelectorAll('.btn-renew').forEach(btn => {
    btn.onclick = () => {
        currentMaCTMT = btn.dataset.id;
        document.getElementById('renewModal').style.display = 'flex';

        fetch('renew_ajax.php?MaCTMT=' + currentMaCTMT)
            .then(res => res.text())
            .then(html => {
                document.getElementById('renewContent').innerHTML = html;
            });
    };
});

function closeModal() {
    document.getElementById('renewModal').style.display = 'none';
}
</script>
<script>
document.getElementById('confirmRenew').onclick = () => {
    fetch('renew_submit.php', {
        method: 'POST',
        body: new URLSearchParams({ MaCTMT: currentMaCTMT })
    })
    .then(() => location.reload());
};
</script>
<?php
if ($_POST['action'] === 'approve') {

    $pdo->beginTransaction();

    // Cập nhật hạn trả
    $pdo->prepare("
        UPDATE CHI_TIET_MUON_TRA
        SET NgayHenTra = DATE_ADD(NgayHenTra, INTERVAL 7 DAY)
        WHERE MaCTMT = ?
    ")->execute([$maCTMT]);

    // Cập nhật phiếu gia hạn
    $pdo->prepare("
        UPDATE PHIEU_GIA_HAN
        SET TrangThaiDuyet = 'DaDuyet', MaNV = ?
        WHERE MaPGH = ?
    ")->execute([$maNV, $maPGH]);

    $pdo->commit();
}
if ($_POST['action'] === 'reject') {

    $pdo->prepare("
        UPDATE PHIEU_GIA_HAN
        SET TrangThaiDuyet = 'TuChoi',
            LyDoTuChoi = ?,
            MaNV = ?
        WHERE MaPGH = ?
    ")->execute([$lyDo, $maNV, $maPGH]);
}
?>