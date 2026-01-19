<?php
require_once '../config.php';
requireRole('DOCGIA');

$maDG = $_SESSION['username'];

// Hàm lấy phiếu mượn nháp (di chuyển từ logic inline)
function getDraftLoan($pdo, $soThe) {
    $stmt = $pdo->prepare("SELECT MaPM FROM PHIEU_MUON WHERE SoThe = ? AND TrangThaiDuyet = 'NHAP'");
    $stmt->execute([$soThe]);
    return $stmt->fetchColumn();
}

// Hàm lấy sách trong phiếu nháp
function getLoanBooks($pdo, $maPM) {
    $stmt = $pdo->prepare("
        SELECT bs.MaBS, ds.TenSach, DATE_FORMAT(ctm.NgayHenTra, '%d/%m/%Y') AS NgayHenTra
        FROM CHI_TIET_MUON_TRA ctm
        JOIN BAN_SACH bs ON ctm.MaBS = bs.MaBS
        JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
        WHERE ctm.MaPM = ? AND ctm.NgayTraThucTe IS NULL
    ");
    $stmt->execute([$maPM]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Xử lý gửi yêu cầu mượn
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $soThe = $pdo->prepare("SELECT SoThe FROM THE_THU_VIEN WHERE MaDG = ?")->execute([$maDG])->fetchColumn();
    $maPM = getDraftLoan($pdo, $soThe);
    
    if (!$maPM) {
        $_SESSION['error'] = "Không có phiếu mượn để gửi";
        header("Location: loans.php");
        exit;
    }
    
    $pdo->prepare("UPDATE PHIEU_MUON SET TrangThaiDuyet = 'CHO_DUYET' WHERE MaPM = ?")->execute([$maPM]);
    $_SESSION['success'] = "Đã gửi yêu cầu mượn sách";
    header("Location: loans.php");
    exit;
}

// Lấy dữ liệu
$soThe = $pdo->prepare("SELECT SoThe FROM THE_THU_VIEN WHERE MaDG = ?")->execute([$maDG])->fetchColumn();
$maPM = getDraftLoan($pdo, $soThe);
$loanBooks = $maPM ? getLoanBooks($pdo, $maPM) : [];
$user = $pdo->prepare("SELECT HoTen, Email FROM DOC_GIA WHERE MaDG = ?")->execute([$maDG])->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Phiếu mượn sách</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        function addBook() {
            const bookCode = document.getElementById('book_code').value;
            if (!bookCode) return alert('Nhập mã sách!');
            fetch('add_book.php', { method: 'POST', body: JSON.stringify({ book_code: bookCode }) })
                .then(r => r.text()).then(msg => { alert(msg); location.reload(); });
        }

        function removeBook(maBS) {
            if (!confirm('Bạn có chắc chắn muốn xóa sách này khỏi phiếu mượn?')) return;
            fetch('remove_book.php', { method: 'POST', body: JSON.stringify({ maBS }) })
                .then(r => r.text()).then(msg => { alert(msg); location.reload(); });
        }
    </script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <section class="container">
        <div class="dashboard-container">
            <div class="sidebar">
                <div class="sidebar-header">
                    <div class="user-info">
                        <div class="avatar"><?= strtoupper(substr($user['HoTen'], 0, 1)) ?></div>
                        <div class="user-name"><?= htmlspecialchars($user['HoTen']) ?></div>
                        <div class="user-email"><?= htmlspecialchars($user['Email']) ?></div>
                    </div>
                </div>
                <?php include '../includes/sidebar-reader.php'; ?>
            </div>
            <div class="main-content loan-page">
                <h1>Phiếu mượn sách</h1>
                <div class="add-book">
                    <label>Nhập mã bản sách</label>
                    <input type="text" id="book_code" placeholder="Nhập mã bản sách">
                    <button class="btn-add" onclick="addBook()">Thêm</button>
                </div>
                <div class="loan-table">
                    <div class="loan-table-header">
                        <div>Mã bản sách</div><div>Tên sách</div><div>Ngày hẹn trả</div><div></div>
                    </div>
                    <?php foreach ($loanBooks as $book): ?>
                        <div class="loan-row">
                            <div><?= htmlspecialchars($book['MaBS']) ?></div>
                            <div><?= htmlspecialchars($book['TenSach']) ?></div>
                            <div><?= $book['NgayHenTra'] ?></div>
                            <div><button onclick="removeBook('<?= $book['MaBS'] ?>')">Xóa</button></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="POST"><button type="submit" class="btn-primary">Gửi yêu cầu mượn</button></form>
            </div>
        </div>
    </section>
</body>
</html>