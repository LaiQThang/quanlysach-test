<?php
require_once '../config.php';
requireRole(['NhanVienSach', 'Admin']);

$MAX_AUTHORS = 8;

$maDS = $_GET['id'] ?? '';
if (!$maDS) {
    header('Location: books.php');
    exit;
}

// Lấy thông tin đầu sách
$stmt = $pdo->prepare("
    SELECT ds.*, lv.TenLV, nxb.TenNXB,
           GROUP_CONCAT(DISTINCT tlds.MaTL) as MaTLs,
           GROUP_CONCAT(DISTINCT vs.MaTG ORDER BY vs.ThuTu) as MaTGs
    FROM DAU_SACH ds
    LEFT JOIN LINH_VUC lv ON ds.MaLV = lv.MaLV
    LEFT JOIN NHA_XUAT_BAN nxb ON ds.MaNXB = nxb.MaNXB
    LEFT JOIN THE_LOAI_DAU_SACH tlds ON ds.MaDS = tlds.MaDS
    LEFT JOIN VIET_SACH vs ON ds.MaDS = vs.MaDS
    WHERE ds.MaDS = ?
    GROUP BY ds.MaDS
");
$stmt->execute([$maDS]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$book) {
    header('Location: books.php');
    exit;
}

// Lấy danh sách bản sách
$stmt = $pdo->prepare("SELECT * FROM BAN_SACH WHERE MaDS = ? ORDER BY MaBS");
$stmt->execute([$maDS]);
$copies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách để chọn
$categories = $pdo->query("SELECT * FROM LINH_VUC")->fetchAll();
$publishers = $pdo->query("SELECT * FROM NHA_XUAT_BAN")->fetchAll();
$genres = $pdo->query("SELECT * FROM THE_LOAI")->fetchAll();
$authors = $pdo->query("SELECT * FROM TAC_GIA")->fetchAll();

// Xử lý form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_book') {
        try {
            $pdo->beginTransaction();

            // Cập nhật thông tin đầu sách
            $stmt = $pdo->prepare("
                UPDATE DAU_SACH 
                SET TenSach = ?, MaLV = ?, MaNXB = ?, HinhAnh = ?, 
                    NamXuatBan = ?, SoTrang = ?, GiaSach = ?, TomTat = ?
                WHERE MaDS = ?
            ");

            $stmt->execute([
                $_POST['tensach'],
                $_POST['malv'],
                $_POST['manxb'] ?: null,
                $_POST['hinhanh'] ?: null,
                $_POST['namxb'] ?: null,
                $_POST['sotrang'] ?: null,
                $_POST['giasach'] ?: null,
                $_POST['tomtat'] ?: null,
                $maDS
            ]);

            // Xóa thể loại cũ và thêm mới
            $stmt = $pdo->prepare("DELETE FROM THE_LOAI_DAU_SACH WHERE MaDS = ?");
            $stmt->execute([$maDS]);

            if (!empty($_POST['theloai'])) {
                foreach ($_POST['theloai'] as $maTL) {
                    $stmt = $pdo->prepare("INSERT INTO THE_LOAI_DAU_SACH (MaTL, MaDS) VALUES (?, ?)");
                    $stmt->execute([$maTL, $maDS]);
                }
            }

            // Xóa tác giả cũ và thêm mới
            $stmt = $pdo->prepare("DELETE FROM VIET_SACH WHERE MaDS = ?");
            $stmt->execute([$maDS]);

            if (!empty($_POST['tacgia'])) {
                foreach ($_POST['tacgia'] as $index => $maTG) {
                    $thuTu = $index + 1;
                    $stmt = $pdo->prepare("INSERT INTO VIET_SACH (MaTG, MaDS, ThuTu) VALUES (?, ?, ?)");
                    $stmt->execute([$maTG, $maDS, $thuTu]);
                }
            }

            $pdo->commit();
            $_SESSION['success'] = "Cập nhật sách thành công!";
            header("Location: book-edit.php?id=$maDS");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Lỗi: " . $e->getMessage();
        }

    } elseif ($action === 'add_copies') {
        // Thêm bản sách mới
        $soSach = $_POST['sosach_moi'] ?? 1;

        // Tìm số bản sách hiện tại
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM BAN_SACH WHERE MaDS = ?");
        $stmt->execute([$maDS]);
        $currentCount = $stmt->fetchColumn();

        try {
            $pdo->beginTransaction();

            for ($i = 1; $i <= $soSach; $i++) {
                $newNum = $currentCount + $i;
                $maBS = $maDS . '-' . str_pad($newNum, 3, '0', STR_PAD_LEFT);
                $stmt = $pdo->prepare("INSERT INTO BAN_SACH (MaBS, MaDS, TinhTrang, TrangThai) 
                                      VALUES (?, ?, 'Moi', 'CoSan')");
                $stmt->execute([$maBS, $maDS]);
            }

            $pdo->commit();
            $_SESSION['success'] = "Đã thêm $soSach bản sách mới!";
            header("Location: book-edit.php?id=$maDS");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Lỗi: " . $e->getMessage();
        }

    } elseif ($action === 'delete_copy') {
        // Xóa bản sách (chỉ xóa nếu không đang mượn)
        $maBS = $_POST['mabs'] ?? '';

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM CHI_TIET_MUON_TRA 
                               WHERE MaBS = ? AND NgayTraThucTe IS NULL");
        $stmt->execute([$maBS]);
        $isBorrowed = $stmt->fetchColumn();

        if ($isBorrowed > 0) {
            $_SESSION['error'] = "Không thể xóa bản sách đang được mượn!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM BAN_SACH WHERE MaBS = ?");
            $stmt->execute([$maBS]);
            $_SESSION['success'] = "Đã xóa bản sách $maBS!";
        }

        header("Location: book-edit.php?id=$maDS");
        exit;
    }
}

// Lấy thông báo
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Chuyển đổi string thành array cho thể loại và tác giả
$selectedGenres = $book['MaTLs'] ? explode(',', $book['MaTLs']) : [];
$selectedAuthors = $book['MaTGs'] ? explode(',', $book['MaTGs']) : [];
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Sửa đầu sách: <?= htmlspecialchars($book['TenSach'] ?? '') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        :root {
            --primary: #2563eb;
            --secondary: #64748b;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --light: #f8fafc;
            --dark: #1e293b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark);
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1.5rem;
        }

        .header {
            background: white;
            padding: 1.25rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 1.25rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            text-decoration: none;
            font-size: 0.875rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-outline {
            background: white;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }

        .alert {
            padding: 0.875rem 1.25rem;
            border-radius: 6px;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 3px solid var(--success);
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 3px solid var(--danger);
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .card-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h2 {
            font-size: 1.125rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-body {
            padding: 1.25rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.375rem;
            font-weight: 600;
            color: var(--secondary);
            font-size: 0.875rem;
        }

        .form-control {
            width: 100%;
            padding: 0.625rem 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-size: 0.875rem;
            transition: all 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 0.5rem;
            margin: 0.5rem 0;
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            max-height: 150px;
            overflow-y: auto;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .checkbox-item label {
            font-weight: normal;
            cursor: pointer;
            margin-bottom: 0;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .table th {
            background: #f8fafc;
            padding: 0.75rem;
            text-align: left;
            font-weight: 600;
            color: var(--secondary);
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.75rem;
            white-space: nowrap;
        }

        .table td {
            padding: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
            font-size: 0.875rem;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .copy-code {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--primary);
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-available {
            background: #d1fae5;
            color: #065f46;
        }

        .status-borrowed {
            background: #fef3c7;
            color: #92400e;
        }

        .status-lost {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-maintenance {
            background: #e0e7ff;
            color: #3730a3;
        }

        .condition-badge {
            display: inline-block;
            padding: 0.125rem 0.375rem;
            border-radius: 3px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .condition-new {
            background: #dbeafe;
            color: #1e40af;
        }

        .condition-good {
            background: #d1fae5;
            color: #065f46;
        }

        .condition-old {
            background: #fef3c7;
            color: #92400e;
        }

        .condition-bad {
            background: #fee2e2;
            color: #991b1b;
        }

        .add-copies-form {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 6px;
            margin-top: 1.5rem;
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }

        .add-copies-form .form-group {
            margin-bottom: 0;
            flex: 1;
        }

        .author-item,
        .genre-item {
            display: none;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .header {
                flex-direction: column;
                gap: 0.75rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .add-copies-form {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>

<body>
    <?php include '../includes/sidebar.php'; ?>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>
                <i class="fas fa-edit"></i>
                Sửa đầu sách: <?= htmlspecialchars($book['TenSach'] ?? '') ?>
                <span style="font-family: 'Courier New', monospace; color: var(--primary); font-size: 0.875rem;">
                    (<?= $maDS ?>)
                </span>
            </h1>
            <div>
                <a href="books.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Quay lại
                </a>
                <a href="book-copies.php?mads=<?= $maDS ?>" class="btn btn-primary" style="margin-left: 0.5rem;">
                    <i class="fas fa-eye"></i> Xem bản sách
                </a>
            </div>
        </div>

        <!-- Thông báo -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success ?? '') ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error ?? '') ?>
            </div>
        <?php endif; ?>

        <!-- Form chỉnh sửa đầu sách -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-info-circle"></i>
                    Thông tin đầu sách
                </h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_book">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tensach">Tên sách *</label>
                            <input type="text" id="tensach" name="tensach" class="form-control"
                                value="<?= htmlspecialchars($book['TenSach'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="malv">Lĩnh vực *</label>
                            <select id="malv" name="malv" class="form-control" required>
                                <option value="">Chọn lĩnh vực</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['MaLV'] ?>" <?= $book['MaLV'] == $cat['MaLV'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['TenLV'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="manxb">Nhà xuất bản</label>
                            <select id="manxb" name="manxb" class="form-control">
                                <option value="">Chọn nhà xuất bản</option>
                                <?php foreach ($publishers as $pub): ?>
                                    <option value="<?= $pub['MaNXB'] ?>" <?= $book['MaNXB'] == $pub['MaNXB'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pub['TenNXB'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="namxb">Năm xuất bản</label>
                            <input type="number" id="namxb" name="namxb" class="form-control"
                                value="<?= $book['NamXuatBan'] ?>" min="1900" max="<?= date('Y') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="sotrang">Số trang</label>
                            <input type="number" id="sotrang" name="sotrang" class="form-control"
                                value="<?= $book['SoTrang'] ?>" min="1">
                        </div>

                        <div class="form-group">
                            <label for="giasach">Giá sách (VNĐ)</label>
                            <input type="number" id="giasach" name="giasach" class="form-control"
                                value="<?= $book['GiaSach'] ?>" min="0" step="1000">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="hinhanh">URL hình ảnh</label>
                        <input type="url" id="hinhanh" name="hinhanh" class="form-control"
                            value="<?= htmlspecialchars($book['HinhAnh'] ?? '') ?>"
                            placeholder="https://example.com/image.jpg">
                    </div>

                    <div class="form-group">
                        <label>Thể loại (có thể chọn nhiều)</label>
                        <div style="display: flex; gap: 0.5rem; margin-bottom: 0.5rem;">
                            <input type="text" id="genreSearch" class="form-control" placeholder="Tìm kiếm thể loại..."
                                onkeyup="filterGenres()">
                            <button type="button" class="btn btn-success" onclick="quickAddGenre()"
                                title="Thêm thể loại mới nhanh">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div class="checkbox-group" id="genreCheckboxGroup">
                            <?php foreach ($genres as $genre): ?>
                                <div class="checkbox-item genre-item"
                                    data-name="<?= strtolower(htmlspecialchars($genre['TenTL'] ?? '')) ?>">
                                    <input type="checkbox" name="theloai[]" value="<?= $genre['MaTL'] ?>"
                                        id="tl_<?= $genre['MaTL'] ?>" <?= in_array($genre['MaTL'], $selectedGenres) ? 'checked' : '' ?>>
                                    <label
                                        for="tl_<?= $genre['MaTL'] ?>"><?= htmlspecialchars($genre['TenTL'] ?? '') ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <small
                            style="color: var(--secondary); font-size: 0.75rem; margin-top: 0.25rem; display: block;">
                            <span id="genreCount">Hiển thị <?= min(count($genres), 10) ?></span> / <?= count($genres) ?>
                            thể loại
                        </small>
                    </div>

                    <div class="form-group">
                        <label>Tác giả (có thể chọn nhiều)</label>
                        <input type="text" id="authorSearch" class="form-control" placeholder="Tìm kiếm tác giả..."
                            style="margin-bottom: 0.5rem;" onkeyup="filterAuthors()">
                        <div class="checkbox-group" id="authorCheckboxGroup">
                            <?php foreach ($authors as $index => $author): ?>
                                <?php if ($index >= $MAX_AUTHORS)
                                    break; ?>
                                <div class="checkbox-item author-item"
                                    data-name="<?= strtolower(htmlspecialchars($author['HoTen'] ?? '')) ?>">
                                    <input type="checkbox" name="tacgia[]" value="<?= $author['MaTG'] ?>"
                                        id="tg_<?= $author['MaTG'] ?>" <?= in_array($author['MaTG'], $selectedAuthors) ? 'checked' : '' ?>>
                                    <label
                                        for="tg_<?= $author['MaTG'] ?>"><?= htmlspecialchars($author['HoTen'] ?? '') ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <small
                            style="color: var(--secondary); font-size: 0.75rem; margin-top: 0.25rem; display: block;">
                            <span id="authorCount">Hiển thị
                                <?= min(count($authors), $MAX_AUTHORS) ?>
                            </span> /
                            <?= count($authors) ?> tác giả
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="tomtat">Tóm tắt</label>
                        <textarea id="tomtat" name="tomtat" class="form-control"
                            rows="4"><?= htmlspecialchars($book['TomTat'] ?? '') ?></textarea>
                    </div>

                    <div style="display: flex; gap: 0.75rem; margin-top: 1.5rem;">
                        <a href="books.php" class="btn btn-outline" style="flex: 1;">
                            Hủy
                        </a>
                        <button type="submit" class="btn btn-primary" style="flex: 1;">
                            <i class="fas fa-save"></i>
                            Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Quản lý bản sách -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-book"></i>
                    Quản lý bản sách (<?= count($copies) ?> bản)
                </h2>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã bản sách</th>
                            <th>Tình trạng</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($copies)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 1.5rem; color: var(--secondary);">
                                    <i class="fas fa-book"
                                        style="font-size: 1.5rem; margin-bottom: 0.5rem; color: #e2e8f0;"></i>
                                    <div>Chưa có bản sách nào</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($copies as $copy): ?>
                                <tr>
                                    <td class="copy-code"><?= $copy['MaBS'] ?></td>
                                    <td>
                                        <?php
                                        $conditionClass = match ($copy['TinhTrang']) {
                                            'Moi' => 'condition-new',
                                            'Tot' => 'condition-good',
                                            'Cu' => 'condition-old',
                                            'Hong' => 'condition-bad',
                                            default => 'condition-good'
                                        };
                                        ?>
                                        <span class="condition-badge <?= $conditionClass ?>">
                                            <?= $copy['TinhTrang'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = match ($copy['TrangThai']) {
                                            'CoSan' => 'status-available',
                                            'DangMuon' => 'status-borrowed',
                                            'Mat' => 'status-lost',
                                            'BaoTri' => 'status-maintenance',
                                            default => 'status-available'
                                        };
                                        ?>
                                        <span class="status-badge <?= $statusClass ?>">
                                            <?= match ($copy['TrangThai']) {
                                                'CoSan' => 'Có sẵn',
                                                'DangMuon' => 'Đang mượn',
                                                'Mat' => 'Đã mất',
                                                'BaoTri' => 'Bảo trì',
                                                default => $copy['TrangThai']
                                            } ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($copy['TrangThai'] !== 'DangMuon'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_copy">
                                                <input type="hidden" name="mabs" value="<?= $copy['MaBS'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Xóa bản sách này?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--secondary); font-size: 0.75rem;">
                                                Đang mượn
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- Form thêm bản sách mới -->
                <div class="add-copies-form">
                    <div class="form-group">
                        <label for="sosach_moi">Thêm bản sách mới</label>
                        <input type="number" id="sosach_moi" name="sosach_moi" class="form-control" min="1" max="20"
                            value="1">
                    </div>
                    <form method="POST" style="display: contents;">
                        <input type="hidden" name="action" value="add_copies">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus"></i>
                            Thêm bản sách
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
        const MAX_AUTHORS = <?= $MAX_AUTHORS ?>;

        function filterAuthors() {
            const searchInput = document.getElementById('authorSearch');
            const searchTerm = searchInput.value.toLowerCase();
            const authorItems = document.querySelectorAll('.author-item');
            const maxDisplay = MAX_AUTHORS;
            let visibleCount = 0;
            let totalMatches = 0;

            authorItems.forEach(item => {
                const authorName = item.getAttribute('data-name');
                const matches = authorName.includes(searchTerm);
                const isChecked = item.querySelector('input').checked;

                if (matches || isChecked) {
                    totalMatches++;
                    if (visibleCount < maxDisplay || isChecked) {
                        item.style.display = 'flex';
                        if (!isChecked) visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                } else {
                    item.style.display = 'none';
                }
            });

            const countElement = document.getElementById('authorCount').parentElement;
            if (totalMatches > maxDisplay) {
                countElement.innerHTML =
                    `<span id="authorCount">Hiển thị ${visibleCount}</span> / ${totalMatches} kết quả (tối đa ${maxDisplay})`;
            } else {
                countElement.innerHTML =
                    `<span id="authorCount">Hiển thị ${visibleCount}</span> / <?= count($authors) ?> tác giả`;
            }
        }

        // Filter genres function
        function filterGenres() {
            const searchInput = document.getElementById('genreSearch');
            const searchTerm = searchInput.value.toLowerCase();
            const genreItems = document.querySelectorAll('.genre-item');
            const maxDisplay = 10;
            let visibleCount = 0;
            let totalMatches = 0;

            genreItems.forEach(item => {
                const genreName = item.getAttribute('data-name');
                const matches = genreName.includes(searchTerm);
                const isChecked = item.querySelector('input').checked;

                if (matches || isChecked) {
                    totalMatches++;
                    if (visibleCount < maxDisplay || isChecked) {
                        item.style.display = 'flex';
                        if (!isChecked) visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                } else {
                    item.style.display = 'none';
                }
            });

            const countElement = document.getElementById('genreCount').parentElement;
            if (totalMatches > maxDisplay) {
                countElement.innerHTML = `<span id="genreCount">Hiển thị ${visibleCount}</span> / ${totalMatches} kết quả (tối đa 10)`;
            } else {
                countElement.innerHTML = `<span id="genreCount">Hiển thị ${visibleCount}</span> / <?= count($genres) ?> thể loại`;
            }
        }

        async function quickAddGenre() {
            const searchInput = document.getElementById('genreSearch');
            const tentl = searchInput.value.trim();

            if (!tentl) {
                alert("Vui lòng nhập tên thể loại vào ô tìm kiếm để thêm nhanh!");
                searchInput.focus();
                return;
            }

            if (!confirm(`Bạn có muốn thêm nhanh thể loại "${tentl}"?`)) return;

            const formData = new FormData();
            formData.append('action', 'add_genre');
            formData.append('tentl', tentl);

            try {
                const response = await fetch('ajax_actions.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    const newGenre = result.data;
                    const container = document.getElementById('genreCheckboxGroup');

                    const div = document.createElement('div');
                    div.className = 'checkbox-item genre-item';
                    div.style.display = 'flex';
                    div.setAttribute('data-name', newGenre.TenTL.toLowerCase());

                    div.innerHTML = `
                        <input type="checkbox" name="theloai[]" value="${newGenre.MaTL}" id="tl_${newGenre.MaTL}" checked>
                        <label for="tl_${newGenre.MaTL}">${newGenre.TenTL}</label>
                    `;

                    container.prepend(div);
                    searchInput.value = '';
                    filterGenres();
                    alert("Đã thêm thể loại mới thành công!");
                } else {
                    alert("Lỗi: " + result.message);
                }
            } catch (error) {
                alert("Đã có lỗi xảy ra khi kết nối server.");
                console.error(error);
            }
        }

        // Initialize display
        function initAuthorDisplay() {
            const authorItems = document.querySelectorAll('.author-item');
            let shownCount = 0;
            authorItems.forEach((item) => {
                const isChecked = item.querySelector('input').checked;
                if (isChecked || shownCount < <?= $MAX_AUTHORS ?>) {
                    item.style.display = 'flex';
                    if (!isChecked) shownCount++;
                } else {
                    item.style.display = 'none';
                }
            });
        }

        function initGenreDisplay() {
            const genreItems = document.querySelectorAll('.genre-item');
            let shownCount = 0;
            genreItems.forEach((item) => {
                const isChecked = item.querySelector('input').checked;
                if (isChecked || shownCount < 10) {
                    item.style.display = 'flex';
                    if (!isChecked) shownCount++;
                } else {
                    item.style.display = 'none';
                }
            });
        }

        window.addEventListener('DOMContentLoaded', function () {
            initAuthorDisplay();
            initGenreDisplay();
        });
    </script>
</body>

</html>