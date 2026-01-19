<?php
session_start();

// ===== CẤU HÌNH AN TOÀN CHO AJAX =====
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once '../config.php';
requireRole('DOCGIA');

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

$maDG = $_SESSION['MaDG'] ?? null;
// ===== LẤY SỐ THẺ CHO PHẦN HIỂN THỊ (GET) =====
$stmt = $pdo->prepare("
    SELECT SoThe 
    FROM THE_THU_VIEN 
    WHERE MaDG = ? AND TrangThai = 'HoatDong'
");
$stmt->execute([$maDG]);
$soThe = $stmt->fetchColumn();

if (!$soThe) {
    $_SESSION['error'] = "Bạn chưa có thẻ thư viện hoạt động";
    header('Location: ../public/search.php');
    exit;
}


// ================== XỬ LÝ AJAX POST ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_borrow']) && $isAjax) {
    header('Content-Type: application/json');

    try {
        if (!$maDG) {
            throw new Exception('Phiên đăng nhập không hợp lệ');
        }

        if (empty($_SESSION['selected_for_borrow'])) {
            throw new Exception('Không có sách nào được chọn để mượn');
        }

        $selectedBooks = $_SESSION['selected_for_borrow'];

        // Lấy số thẻ
        $stmt = $pdo->prepare("
            SELECT SoThe 
            FROM THE_THU_VIEN 
            WHERE MaDG = ? AND TrangThai = 'HoatDong'
        ");
        $stmt->execute([$maDG]);
        $soThe = $pdo->query("SELECT SoThe FROM THE_THU_VIEN WHERE MaDG = '$maDG' AND TrangThai = 'HoatDong'")
            ->fetchColumn();

        if (!$soThe) {
            $_SESSION['error'] = "Bạn chưa có thẻ thư viện hoạt động";
            header('Location: ../public/search.php');
            exit;
        }

        // Lấy sách còn sẵn
        $placeholders = implode(',', array_fill(0, count($selectedBooks), '?'));
        $stmt = $pdo->prepare("
            SELECT MaBS 
            FROM BAN_SACH 
            WHERE MaBS IN ($placeholders) AND TrangThai = 'CoSan'
        ");
        $stmt->execute($selectedBooks);
        $books = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($books)) {
            throw new Exception('Không có sách nào có sẵn để mượn');
        }

        $pdo->beginTransaction();

        // Tạo mã phiếu mượn
        $ngay = date('ymd');

        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM PHIEU_MUON 
            WHERE SoThe = ? 
            AND MaPM LIKE ?
        ");

        $pattern = "PM-$maDG-$ngay-%";
        $stmt->execute([$soThe, $pattern]);

        $stt = $stmt->fetchColumn() + 1;
        $sttFormatted = str_pad($stt, 2, '0', STR_PAD_LEFT);

        $maPM = "PM-$maDG-$ngay-$sttFormatted";

        // Thêm phiếu mượn
        $stmt = $pdo->prepare("
            INSERT INTO PHIEU_MUON (MaPM, SoThe, NgayMuon, TrangThaiDuyet)
            VALUES (?, ?, CURDATE(), 'ChoDuyet')
        ");
        $stmt->execute([$maPM, $soThe]);

        // Thêm chi tiết mượn
        foreach ($books as $maBS) {
            $maCTMT = 'CTMT' . date('YmdHis') . rand(100, 999);
            $ngayHenTra = date('Y-m-d', strtotime('+30 days'));

            $stmt = $pdo->prepare("
                INSERT INTO CHI_TIET_MUON_TRA
                (MaCTMT, MaPM, MaBS, NgayHenTra, TrangThaiDuyet)
                VALUES (?, ?, ?, ?, 'ChoDuyet')
            ");
            $stmt->execute([$maCTMT, $maPM, $maBS, $ngayHenTra]);

        }
        
        unset($_SESSION['selected_for_borrow'], $_SESSION['borrow_cart']);
        $pdo->prepare("DELETE FROM GIO_MUON WHERE MaDG = ?")->execute([$maDG]);
        $pdo->commit();
        echo json_encode([
            'success' => true,
            'message' => "Đã tạo phiếu mượn thành công! Mã phiếu: $maPM",
            'redirect' => '../public/index.php'
        ]);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction())
            $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
        exit;
    }
}
// ================== KẾT THÚC AJAX ==================


// ================== PHẦN HIỂN THỊ (GET) ==================
if (empty($_SESSION['selected_for_borrow'])) {
    $_SESSION['error'] = 'Không có sách nào được chọn';
    header('Location: ../public/search.php');
    exit;
}

$selectedBooks = $_SESSION['selected_for_borrow'];

$placeholders = implode(',', array_fill(0, count($selectedBooks), '?'));
$stmt = $pdo->prepare("
    SELECT 
        bs.MaBS,
        bs.TinhTrang,
        bs.TrangThai,
        ds.TenSach,
        ds.HinhAnh,
        ds.MaDS,
        GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') AS TacGia
    FROM BAN_SACH bs
    JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
    LEFT JOIN VIET_SACH vs ON ds.MaDS = vs.MaDS
    LEFT JOIN TAC_GIA tg ON vs.MaTG = tg.MaTG
    WHERE bs.MaBS IN ($placeholders)
    GROUP BY bs.MaBS
");
$stmt->execute($selectedBooks);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Mượn sách</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<style>
    /* ===== RESET NHẸ ===== */
    * {
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, sans-serif;
    }

    body {
        background: #f1f5f9;
        margin: 0;
        padding: 0;
        color: #1e293b;
    }

    /* ===== CONTAINER ===== */
    .borrow-container {
        max-width: 850px;
        margin: 3rem auto;
        background: #ffffff;
        padding: 2.5rem;
        border-radius: 18px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        animation: fadeIn 0.4s ease;
    }

    /* ===== TIÊU ĐỀ ===== */
    .borrow-container h1 {
        font-size: 2rem;
        margin-bottom: 2rem;
        color: #1e40af;
        text-align: center;
    }

    /* ===== DANH SÁCH SÁCH ===== */
    .borrow-book {
        display: flex;
        align-items: center;
        gap: 1.2rem;
        padding: 1.2rem;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        margin-bottom: 1rem;
        transition: all 0.2s ease;
    }

    .borrow-book:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.08);
    }

    /* ===== ẢNH SÁCH ===== */
    .borrow-book img {
        width: 70px;
        height: 100px;
        object-fit: cover;
        border-radius: 8px;
        background: #e5e7eb;
    }

    /* ===== THÔNG TIN SÁCH ===== */
    .book-info {
        flex: 1;
    }

    .book-info h3 {
        margin: 0 0 0.4rem;
        font-size: 1.05rem;
        color: #0f172a;
    }

    .book-info p {
        margin: 0.2rem 0;
        font-size: 0.9rem;
        color: #475569;
    }

    .book-code {
        font-family: monospace;
        font-weight: bold;
        color: #2563eb;
    }

    /* ===== FORM ACTION ===== */
    .borrow-actions {
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        margin-top: 2rem;
    }

    .borrow-info {
        background: #f8fafc;
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .info-item {
        margin-bottom: 1rem;
        display: flex;
    }

    .info-item:last-child {
        margin-bottom: 0;
    }

    .info-label {
        min-width: 120px;
        color: #475569;
        font-weight: 500;
    }

    /* ===== NÚT ===== */
    .btn {
        padding: 0.9rem 2rem;
        border-radius: 10px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        border: none;
        transition: all 0.2s ease;
    }

    .btn-confirm {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #fff;
    }

    .btn-confirm:hover {
        background: linear-gradient(135deg, #1d4ed8, #1e40af);
        transform: translateY(-2px);
    }

    .btn-cancel {
        background: #e5e7eb;
        color: #334155;
    }

    .btn-cancel:hover {
        background: #cbd5f5;
    }

    /* ===== ALERT ===== */
    .alert {
        padding: 1rem 1.4rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        font-weight: 500;
    }

    .alert-success {
        background: #dcfce7;
        color: #166534;
        border-left: 5px solid #22c55e;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border-left: 5px solid #ef4444;
    }

    /* ===== LOADING ===== */
    .btn-loading {
        opacity: 0.7;
        cursor: not-allowed;
    }

    /* ===== ANIMATION ===== */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 600px) {
        .borrow-container {
            padding: 1.5rem;
            margin: 1.5rem;
        }

        .borrow-book {
            flex-direction: column;
            text-align: center;
        }

        .borrow-book img {
            margin-bottom: 0.8rem;
        }

        .borrow-actions {
            flex-direction: column;
        }

        .btn {
            width: 100%;
        }
    }
</style>

<body>
    <?php include '../includes/header.php'; ?>
    <div class="borrow-container">
        <h1>Mượn sách</h1>
        <div class="borrow-info">
            <div class="info-item">
                <span class="info-label">Độc giả:</span>
                <span><?= htmlspecialchars($_SESSION['name']) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Số thẻ:</span>
                <span><?= htmlspecialchars($soThe) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Ngày mượn:</span>
                <span><?= date('d/m/Y H:i') ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Ngày trả:</span>
                <span><?= date('d/m/Y', strtotime('+30 days')) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Trạng thái:</span>
                <span style="color: #f59e0b; font-weight: 500;">Chờ duyệt</span>
            </div>
        </div>
        <form id="borrowForm" method="POST">
            <?php foreach ($books as $book): ?>
                <div class="borrow-book">
                    <img src="../assets/image/<?= htmlspecialchars($book['HinhAnh'] ?? 'book-default.jpg') ?>" alt="">
                    <div class="book-info">
                        <h3><?= htmlspecialchars($book['TenSach']) ?></h3>
                        <p>Tác giả: <?= htmlspecialchars($book['TacGia']) ?></p>
                        <p>Mã sách: <span class="book-code"><?= htmlspecialchars($book['MaBS']) ?></span></p>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="borrow-actions">
                <a href="../public/search.php" class="btn btn-cancel">Hủy</a>
                <button type="submit" class="btn btn-confirm">Xác nhận mượn</button>
            </div>
        </form>
    </div>
    <?php include '../includes/footer.php'; ?>
    <script>
        document.getElementById('borrowForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('submit_borrow', '1');
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        window.location.href = data.redirect;
                    } else {
                        alert(data.message);
                    }
                })
                .catch(() => alert('Có lỗi xảy ra'));
        });
    </script>
</body>

</html>