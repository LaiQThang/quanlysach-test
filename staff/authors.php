<?php
require_once '../config.php';
requireRole(['NhanVienSach', 'Admin']);

// Xử lý tìm kiếm
$search = $_GET['search'] ?? '';

// Xây dựng query
$query = "SELECT tg.*, 
                 COUNT(DISTINCT vs.MaDS) as SoSach
          FROM TAC_GIA tg
          LEFT JOIN VIET_SACH vs ON tg.MaTG = vs.MaTG";

$where = [];
$params = [];

if ($search) {
    $where[] = "(tg.HoTen LIKE ? OR tg.MaTG LIKE ? OR tg.NoiLamViec LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

$query .= " GROUP BY tg.MaTG ORDER BY tg.MaTG DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$authors = $stmt->fetchAll();

// Xử lý thêm tác giả mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    try {
        // Tạo mã tác giả
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(MaTG, 3) AS UNSIGNED)), 0) + 1 FROM TAC_GIA");
        $stmt->execute();
        $nextNum = $stmt->fetchColumn();
        $maTG = 'TG' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        // Thêm tác giả
        $stmt = $pdo->prepare("INSERT INTO TAC_GIA (MaTG, HoTen, NoiLamViec) VALUES (?, ?, ?)");
        $stmt->execute([
            $maTG,
            $_POST['hoten'],
            $_POST['noilamviec'] ?: null
        ]);

        $_SESSION['success'] = "Thêm tác giả thành công! Mã tác giả: $maTG";
        header("Location: authors.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Lỗi: " . $e->getMessage();
    }
}

// Xử lý cập nhật tác giả
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    try {
        $stmt = $pdo->prepare("UPDATE TAC_GIA SET HoTen = ?, NoiLamViec = ? WHERE MaTG = ?");
        $stmt->execute([
            $_POST['hoten'],
            $_POST['noilamviec'] ?: null,
            $_POST['matg']
        ]);

        $_SESSION['success'] = "Cập nhật tác giả thành công!";
        header("Location: authors.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Lỗi: " . $e->getMessage();
    }
}

// Xử lý xóa tác giả
if (isset($_GET['delete'])) {
    $maTG = $_GET['delete'];

    try {
        // Kiểm tra xem tác giả có sách không
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM VIET_SACH WHERE MaTG = ?");
        $stmt->execute([$maTG]);
        $bookCount = $stmt->fetchColumn();

        if ($bookCount > 0) {
            $_SESSION['error'] = "Không thể xóa tác giả này vì đã có $bookCount sách liên quan!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM TAC_GIA WHERE MaTG = ?");
            $stmt->execute([$maTG]);
            $_SESSION['success'] = "Đã xóa tác giả thành công!";
        }

    } catch (Exception $e) {
        $_SESSION['error'] = "Lỗi: " . $e->getMessage();
    }

    header("Location: authors.php");
    exit;
}

// Lấy thông tin tác giả để sửa
$editAuthor = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM TAC_GIA WHERE MaTG = ?");
    $stmt->execute([$_GET['edit']]);
    $editAuthor = $stmt->fetch();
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
    <title>Quản lý tác giả</title>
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

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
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
            grid-template-columns: 1fr auto;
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
            vertical-align: middle;
            font-size: 0.875rem;
        }

        .table tr:hover {
            background: #f8fafc;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .author-code {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--primary);
            font-size: 0.875rem;
        }

        .author-name {
            font-weight: 500;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .author-meta {
            font-size: 0.75rem;
            color: var(--secondary);
        }

        .stats-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            background: #dbeafe;
            color: #1e40af;
        }

        .action-buttons-cell {
            display: flex;
            gap: 0.375rem;
            flex-wrap: nowrap;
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
            max-width: 600px;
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

        .modal-header h3 {
            font-size: 1.125rem;
            color: var(--dark);
        }

        .modal-body {
            padding: 1.25rem;
        }

        .modal-footer {
            padding: 1.25rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.25rem;
            color: var(--secondary);
            cursor: pointer;
            padding: 0.25rem;
        }

        .close-btn:hover {
            color: var(--dark);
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
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-content">
            <div class="header">
                <h1>
                    <i class="fas fa-user-edit"></i>
                    Quản lý tác giả
                </h1>
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i>
                        Thêm tác giả mới
                    </button>
                    <a href="books.php" class="btn btn-outline">
                        <i class="fas fa-book"></i>
                        Quản lý sách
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

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label for="search">Tìm kiếm</label>
                        <input type="text" id="search" name="search" class="form-control"
                            placeholder="Tên tác giả, mã tác giả, nơi làm việc..."
                            value="<?= htmlspecialchars($search ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            Tìm kiếm
                        </button>
                    </div>
                </form>
            </div>

            <!-- Authors Table -->
            <div class="table-container">
                <div class="table-header">
                    <h2>
                        <i class="fas fa-list"></i>
                        Danh sách tác giả (
                        <?= count($authors) ?>)
                    </h2>
                </div>

                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã tác giả</th>
                                <th>Họ tên</th>
                                <th>Nơi làm việc</th>
                                <th>Số sách</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($authors)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 2rem; color: var(--secondary);">
                                        <i class="fas fa-user-slash"
                                            style="font-size: 2rem; margin-bottom: 0.5rem; color: #e2e8f0;"></i>
                                        <div>Không tìm thấy tác giả</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($authors as $author): ?>
                                    <tr>
                                        <td>
                                            <div class="author-code">
                                                <?= htmlspecialchars($author['MaTG'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="author-name">
                                                <?= htmlspecialchars($author['HoTen'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($author['NoiLamViec']): ?>
                                                <div class="author-meta">
                                                    <?= htmlspecialchars($author['NoiLamViec'] ?? '') ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color: var(--secondary); font-size: 0.75rem;">Chưa cập nhật</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="stats-badge">
                                                <i class="fas fa-book"></i>
                                                <?= $author['SoSach'] ?> sách
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons-cell">
                                                <a href="?edit=<?= $author['MaTG'] ?>" class="btn btn-primary btn-sm"
                                                    title="Sửa">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete=<?= $author['MaTG'] ?>" class="btn btn-danger btn-sm"
                                                    title="Xóa"
                                                    onclick="return confirm('Bạn có chắc chắn muốn xóa tác giả <?= htmlspecialchars($author['HoTen'] ?? '') ?>?')">
                                                    <i class="fas fa-trash"></i>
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
    </div>

    <!-- Modal Thêm tác giả -->
    <div id="addModal" class="modal <?= !$editAuthor ? '' : '' ?>">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> Thêm tác giả mới</h3>
                <button class="close-btn" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="hoten">Họ tên <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="hoten" name="hoten" class="form-control" required
                            placeholder="Nhập họ tên tác giả">
                    </div>

                    <div class="form-group">
                        <label for="noilamviec">Nơi làm việc</label>
                        <input type="text" id="noilamviec" name="noilamviec" class="form-control"
                            placeholder="Nhập nơi làm việc (tùy chọn)">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeAddModal()">Hủy</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Lưu tác giả
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Sửa tác giả -->
    <div id="editModal" class="modal <?= $editAuthor ? 'active' : '' ?>">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Sửa thông tin tác giả</h3>
                <button class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="matg" value="<?= $editAuthor['MaTG'] ?? '' ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Mã tác giả</label>
                        <input type="text" class="form-control"
                            value="<?= htmlspecialchars($editAuthor['MaTG'] ?? '') ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="edit_hoten">Họ tên <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="edit_hoten" name="hoten" class="form-control" required
                            value="<?= htmlspecialchars($editAuthor['HoTen'] ?? '') ?>"
                            placeholder="Nhập họ tên tác giả">
                    </div>

                    <div class="form-group">
                        <label for="edit_noilamviec">Nơi làm việc</label>
                        <input type="text" id="edit_noilamviec" name="noilamviec" class="form-control"
                            value="<?= htmlspecialchars($editAuthor['NoiLamViec'] ?? '') ?>"
                            placeholder="Nhập nơi làm việc (tùy chọn)">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeEditModal()">Hủy</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i>
                        Cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function closeEditModal() {
            window.location.href = 'authors.php';
        }

        // Close modal when clicking outside
        window.onclick = function (event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');

            if (event.target === addModal) {
                closeAddModal();
            }
            if (event.target === editModal) {
                closeEditModal();
            }
        }
    </script>
</body>

</html>