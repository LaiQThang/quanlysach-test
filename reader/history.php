<?php
require_once '../config.php';
requireRole('DOCGIA');
$maDG = $_SESSION['MaDG'];

// Lấy hồ sơ độc giả
$profile = getReaderProfile($maDG);
$filter = $_GET['filter'] ?? 'all';

// Lấy số thẻ
$stmt = $pdo->prepare("SELECT SoThe FROM THE_THU_VIEN WHERE MaDG = ?");
$stmt->execute([$maDG]);
$soThe = $stmt->fetchColumn();

if (!$soThe) {
    die('Không tìm thấy thẻ thư viện');
}

/* ================= QUERY ================= */
$query = "
SELECT 
    pm.MaPM,
    pm.NgayMuon,
    pm.TrangThaiDuyet,
    ct.MaBS,
    ct.NgayHenTra,
    ct.NgayTraThucTe,
    ct.TienPhatTreHan,
    bs.TinhTrang,
    ds.TenSach
FROM PHIEU_MUON pm
JOIN CHI_TIET_MUON_TRA ct ON pm.MaPM = ct.MaPM
JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
WHERE pm.SoThe = ?
";
$params = [$soThe];

/* ================= FILTER ================= */
switch ($filter) {
    case 'pending':
        $query .= " AND pm.TrangThaiDuyet = 'ChoDuyet' ";
        break;
    case 'borrowing':
        $query .= "
        AND pm.TrangThaiDuyet = 'DaDuyet'
        AND ct.NgayTraThucTe IS NULL
        AND ct.NgayHenTra >= CURDATE()
    ";
        break;

    case 'overdue':
        $query .= "
            AND pm.TrangThaiDuyet = 'DaDuyet'
            AND ct.NgayTraThucTe IS NULL
            AND ct.NgayHenTra < CURDATE()
        ";
        break;
    case 'returned':
        $query .= "
        AND pm.TrangThaiDuyet = 'HoanThanh'
    ";
        break;
}

$query .= " ORDER BY pm.NgayMuon DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= GROUP BY PHIẾU ================= */
$groupedLoans = [];
foreach ($loans as $loan) {
    $groupedLoans[$loan['MaPM']][] = $loan;
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Lịch sử mượn</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<style>
    /* ===== FILTER TABS ===== */
.filter-tabs {
    display: flex;
    gap: 0.75rem;
    margin-bottom: 2rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid #e5e7eb;
}

.filter-tab {
    padding: 0.6rem 1.3rem;
    font-size: 0.95rem;
    border-radius: 999px;
    color: #475569;
    text-decoration: none;
    transition: all 0.25s ease;
}

.filter-tab:hover {
    background: #f1f5f9;
    color: #1e293b;
}

.filter-tab.active {
    background: #2563eb;
    color: #fff;
    font-weight: 600;
}

/* ===== TABLE CONTAINER ===== */
.history-table {
    background: #fff;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
}

/* ===== HEADER ===== */
.table-header {
    display: grid;
    grid-template-columns: 1.3fr 3fr 0.8fr 1fr 1fr 1.1fr 1fr;
    padding: 1rem 1.5rem;
    background: linear-gradient(135deg, #f8fafc, #eef2ff);
    font-weight: 700;
    font-size: 0.85rem;
    color: #334155;
    text-transform: uppercase;
}

/* ===== ROW ===== */
.table-row {
    display: grid;
    grid-template-columns: 1.3fr 3fr 0.8fr 1fr 1fr 1.1fr 1fr;
    padding: 1.1rem 1.5rem;
    border-bottom: 1px solid #e5e7eb;
    transition: background 0.25s ease;
}

.table-row:hover {
    background: #f8fafc;
}

.table-row:last-child {
    border-bottom: none;
}

/* ===== BOOK INFO ===== */
.book-info {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}

.book-title {
    font-weight: 600;
    color: #0f172a;
    font-size: 0.95rem;
}

.book-meta {
    font-size: 0.8rem;
    color: #64748b;
}

/* ===== STATUS BADGE ===== */
.status-badge {
    display: inline-block;
    padding: 0.3rem 0.85rem;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    text-align: center;
}

.status-borrowing {
    background: #fef3c7;
    color: #92400e;
}

.status-overdue {
    background: #fee2e2;
    color: #991b1b;
}

.status-returned {
    background: #dcfce7;
    color: #166534;
}

.status-pending {
    background: #e0e7ff;
    color: #3730a3;
}

/* ===== FINE ===== */
.fine-amount {
    color: #dc2626;
    font-weight: 700;
}

/* ===== EMPTY ===== */
.empty-state {
    padding: 4rem 2rem;
    text-align: center;
    color: #64748b;
}

.empty-state h3 {
    margin-bottom: 0.5rem;
    color: #334155;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1024px) {
    .table-header,
    .table-row {
        grid-template-columns: 1.5fr 3fr 1fr 1fr;
    }

    .table-header div:nth-child(n+5),
    .table-row div:nth-child(n+5) {
        display: none;
    }
}

@media (max-width: 640px) {
    .filter-tabs {
        flex-wrap: wrap;
    }

    .table-header {
        display: none;
    }

    .table-row {
        grid-template-columns: 1fr;
        gap: 0.6rem;
        padding: 1.2rem;
    }
}
</style>

<body>
    <?php include '../includes/header.php'; ?>
    <section class="container">
        <div class="dashboard-container">
            <?php include '../includes/sidebar-reader.php'; ?>
            <div class="main-content">
                <h1 class="page-title">Lịch sử mượn</h1>
                <div class="filter-tabs">
                    <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">Tất cả</a>
                    <a href="?filter=pending" class="filter-tab <?= $filter === 'pending' ? 'active' : '' ?>">Chờ
                        duyệt</a>
                    <a href="?filter=borrowing" class="filter-tab <?= $filter === 'borrowing' ? 'active' : '' ?>">Đang
                        mượn</a>
                    <a href="?filter=overdue" class="filter-tab <?= $filter === 'overdue' ? 'active' : '' ?>">Quá
                        hạn</a>
                    <a href="?filter=returned" class="filter-tab <?= $filter === 'returned' ? 'active' : '' ?>">Đã
                        trả</a>
                </div>
                <div class="history-table">
                    <div class="table-header">
                        <div>Mã phiếu</div>
                        <div>Sách</div>
                        <div>Số lượng</div>
                        <div>Ngày mượn</div>
                        <div>Ngày trả</div>
                        <div>Trạng thái</div>
                        <div>Phạt</div>
                    </div>
                    <?php if (empty($groupedLoans)): ?>
                        <div class="empty-state">
                            <h3>Không có dữ liệu</h3>
                            <p>Bạn chưa có lịch sử mượn sách.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($groupedLoans as $maPM => $books):
                            $first = $books[0];
                            $count = count($books);
                            $allReturned = true;
                            foreach ($books as $b) {
                                if (empty($b['NgayTraThucTe'])) {
                                    $allReturned = false;
                                    break;
                                }
                            }
                            ?>
                            <div class="table-row">
                                <div><?= htmlspecialchars($maPM) ?></div>
                                <div class="book-info">
                                    <?php foreach ($books as $b): ?>
                                        <div class="book-title"><?= htmlspecialchars($b['TenSach']) ?></div>
                                        <div class="book-meta">
                                            Mã sách: <?= htmlspecialchars($b['MaBS']) ?>
                                            • Tình trạng: <?= htmlspecialchars($b['TinhTrang']) ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div><?= $count ?></div>
                                <div><?= date('d/m/Y', strtotime($first['NgayMuon'])) ?></div>
                                <div>
                                    <?= $first['NgayTraThucTe']
                                        ? date('d/m/Y', strtotime($first['NgayTraThucTe']))
                                        : '-' ?>
                                </div>
                                <div>
                                    <?php
                                    if ($first['TrangThaiDuyet'] === 'ChoDuyet') {
                                        echo '<span class="status-badge status-pending">Chờ duyệt</span>';
                                    } elseif ($allReturned) {
                                        echo '<span class="status-badge status-returned">Đã trả</span>';
                                    } elseif ($first['NgayHenTra'] && strtotime($first['NgayHenTra']) < time()) {
                                        echo '<span class="status-badge status-overdue">Quá hạn</span>';
                                    } else {
                                        echo '<span class="status-badge status-borrowing">Đang mượn</span>';
                                    }
                                    ?>
                                </div>
                                <div class="fine-amount">
                                    <?php
                                    $fine = array_sum(array_column($books, 'TienPhatTreHan'));
                                    echo $fine > 0 ? number_format($fine, 0, ',', '.') . 'đ' : '-';
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php include '../includes/footer.php'; ?>
</body>

</html>