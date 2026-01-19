<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

/* ================= TRẢ SÁCH ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'return_book') {

    $maCTMT    = $_POST['mactmt'];
    $gia       = (int)$_POST['gia'];
    $phatTre   = (int)$_POST['phat_tre'];
    $tinhTrang = $_POST['tinh_trang'];

    $dongPhat = $phatTre;

    if ($tinhTrang === 'HuHong') {
        $dongPhat += $gia * 0.3;
    }

    if ($tinhTrang === 'Mat') {
        $dongPhat += $gia * 1.5;
    }

    try {
        $pdo->beginTransaction();

        $pdo->prepare("
            UPDATE CHI_TIET_MUON_TRA
            SET NgayTraThucTe = NOW(),
                TinhTrangTra = ?,
                DongPhat = ?
            WHERE MaCTMT = ?
        ")->execute([$tinhTrang, $dongPhat, $maCTMT]);

        if ($tinhTrang !== 'Mat') {
            $pdo->prepare("
                UPDATE BAN_SACH
                SET TrangThai = 'CoSan'
                WHERE MaBS = (
                    SELECT MaBS FROM CHI_TIET_MUON_TRA WHERE MaCTMT = ?
                )
            ")->execute([$maCTMT]);
        }

        $pdo->commit();
        $_SESSION['success_return'] = '✅ Trả sách thành công';
        $_SESSION['active_tab'] = 'return';

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
        $_SESSION['active_tab'] = 'return';
    }

    header('Location: loans.php?tab=return');
    exit;
}

/* ================= DUYỆT / TỪ CHỐI GIA HẠN ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['mapgh'])) {

    $maPGH = $_POST['mapgh'];
    $maNV  = $_SESSION['username'];

    try {
        $pdo->beginTransaction();

        if ($_POST['action'] === 'approve_renew') {

            $pdo->prepare("
                UPDATE PHIEU_GIA_HAN
                SET TrangThaiDuyet = 'DaDuyet',
                    MaNV = ?,
                    NgayDuyet = NOW()
                WHERE MaPGH = ?
            ")->execute([$maNV, $maPGH]);

            $_SESSION['success_renew'] = '✅ Đã duyệt yêu cầu gia hạn';
            $_SESSION['active_tab'] = 'renew';
        }

        if ($_POST['action'] === 'reject_renew') {

            $lyDo = trim($_POST['ly_do'] ?? '');
            if ($lyDo === '') {
                throw new Exception('Phải nhập lý do từ chối');
            }

            $pdo->prepare("
                UPDATE PHIEU_GIA_HAN
                SET TrangThaiDuyet = 'TuChoi',
                    LyDoTuChoi = ?,
                    NgayDuyet = NOW()
                WHERE MaPGH = ?
            ")->execute([$lyDo, $maPGH]);

            $_SESSION['success_renew'] = '❌ Đã từ chối gia hạn';
            $_SESSION['active_tab'] = 'renew';
        }

        $pdo->commit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
        $_SESSION['active_tab'] = 'renew'; 
    }

    header('Location: loans.php?tab=renew');
    exit;
}

/* ================= DUYỆT / TỪ CHỐI ================= */
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['mapm'])) {
            $maPM = $_POST['mapm'];
            $maNV = $_SESSION['username'];

            // Lấy MaDG của phiếu
            $stmt = $pdo->prepare("
                SELECT dg.MaDG
                FROM PHIEU_MUON pm
                JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
                JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
                WHERE pm.MaPM = ?
            ");
            $stmt->execute([$maPM]);
            $maDG = $stmt->fetchColumn();

            $maTK = getMaTKByMaDG($pdo, $maDG); // hoặc query lấy MaTK tương ứng
            try {
                $pdo->beginTransaction();

                /* ================== DUYỆT ================== */
                if ($_POST['action'] === 'approve') {

            // Phiếu mượn
            $pdo->prepare("
                UPDATE PHIEU_MUON
                SET TrangThaiDuyet = 'DaDuyet'
                WHERE MaPM = ?
            ")->execute([$maPM]);

            // Chi tiết
            $pdo->prepare("
                UPDATE CHI_TIET_MUON_TRA
                SET TrangThaiDuyet = 'DaDuyet', MaNV = ?
                WHERE MaPM = ?
            ")->execute([$maNV, $maPM]);

            // Khóa sách
            $pdo->prepare("
                UPDATE BAN_SACH
                SET TrangThai = 'DangMuon'
                WHERE MaBS IN (
                    SELECT MaBS FROM CHI_TIET_MUON_TRA WHERE MaPM = ?
                )
            ")->execute([$maPM]);

            // 🔔 TẠO THÔNG BÁO CHO ĐỘC GIẢ
            createNotification(
                $maTK,
                'Phiếu mượn đã được duyệt',
                "Phiếu mượn #$maPM của bạn đã được duyệt và chuyển sang trạng thái ĐANG MƯỢN.",
                'DUYET_PHIEU'
            );
            $_SESSION['success'] = "Đã duyệt phiếu $maPM";
        }


        /* ================== TỪ CHỐI ================== */
        if ($_POST['action'] === 'reject') {

            $lyDo = trim($_POST['ly_do'] ?? '');
            if ($lyDo === '') {
                throw new Exception('Phải nhập lý do từ chối');
            }

            $pdo->prepare("
                UPDATE PHIEU_MUON
                SET TrangThaiDuyet = 'TuChoi'
                WHERE MaPM = ?
            ")->execute([$maPM]);

            $pdo->prepare("
                UPDATE CHI_TIET_MUON_TRA
                SET TrangThaiDuyet = 'TuChoi'
                WHERE MaPM = ?
            ")->execute([$maPM]);

            createNotification(
                $maTK,
                'Phiếu mượn bị từ chối',
                "Phiếu mượn #$maPM bị từ chối. Lý do: $lyDo",
                'TU_CHOI_PHIEU'
            );
            $_SESSION['success'] = "Đã từ chối phiếu $maPM";
        }
        $pdo->commit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
        $_SESSION['active_tab'] = 'renew'; 
    }

    header('Location: loans.php?tab=loan');
    exit;
}

/* ================= DANH SÁCH CHỜ DUYỆT ================= */
$loans = $pdo->query("
    SELECT 
        pm.MaPM            AS MaPM,
        pm.SoThe           AS SoThe,
        pm.NgayMuon        AS NgayMuon,
        dg.HoTen           AS HoTen,
        GROUP_CONCAT(DISTINCT ds.TenSach SEPARATOR ', ') AS TenSach,
        COUNT(ctm.MaCTMT)  AS SoSach
    FROM PHIEU_MUON pm
    JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
    JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
    JOIN CHI_TIET_MUON_TRA ctm ON pm.MaPM = ctm.MaPM
    JOIN BAN_SACH bs ON ctm.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    WHERE pm.TrangThaiDuyet = 'ChoDuyet'
    GROUP BY pm.MaPM, pm.SoThe, pm.NgayMuon, dg.HoTen
    ORDER BY pm.NgayMuon DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= DANH SÁCH GIA HẠN CHỜ DUYỆT ================= */
/* ================= PHIẾU GIA HẠN CHỜ DUYỆT ================= */
$renewals = $pdo->query("
    SELECT
        pgh.MaPGH,
        pm.MaPM,
        dg.HoTen,
        ct.NgayHenTra AS NgayCu,
        GROUP_CONCAT(DISTINCT ds.TenSach SEPARATOR ', ') AS TenSach,
        pgh.NgayYeuCau
    FROM PHIEU_GIA_HAN pgh
    JOIN CHI_TIET_MUON_TRA ct ON pgh.MaCTMT = ct.MaCTMT
    JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
    JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
    JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
    JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    WHERE pgh.TrangThaiDuyet = 'ChoDuyet'
    GROUP BY pgh.MaPGH
    ORDER BY pgh.NgayYeuCau DESC
")->fetchAll(PDO::FETCH_ASSOC);

$returns = [];

if (!empty($_GET['madg'])) {
    $maDG = $_GET['madg'];

    $stmt = $pdo->prepare("
        SELECT
            ctm.MaCTMT,
            ds.TenSach,
            ds.GiaSach,
            ctm.NgayHenTra,
            DATEDIFF(CURDATE(), ctm.NgayHenTra) AS SoNgayTre
        FROM CHI_TIET_MUON_TRA ctm
        JOIN PHIEU_MUON pm ON ctm.MaPM = pm.MaPM
        JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
        JOIN BAN_SACH bs ON ctm.MaBS = bs.MaBS
        JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
        WHERE tv.MaDG = ?
          AND bs.TrangThai = 'DangMuon'
    ");
    $stmt->execute([$maDG]);
    $returns = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$activeTab = $_GET['tab'] ?? ($_SESSION['active_tab'] ?? 'loan');
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Duyệt phiếu mượn</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<style>
    /* Giữ nguyên các style CSS cũ */
    .btn {
        display: inline-block;
        padding: 8px 16px;
        margin: 4px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 14px;
        cursor: pointer;
        border: 1px solid transparent;
    }

    .btn-primary {
        background-color: #3b82f6;
        color: white;
    }

    .btn-outline {
        background-color: white;
        color: #3b82f6;
        border-color: #3b82f6;
    }

    .btn-danger {
        background-color: #ef4444;
        color: white;
    }

    .btn-success {
        background-color: #10b981;
        color: white;
    }

    .btn-info {
        background-color: #06b6d4;
        color: white;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .table th,
    .table td {
        border: 1px solid #ddd;
        padding: 12px;
        text-align: left;
    }

    .table th {
        background-color: #3b82f6;
        color: white;
        font-weight: bold;
    }

    .table tr:hover {
        background-color: #f8fafc;
    }

    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        display: inline-block;
        font-weight: 500;
    }

    .status-approved {
        background: #d1fae5;
        color: #065f46;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-rejected {
        background: #fee2e2;
        color: #991b1b;
    }

    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .reject-reason {
        padding: 6px 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        width: 180px;
    }

    .empty-state {
        text-align: center;
        padding: 40px;
        color: #6b7280;
        background: #f9fafb;
        border-radius: 8px;
        margin: 20px 0;
    }

    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
    }

    .modal-content {
        background-color: white;
        margin: 5% auto;
        padding: 30px;
        border-radius: 12px;
        width: 90%;
        max-width: 600px;
        max-height: 80vh;
        overflow-y: auto;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e5e7eb;
    }

    .modal-title {
        font-size: 1.5rem;
        color: #1f2937;
        font-weight: 600;
    }

    .close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6b7280;
    }

    .close-modal:hover {
        color: #374151;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #374151;
    }

    .form-input {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 14px;
        transition: border-color 0.2s;
    }

    .form-input:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .form-row {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-col {
        flex: 1;
    }

    .card-preview {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 25px;
        border-radius: 12px;
        margin: 20px 0;
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .card-title {
        font-size: 1.2rem;
        font-weight: 600;
    }

    .card-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .card-info {
        margin-bottom: 10px;
    }

    .card-label {
        font-size: 0.8rem;
        opacity: 0.9;
        margin-bottom: 4px;
    }

    .card-value {
        font-size: 1.1rem;
        font-weight: 500;
    }

    .card-qr {
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .qr-placeholder {
        width: 120px;
        height: 120px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
    }

    .tab-buttons {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
        border-bottom: 2px solid #e5e7eb;
        padding-bottom: 10px;
    }

    .tab-button {
        padding: 10px 20px;
        background: none;
        border: none;
        font-size: 1rem;
        cursor: pointer;
        border-radius: 6px 6px 0 0;
        transition: all 0.2s;
    }

    .tab-button:hover {
        background: #f3f4f6;
        color: #374151;
    }

    .tab-button.active {
        background: #3b82f6;
        color: white;
        font-weight: 500;
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }
    /* ===== SEARCH BOX ===== */
    .search-box {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #ffffff;
        padding: 14px 16px;
        border-radius: 12px;
        box-shadow: 0 4px 14px rgba(0,0,0,0.08);
        max-width: 520px;
        margin-bottom: 18px;
    }

    .search-box input[type="text"] {
        flex: 1;
        padding: 12px 14px;
        border-radius: 10px;
        border: 1.5px solid #dcdcdc;
        font-size: 15px;
        outline: none;
        transition: all 0.25s ease;
    }

    .search-box input::placeholder {
        color: #aaa;
        font-style: italic;
    }

    .search-box input:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.15);
    }

    /* ===== SEARCH BUTTON ===== */
    .search-box button {
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: #fff;
        border: none;
        padding: 12px 18px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.25s ease;
    }

    .search-box button:hover {
        background: linear-gradient(135deg, #4338ca, #4f46e5);
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(79,70,229,0.35);
    }

    /* ===== RESET BUTTON (OPTIONAL) ===== */
    .search-box .btn-reset {
        background: #e5e7eb;
        color: #374151;
    }

    .search-box .btn-reset:hover {
        background: #d1d5db;
    }
        /* ===== RESULT TABLE ===== */
    .table-wrapper {
        background: #fff;
        border-radius: 14px;
        padding: 14px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.06);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    table th {
        background: #f3f4f6;
        color: #374151;
        font-weight: 600;
        padding: 12px;
        text-align: left;
    }

    table td {
        padding: 12px;
        border-bottom: 1px solid #eee;
    }

    table tr:hover {
        background: #f9fafb;
    }
</style>

<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-content">
            <div class="tab-buttons">
                <button class="tab-button <?= $activeTab=='loan'?'active':'' ?>"
                        onclick="location.href='loans.php?tab=loan'">
                    📋 Phiếu mượn
                </button>

                <button class="tab-button <?= $activeTab=='renew'?'active':'' ?>"
                        onclick="location.href='loans.php?tab=renew'">
                    🔁 Gia hạn
                </button>

                <button class="tab-button <?= $activeTab=='return'?'active':'' ?>"
                        onclick="location.href='loans.php?tab=return'">
                    📦 Trả sách
                </button>
            </div>
            <div id="tab-loan" class="tab-content <?= $activeTab=='loan'?'active':'' ?>">
                <h1>📋 Phiếu mượn chờ duyệt (<?= count($loans) ?>)</h1> 
                <?php if (!empty($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= $_SESSION['success'];
                    unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-error"><?= $_SESSION['error'];
                    unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                <?php if (empty($loans)): ?>
                    <div class="empty-state">Không có phiếu mượn nào chờ duyệt</div>
                <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Độc giả</th>
                            <th>Số thẻ</th>
                            <th>Tên sách</th>
                            <th>Số lượng</th>
                            <th>Ngày mượn</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $loan): ?>
                            <tr>
                                <td><?= $loan['MaPM'] ?></td>
                                <td><?= htmlspecialchars($loan['HoTen']) ?></td>
                                <td><?= htmlspecialchars($loan['SoThe']) ?></td>
                                <td><?= htmlspecialchars($loan['TenSach']) ?></td>
                                <td><strong><?= $loan['SoSach'] ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($loan['NgayMuon'])) ?></td>
                                <td class="action-buttons">

                                    <!-- DUYỆT -->
                                    <form method="POST">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="mapm" value="<?= $loan['MaPM'] ?>">
                                        <button class="btn btn-success"
                                            onclick="return confirm('Duyệt phiếu <?= $loan['MaPM'] ?>?')">
                                            Duyệt
                                        </button>
                                    </form>

                                    <!-- TỪ CHỐI -->
                                    <form method="POST" onsubmit="return validateReject(this)">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="mapm" value="<?= $loan['MaPM'] ?>">
                                        <input type="text" name="ly_do" class="reject-reason" placeholder="Nhập lý do từ chối">
                                        <button class="btn btn-danger">✖ Từ chối</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
            <div id="tab-renew" class="tab-content <?= $activeTab=='renew'?'active':'' ?>">
                <?php if (!empty($_SESSION['success_renew'])): ?>
                    <div class="alert alert-success">
                        <?= $_SESSION['success_renew']; unset($_SESSION['success_renew']); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                <?php if (empty($renewals)): ?>
                    <div class="empty-state">Không có yêu cầu gia hạn</div>
                <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã GH</th>
                            <th>Độc giả</th>
                            <th>Tên sách</th>
                            <th>Hạn trả cũ</th>
                            <th>Ngày yêu cầu</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($renewals as $r): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($r['MaPGH']) ?></code></td>
                            <td><?= htmlspecialchars($r['HoTen']) ?></td>
                            <td><?= htmlspecialchars($r['TenSach']) ?></td>

                            <td>
                                <?= date('d/m/Y', strtotime($r['NgayCu'])) ?>
                            </td>

                            <td>
                                <?= date('d/m/Y H:i', strtotime($r['NgayYeuCau'])) ?>
                            </td>

                            <td class="action-buttons">

                                <!-- DUYỆT -->
                                <form method="POST">
                                    <input type="hidden" name="action" value="approve_renew">
                                    <input type="hidden" name="mapgh" value="<?= $r['MaPGH'] ?>">
                                    <button class="btn btn-success"
                                        onclick="return confirm('Duyệt gia hạn này?')">
                                        Duyệt
                                    </button>
                                </form>

                                <!-- TỪ CHỐI -->
                                <form method="POST" onsubmit="return validateReject(this)">
                                    <input type="hidden" name="action" value="reject_renew">
                                    <input type="hidden" name="mapgh" value="<?= $r['MaPGH'] ?>">
                                    <input type="text" name="ly_do" class="reject-reason" placeholder="Lý do từ chối">
                                    <button class="btn btn-danger">✖ Từ chối</button>
                                </form>

                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <div id="tab-return" class="tab-content <?= $activeTab=='return'?'active':'' ?>">
                <h2>📦 Trả sách</h2>
                <form method="get" class="search-box">
                    <input type="text"
                        name="keyword"
                        placeholder="🔍 Nhập mã độc giả / tên / sách..."
                        value="<?= htmlspecialchars($_GET['keyword'] ?? '') ?>">

                    <input type="hidden" name="tab" value="<?= $activeTab ?>">
                    
                    <button type="submit">Tra cứu</button>
                </form>
                <?php if (!empty($returns)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Sách</th>
                            <th>Hạn trả</th>
                            <th>Trễ (ngày)</th>
                            <th>Tình trạng</th>
                            <th>Phạt trễ</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($returns as $r): ?>
                            <form method="POST">
                                <tr>
                                    <td><?= $r['TenSach'] ?></td>
                                    <td><?= date('d/m/Y', strtotime($r['NgayHenTra'])) ?></td>
                                    <td><?= max(0, $r['SoNgayTre']) ?></td>
                                    <td>
                                        <select name="tinh_trang">
                                            <option value="Tot">Tốt</option>
                                            <option value="HuHong">Hư hỏng</option>
                                            <option value="Mat">Mất</option>
                                        </select>
                                    </td>
                                    <td><?= number_format(max(0, $r['SoNgayTre']) * 1000) ?>đ</td>
                                    <td>
                                        <input type="hidden" name="action" value="return_book">
                                        <input type="hidden" name="mactmt" value="<?= $r['MaCTMT'] ?>">
                                        <input type="hidden" name="gia" value="<?= $r['GiaSach'] ?>">
                                        <input type="hidden" name="phat_tre"
                                            value="<?= max(0, $r['SoNgayTre']) * 1000 ?>">
                                        <button class="btn btn-success">Trả</button>
                                    </td>
                                </tr>
                            </form>
                        <?php endforeach; ?>
                    </tbody>
                </table>
<?php endif; ?>

</div>

        </div>
</body>
<script>
    function validateReject(form) {
        const reason = form.querySelector('[name="ly_do"]').value.trim();
        if (!reason) {
            alert('⚠️ Phải nhập lý do từ chối');
            return false;
        }
        return confirm('Xác nhận từ chối phiếu mượn?');
    }

</script>

</html>
<script>
function showTab(tab, btn) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-button').forEach(b => b.classList.remove('active'));

    document.getElementById('tab-' + tab).classList.add('active');
    btn.classList.add('active');
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    <?php if (!empty($_SESSION['active_tab'])): ?>
        showTab('<?= $_SESSION['active_tab'] ?>',
            document.querySelector('[onclick*="<?= $_SESSION['active_tab'] ?>"]')
        );
        <?php unset($_SESSION['active_tab']); ?>
    <?php endif; ?>
});
</script>

