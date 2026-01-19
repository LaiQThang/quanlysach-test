<?php
require_once '../config.php';
requireRole(['NhanVienSach', 'Admin']);

//Constant

$MAX_AUTHORS = 8;

// Lấy danh sách để lọc
$categories = $pdo->query("SELECT * FROM LINH_VUC")->fetchAll();
$publishers = $pdo->query("SELECT * FROM NHA_XUAT_BAN")->fetchAll();
$genres = $pdo->query("SELECT * FROM THE_LOAI")->fetchAll();
$authors = $pdo->query("SELECT * FROM TAC_GIA")->fetchAll();

// Xử lý tìm kiếm và lọc
$search = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$publisherFilter = $_GET['publisher'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Xây dựng query
$query = "SELECT ds.*, lv.TenLV, nxb.TenNXB, 
                 COUNT(bs.MaBS) as SoBanSach,
                 COUNT(CASE WHEN bs.TrangThai = 'CoSan' THEN 1 END) as SoBanCoSan,
                 GROUP_CONCAT(DISTINCT tl.TenTL SEPARATOR ', ') as TheLoai,
                 GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') as TacGia
          FROM DAU_SACH ds 
          LEFT JOIN LINH_VUC lv ON ds.MaLV = lv.MaLV 
          LEFT JOIN NHA_XUAT_BAN nxb ON ds.MaNXB = nxb.MaNXB 
          LEFT JOIN BAN_SACH bs ON ds.MaDS = bs.MaDS
          LEFT JOIN THE_LOAI_DAU_SACH tlds ON ds.MaDS = tlds.MaDS
          LEFT JOIN THE_LOAI tl ON tlds.MaTL = tl.MaTL
          LEFT JOIN VIET_SACH vs ON ds.MaDS = vs.MaDS
          LEFT JOIN TAC_GIA tg ON vs.MaTG = tg.MaTG";

$where = [];
$params = [];

if ($search) {
    $where[] = "(ds.TenSach LIKE ? OR ds.MaDS LIKE ? OR ds.TomTat LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($categoryFilter) {
    $where[] = "ds.MaLV = ?";
    $params[] = $categoryFilter;
}

if ($publisherFilter) {
    $where[] = "ds.MaNXB = ?";
    $params[] = $publisherFilter;
}

if ($statusFilter) {
    $where[] = "ds.TrangThai = ?";
    $params[] = $statusFilter;
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

$query .= " GROUP BY ds.MaDS ORDER BY ds.NgayNhap DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Xử lý thêm sách mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    try {
        $pdo->beginTransaction();

        $maLV = $_POST['malv'];

        // Tạo mã đầu sách
        $prefix = substr($maLV, 0, 3) . 'S';
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(MaDS, 5) AS UNSIGNED)), 0) + 1 
                               FROM DAU_SACH WHERE MaDS LIKE ?");
        $stmt->execute(["$prefix%"]);
        $nextNum = $stmt->fetchColumn();
        $maDS = $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

        // Thêm đầu sách
        $stmt = $pdo->prepare("INSERT INTO DAU_SACH (MaDS, TenSach, MaLV, MaNXB, HinhAnh, NamXuatBan, 
                                                    SoTrang, GiaSach, TomTat, NgayNhap, TrangThai) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 'HoatDong')");

        $stmt->execute([
            $maDS,
            $_POST['tensach'],
            $maLV,
            $_POST['manxb'] ?: null,
            $_POST['hinhanh'] ?: null,
            $_POST['namxb'] ?: null,
            $_POST['sotrang'] ?: null,
            $_POST['giasach'] ?: null,
            $_POST['tomtat'] ?: null
        ]);

        // Tạo bản sách
        $soSach = $_POST['sosach'] ?? 1;
        for ($i = 1; $i <= $soSach; $i++) {
            $maBS = $maDS . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("INSERT INTO BAN_SACH (MaBS, MaDS, TinhTrang, TrangThai) 
                                  VALUES (?, ?, 'Moi', 'CoSan')");
            $stmt->execute([$maBS, $maDS]);
        }

        // Thêm thể loại (nhiều thể loại)
        if (!empty($_POST['theloai'])) {
            foreach ($_POST['theloai'] as $maTL) {
                $stmt = $pdo->prepare("INSERT INTO THE_LOAI_DAU_SACH (MaTL, MaDS) VALUES (?, ?)");
                $stmt->execute([$maTL, $maDS]);
            }
        }

        // Thêm tác giả (nhiều tác giả)
        if (!empty($_POST['tacgia'])) {
            foreach ($_POST['tacgia'] as $index => $maTG) {
                $thuTu = $index + 1;
                $stmt = $pdo->prepare("INSERT INTO VIET_SACH (MaTG, MaDS, ThuTu) VALUES (?, ?, ?)");
                $stmt->execute([$maTG, $maDS, $thuTu]);
            }
        }

        $pdo->commit();
        $_SESSION['success'] = "Thêm sách thành công! Mã sách: $maDS";
        header("Location: books.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Lỗi: " . $e->getMessage();
    }
}

// Xử lý thay đổi trạng thái
if (isset($_GET['toggle_status'])) {
    $maDS = $_GET['toggle_status'];
    $stmt = $pdo->prepare("SELECT TrangThai FROM DAU_SACH WHERE MaDS = ?");
    $stmt->execute([$maDS]);
    $currentStatus = $stmt->fetchColumn();

    $newStatus = $currentStatus === 'HoatDong' ? 'NgungHoatDong' : 'HoatDong';
    $stmt = $pdo->prepare("UPDATE DAU_SACH SET TrangThai = ? WHERE MaDS = ?");
    $stmt->execute([$newStatus, $maDS]);

    $_SESSION['success'] = "Đã thay đổi trạng thái đầu sách $maDS";
    header("Location: books.php");
    exit;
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
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Quản lý đầu sách</title>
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
            max-width: 1400px;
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
            font-size: 1.5rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .header h1 i {
            color: var(--primary);
        }

        .action-buttons {
            display: flex;
            gap: 0.75rem;
        }

        .btn {
            padding: 0.625rem 1.25rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            font-size: 0.875rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.2);
        }

        .btn-outline {
            background: white;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .btn-outline:hover {
            background: #eff6ff;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }

        .filter-section {
            background: white;
            padding: 1.25rem;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
        }

        .form-group label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--secondary);
        }

        .form-control {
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

        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .table-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h2 {
            font-size: 1.125rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .table th {
            background: #f8fafc;
            padding: 0.875rem 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--secondary);
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .table td {
            padding: 0.875rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 0.875rem;
        }

        .table tr:hover {
            background: #f8fafc;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .book-code {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--primary);
            font-size: 0.875rem;
        }

        .book-title {
            font-weight: 500;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .book-meta {
            font-size: 0.75rem;
            color: var(--secondary);
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .stats-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .stats-total {
            background: #dbeafe;
            color: #1e40af;
        }

        .stats-available {
            background: #d1fae5;
            color: #065f46;
        }

        .stats-borrowed {
            background: #fef3c7;
            color: #92400e;
        }

        .action-buttons-cell {
            display: flex;
            gap: 0.375rem;
            flex-wrap: nowrap;
        }

        .author-item,
        .genre-item {
            display: none;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 10px;
            width: 100%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 1.25rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 1.25rem;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.25rem;
            color: var(--secondary);
            cursor: pointer;
            padding: 0.25rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-full {
            grid-column: span 2;
        }

        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 0.5rem;
            margin: 0.5rem 0;
            max-height: 150px;
            overflow-y: auto;
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .checkbox-item label {
            font-size: 0.875rem;
            cursor: pointer;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.375rem;
            padding: 1rem;
            border-top: 1px solid #e2e8f0;
        }

        .page-link {
            padding: 0.375rem 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            color: var(--secondary);
            text-decoration: none;
            font-size: 0.75rem;
            transition: all 0.2s;
        }

        .page-link:hover {
            background: #f1f5f9;
            color: var(--primary);
        }

        .page-link.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .author-item, .genre-item {
            display: none;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .header {
                flex-direction: column;
                gap: 0.75rem;
                align-items: stretch;
            }

            .action-buttons {
                justify-content: center;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-full {
                grid-column: span 1;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-content">
            <div class="header">
                <h1>
                    <i class="fas fa-books"></i>
                    Quản lý đầu sách
                </h1>
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i>
                        Thêm sách mới
                    </button>
                    <!-- <a href="copies.php" class="btn btn-outline">
                    <i class="fas fa-book"></i>
                    Quản lý bản sách
                </a> -->
                </div>
            </div>

            <!-- Thông báo -->
            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label for="search">Tìm kiếm</label>
                        <input type="text" id="search" name="search" class="form-control"
                            placeholder="Tên sách, mã sách..." value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <div class="form-group">
                        <label for="category">Lĩnh vực</label>
                        <select id="category" name="category" class="form-control">
                            <option value="">Tất cả</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['MaLV'] ?>" <?= $categoryFilter == $cat['MaLV'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['TenLV']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="publisher">Nhà xuất bản</label>
                        <select id="publisher" name="publisher" class="form-control">
                            <option value="">Tất cả</option>
                            <?php foreach ($publishers as $pub): ?>
                                <option value="<?= $pub['MaNXB'] ?>" <?= $publisherFilter == $pub['MaNXB'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pub['TenNXB']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Trạng thái</label>
                        <select id="status" name="status" class="form-control">
                            <option value="">Tất cả</option>
                            <option value="HoatDong" <?= $statusFilter == 'HoatDong' ? 'selected' : '' ?>>Hoạt động
                            </option>
                            <option value="NgungHoatDong" <?= $statusFilter == 'NgungHoatDong' ? 'selected' : '' ?>>Ngưng
                                hoạt động</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            Tìm kiếm
                        </button>
                    </div>
                </form>
            </div>

            <!-- Book Table -->
            <div class="table-container">
                <div class="table-header">
                    <h2>
                        <i class="fas fa-list"></i>
                        Danh sách đầu sách (<?= count($books) ?>)
                    </h2>
                </div>

                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã sách</th>
                                <th>Tên sách</th>
                                <th>Lĩnh vực</th>
                                <th>Thể loại</th>
                                <th>Tác giả</th>
                                <th>NXB</th>
                                <th>Bản sách</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($books)): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 2rem; color: var(--secondary);">
                                        <i class="fas fa-book-open"
                                            style="font-size: 2rem; margin-bottom: 0.5rem; color: #e2e8f0;"></i>
                                        <div>Không tìm thấy sách</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($books as $book): ?>
                                    <tr>
                                        <td>
                                            <div class="book-code"><?= htmlspecialchars($book['MaDS']) ?></div>
                                            <div class="book-meta"><?= date('d/m/Y', strtotime($book['NgayNhap'])) ?></div>
                                        </td>
                                        <td>
                                            <div class="book-title"><?= htmlspecialchars($book['TenSach']) ?></div>
                                            <div class="book-meta">
                                                <?= $book['NamXuatBan'] ? 'Năm: ' . $book['NamXuatBan'] : '' ?>
                                                <?= $book['SoTrang'] ? ' • ' . $book['SoTrang'] . ' trang' : '' ?>
                                            </div>
                                            <?php if ($book['GiaSach']): ?>
                                                <div class="book-meta"><?= number_format($book['GiaSach']) ?>đ</div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($book['TenLV'] ?? '') ?></td>
                                        <td>
                                            <?php if ($book['TheLoai']): ?>
                                                <div style="font-size: 0.75rem; color: var(--secondary);">
                                                    <?= htmlspecialchars($book['TheLoai'] ?? '') ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color: var(--secondary); font-size: 0.75rem;">Chưa có</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($book['TacGia']): ?>
                                                <div style="font-size: 0.75rem; color: var(--secondary);">
                                                    <?= htmlspecialchars($book['TacGia'] ?? '') ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color: var(--secondary); font-size: 0.75rem;">Chưa có</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($book['TenNXB'] ?? '') ?: 'N/A' ?></td>
                                        <td>
                                            <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                <span class="stats-badge stats-total">
                                                    <i class="fas fa-book"></i>
                                                    <?= $book['SoBanSach'] ?> tổng
                                                </span>
                                                <span class="stats-badge stats-available">
                                                    <i class="fas fa-check-circle"></i>
                                                    <?= $book['SoBanCoSan'] ?> có sẵn
                                                </span>
                                                <span class="stats-badge stats-borrowed">
                                                    <i class="fas fa-exchange-alt"></i>
                                                    <?= $book['SoBanSach'] - $book['SoBanCoSan'] ?> đang mượn
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <span
                                                class="status-badge <?= $book['TrangThai'] === 'HoatDong' ? 'status-active' : 'status-inactive' ?>">
                                                <?= $book['TrangThai'] === 'HoatDong' ? 'Hoạt động' : 'Ngưng hoạt động' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons-cell">
                                                <a href="book-copies.php?mads=<?= $book['MaDS'] ?>"
                                                    class="btn btn-outline btn-sm" title="Xem bản sách">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="book-edit.php?id=<?= $book['MaDS'] ?>" class="btn btn-primary btn-sm"
                                                    title="Sửa">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?toggle_status=<?= $book['MaDS'] ?>"
                                                    class="btn <?= $book['TrangThai'] === 'HoatDong' ? 'btn-warning' : 'btn-success' ?> btn-sm"
                                                    title="<?= $book['TrangThai'] === 'HoatDong' ? 'Ngưng hoạt động' : 'Kích hoạt' ?>"
                                                    onclick="return confirm('<?= $book['TrangThai'] === 'HoatDong' ? 'Ngưng hoạt động đầu sách này?' : 'Kích hoạt lại đầu sách này?' ?>')">
                                                    <i class="fas fa-power-off"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add Book Modal -->
        <div class="modal" id="addModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-plus-circle"></i>
                        Thêm sách mới
                    </h2>
                    <button class="close-btn" onclick="closeAddModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="addForm">
                        <input type="hidden" name="action" value="add">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="malv">Lĩnh vực *</label>
                                <select id="malv" name="malv" class="form-control" required>
                                    <option value="">Chọn lĩnh vực</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['MaLV'] ?>"><?= htmlspecialchars($cat['TenLV']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="sosach">Số bản sách *</label>
                                <input type="number" id="sosach" name="sosach" class="form-control" min="1" max="100"
                                    value="5" required>
                                <small style="color: var(--secondary); font-size: 0.75rem;">
                                    Sẽ tạo tự động mã bản sách: MÃĐẦUSÁCH-001, MÃĐẦUSÁCH-002, ...
                                </small>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="tensach">Tên sách *</label>
                                <input type="text" id="tensach" name="tensach" class="form-control"
                                    placeholder="Nhập tên sách..." required>
                            </div>

                            <div class="form-group">
                                <label for="manxb">Nhà xuất bản</label>
                                <select id="manxb" name="manxb" class="form-control">
                                    <option value="">Chọn nhà xuất bản</option>
                                    <?php foreach ($publishers as $pub): ?>
                                        <option value="<?= $pub['MaNXB'] ?>"><?= htmlspecialchars($pub['TenNXB']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="namxb">Năm xuất bản</label>
                                <input type="number" id="namxb" name="namxb" class="form-control" min="1900"
                                    max="<?= date('Y') ?>" value="<?= date('Y') ?>">
                            </div>

                            <div class="form-group">
                                <label for="sotrang">Số trang</label>
                                <input type="number" id="sotrang" name="sotrang" class="form-control" min="1">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="giasach">Giá sách (VNĐ)</label>
                                <input type="number" id="giasach" name="giasach" class="form-control" min="0"
                                    step="1000">
                            </div>

                            <div class="form-group">
                                <label for="hinhanh">URL hình ảnh</label>
                                <input type="url" id="hinhanh" name="hinhanh" class="form-control"
                                    placeholder="https://example.com/image.jpg">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="theloai">Thể loại (có thể chọn nhiều)</label>
                            <div style="display: flex; gap: 0.5rem; margin-bottom: 0.5rem;">
                                <input type="text" id="genreSearch" class="form-control"
                                    placeholder="Tìm kiếm thể loại..." onkeyup="filterGenres()">
                                <button type="button" class="btn btn-success" onclick="quickAddGenre()"
                                    title="Thêm thể loại mới nhanh">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="checkbox-group" id="genreCheckboxGroup">
                                <?php foreach ($genres as $index => $genre): ?>
                                    <div class="checkbox-item genre-item"
                                        data-name="<?= strtolower(htmlspecialchars($genre['TenTL'])) ?>">
                                        <input type="checkbox" name="theloai[]" value="<?= $genre['MaTL'] ?>"
                                            id="tl_<?= $genre['MaTL'] ?>">
                                        <label
                                            for="tl_<?= $genre['MaTL'] ?>"><?= htmlspecialchars($genre['TenTL']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small
                                style="color: var(--secondary); font-size: 0.75rem; margin-top: 0.25rem; display: block;">
                                <span id="genreCount">Hiển thị <?= min(count($genres), 10) ?></span> /
                                <?= count($genres) ?> thể loại
                            </small>
                        </div>

                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="tacgia">Tác giả (có thể chọn nhiều)</label>
                            <input type="text" id="authorSearch" class="form-control" placeholder="Tìm kiếm tác giả..."
                                style="margin-bottom: 0.5rem;" onkeyup="filterAuthors()">
                            <div class="checkbox-group" id="authorCheckboxGroup">
                                <?php foreach ($authors as $index => $author): ?>
                                    <?php if ($index >= $MAX_AUTHORS)
                                        break; ?>
                                    <div class="checkbox-item author-item"
                                        data-name="<?= strtolower(htmlspecialchars($author['HoTen'])) ?>">
                                        <input type="checkbox" name="tacgia[]" value="<?= $author['MaTG'] ?>"
                                            id="tg_<?= $author['MaTG'] ?>">
                                        <label
                                            for="tg_<?= $author['MaTG'] ?>"><?= htmlspecialchars($author['HoTen']) ?></label>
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

                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="tomtat">Tóm tắt</label>
                            <textarea id="tomtat" name="tomtat" class="form-control" rows="3"
                                placeholder="Nhập tóm tắt nội dung sách..."></textarea>
                        </div>

                        <div style="display: flex; gap: 0.75rem; margin-top: 1.5rem;">
                            <button type="button" class="btn btn-outline" onclick="closeAddModal()" style="flex: 1;">
                                Hủy
                            </button>
                            <button type="submit" class="btn btn-primary" style="flex: 1;">
                                <i class='fas fa-save'></i>
                                Lưu sách
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        // Đóng modal khi click bên ngoài
        document.getElementById('addModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeAddModal();
            }
        });

        // Tắt modal khi submit thành công
        document.getElementById('addForm').addEventListener('submit', function () {
            setTimeout(() => {
                closeAddModal();
            }, 100);
        });

        // Search focus
        document.getElementById('search')?.focus();

        const MAX_AUTHORS = <?= $MAX_AUTHORS ?>;

        // Filter authors function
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
                    `<span id="authorCount">Hiển thị ${visibleCount}</span> / ${totalMatches} kết quả (tối đa 10)`;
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
                if (isChecked || shownCount < MAX_AUTHORS) {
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
        
        if (document.readyState === "complete" || document.readyState === "interactive") {
            initAuthorDisplay();
            initGenreDisplay();
        }
    </script>
</body>

</html>