<?php
require_once '../config.php';
$keyword = $_GET['q'] ?? '';
$maLV = $_GET['lv'] ?? '';
$maTL = $_GET['tl'] ?? '';

$sql = "SELECT ds.*, 
            GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') AS TacGia,
            COUNT(DISTINCT bs.MaBS) AS CoSan
        FROM dau_sach ds
        LEFT JOIN viet_sach vs ON ds.MaDS = vs.MaDS
        LEFT JOIN tac_gia tg ON vs.MaTG = tg.MaTG
        LEFT JOIN ban_sach bs ON ds.MaDS = bs.MaDS AND bs.TrangThai = 'CoSan'
        WHERE 1=1
";
$params = [];

if ($keyword) {
    $sql .= " AND (ds.TenSach LIKE ? OR tg.HoTen LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

if ($maLV) {
    $sql .= " AND ds.MaLV = ?";
    $params[] = $maLV;
}

$sql .= " GROUP BY ds.MaDS ORDER BY ds.NgayNhap DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$linhVuc = getLinhVuc();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Tìm kiếm - Thư viện</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <div class="container" style="margin: 4rem auto; max-width: 1200px;">
        <form method="GET" style="max-width: 800px; margin-bottom: 2rem;">
            <div style="position: relative; display: flex; gap: 1rem;">
                <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Tìm tên sách, tác giả..." class="box">
                <select name="lv" class="box">
                    <option value="">Tất cả lĩnh vực</option>
                    <?php foreach ($linhVuc as $lv): ?>
                        <option value="<?= $lv['MaLV'] ?>" <?= $maLV == $lv['MaLV'] ? 'selected' : '' ?>>
                            <?= $lv['TenLV'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- <select name="tl" class="box">
                    <option value="">Tất cả thể loại</option>
                    <?php foreach ($theLoai as $tl): ?>
                        <option value="<?= $tl['MaTL'] ?>" <?= $maTL == $tl['MaTL'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tl['TenTL']) ?>
                        </option>
            <?php endforeach; ?>
        </select> !-->
                <button type=" submit" class="btn-primary">Tìm kiếm</button>
                <a href="search.php" class="btn-primary">Đặt lại</a>
            </div>
        </form>

        <div class="books-grid">
            <?php foreach ($books as $book): ?>
                <a href="book-detail.php?id=<?= $book['MaDS'] ?>" class="book-card">
                    <div class="book-image">
                        <img src="<?= "../assets/image/" . $book['HinhAnh'] ?: '../assets/images/book-placeholder.jpg' ?>" alt="<?= $book['TenSach'] ?>">
                    </div>
                    <div class="book-info">
                        <p class="book-title"><?= htmlspecialchars($book['TenSach']) ?></p>
                        <?php if ($book['TacGia']): ?><p style="font-size: 0.8rem; color: #64748b;"><?= $book['TacGia'] ?></p><?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($books)): ?>
            <div style="text-align: center; padding: 4rem; color: #64748b;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">📚</div>
                <h2>Không tìm thấy sách</h2>
                <p>Hãy thử từ khóa khác hoặc duyệt theo thể loại</p>
            </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>

</html>