<?php
require_once '../config.php';
requireRole(['NhanVienSach', 'Admin']);

// Xử lý tìm kiếm
$search = $_GET['search'] ?? '';

// Xây dựng query
$query = "SELECT nxb.*, 
                 COUNT(DISTINCT ds.MaDS) as SoSach
          FROM NHA_XUAT_BAN nxb
          LEFT JOIN DAU_SACH ds ON nxb.MaNXB = ds.MaNXB";

$where = [];
$params = [];

if ($search) {
    $where[] = "(nxb.TenNXB LIKE ? OR nxb.MaNXB LIKE ? OR nxb.Email LIKE ? OR nxb.SoDienThoai LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

$query .= " GROUP BY nxb.MaNXB ORDER BY nxb.MaNXB DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$publishers = $stmt->fetchAll();

// Xử lý thêm NXB mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    try {
        // Tạo mã NXB
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(MaNXB, 4) AS UNSIGNED)), 0) + 1 FROM NHA_XUAT_BAN");
        $stmt->execute();
        $nextNum = $stmt->fetchColumn();
        $maNXB = 'NXB' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        // Thêm NXB
        $stmt = $pdo->prepare("INSERT INTO NHA_XUAT_BAN (MaNXB, TenNXB, DiaChi, SoDienThoai, Email) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $maNXB,
            $_POST['ten_nxb'],
            $_POST['dia_chi'] ?: null,
            $_POST['sdt'] ?: null,
            $_POST['email'] ?: null
        ]);

        $_SESSION['success'] = "Thêm nhà xuất bản thành công! Mã: $maNXB";
        header("Location: publishers.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Lỗi: " . $e->getMessage();
    }
}

// Xử lý cập nhật NXB
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    try {
        $stmt = $pdo->prepare("UPDATE NHA_XUAT_BAN SET TenNXB = ?, DiaChi = ?, SoDienThoai = ?, Email = ? WHERE MaNXB = ?");
        $stmt->execute([
            $_POST['ten_nxb'],
            $_POST['dia_chi'] ?: null,
            $_POST['sdt'] ?: null,
            $_POST['email'] ?: null,
            $_POST['manxb']
        ]);

        $_SESSION['success'] = "Cập nhật nhà xuất bản thành công!";
        header("Location: publishers.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Lỗi: " . $e->getMessage();
    }
}

// Xử lý xóa NXB
if (isset($_GET['delete'])) {
    $maNXB = $_GET['delete'];

    try {
        // Kiểm tra xem NXB có sách không
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM DAU_SACH WHERE MaNXB = ?");
        $stmt->execute([$maNXB]);
        $bookCount = $stmt->fetchColumn();

        if ($bookCount > 0) {
            $_SESSION['error'] = "Không thể xóa nhà xuất bản này vì đã có $bookCount đầu sách liên quan!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM NHA_XUAT_BAN WHERE MaNXB = ?");
            $stmt->execute([$maNXB]);
            $_SESSION['success'] = "Đã xóa nhà xuất bản thành công!";
        }

    } catch (Exception $e) {
        $_SESSION['error'] = "Lỗi: " . $e->getMessage();
    }

    header("Location: publishers.php");
    exit;
}

// Lấy thông tin NXB để sửa (nếu có request edit qua GET)
$editPublisher = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM NHA_XUAT_BAN WHERE MaNXB = ?");
    $stmt->execute([$_GET['edit']]);
    $editPublisher = $stmt->fetch();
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
    <title>Quản lý Nhà xuất bản</title>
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

        .code-display {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--primary);
            font-size: 0.875rem;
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
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-content">
            <div class="header">
                <h1>
                    <i class="fas fa-building"></i>
                    Quản lý Nhà xuất bản
                </h1>
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i>
                        Thêm NXB mới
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
                            placeholder="Tên NXB, mã NXB, email, SĐT..." value="<?= htmlspecialchars($search ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            Tìm kiếm
                        </button>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="table-container">
                <div class="table-header">
                    <h2>
                        <i class="fas fa-list"></i>
                        Danh sách Nhà xuất bản (
                        <?= count($publishers) ?>)
                    </h2>
                </div>

                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã NXB</th>
                                <th>Tên Nhà xuất bản</th>
                                <th>Địa chỉ</th>
                                <th>Liên hệ</th>
                                <th>Số sách</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($publishers)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--secondary);">
                                        <i class="fas fa-building"
                                            style="font-size: 2rem; margin-bottom: 0.5rem; color: #e2e8f0;"></i>
                                        <div>Không tìm thấy nhà xuất bản</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($publishers as $nxb): ?>
                                    <tr>
                                        <td>
                                            <div class="code-display">
                                                <?= htmlspecialchars($nxb['MaNXB'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td style="font-weight: 500;">
                                            <?= htmlspecialchars($nxb['TenNXB'] ?? '') ?>
                                        </td>
                                        <td style="font-size: 0.75rem; color: var(--secondary); max-width: 250px;">
                                            <?= htmlspecialchars($nxb['DiaChi'] ?? '---') ?>
                                        </td>
                                        <td>
                                            <div style="font-size: 0.75rem;">
                                                <div><i class="fas fa-phone" style="width: 15px;"></i>
                                                    <?= htmlspecialchars($nxb['SoDienThoai'] ?? '---') ?>
                                                </div>
                                                <div><i class="fas fa-envelope" style="width: 15px;"></i>
                                                    <?= htmlspecialchars($nxb['Email'] ?? '---') ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="stats-badge">
                                                <i class="fas fa-book"></i>
                                                <?= $nxb['SoSach'] ?> quyển
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 0.375rem;">
                                                <a href="?edit=<?= $nxb['MaNXB'] ?>" class="btn btn-primary btn-sm" title="Sửa">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete=<?= $nxb['MaNXB'] ?>" class="btn btn-danger btn-sm" title="Xóa"
                                                    onclick="return confirm('Xác nhận xóa NXB <?= htmlspecialchars($nxb['TenNXB'] ?? '') ?>?')">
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

    <!-- Modal Thêm -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> Thêm Nhà xuất bản mới</h3>
                <button class="close-btn" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label for="ten_nxb">Tên Nhà xuất bản <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="ten_nxb" name="ten_nxb" class="form-control" required
                            placeholder="Tên NXB">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label for="dia_chi">Địa chỉ</label>
                        <input type="text" id="dia_chi" name="dia_chi" class="form-control"
                            placeholder="Địa chỉ trụ sở">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label for="sdt">Số điện thoại</label>
                            <input type="text" id="sdt" name="sdt" class="form-control" placeholder="SĐT liên hệ">
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control"
                                placeholder="Email liên hệ">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeAddModal()">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu NXB</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Sửa -->
    <div id="editModal" class="modal <?= $editPublisher ? 'active' : '' ?>">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Sửa Nhà xuất bản</h3>
                <button class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="manxb" value="<?= $editPublisher['MaNXB'] ?? '' ?>">
                <div class="modal-body">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Mã Nhà xuất bản</label>
                        <input type="text" class="form-control"
                            value="<?= htmlspecialchars($editPublisher['MaNXB'] ?? '') ?>" disabled>
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label for="edit_ten">Tên Nhà xuất bản <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="edit_ten" name="ten_nxb" class="form-control" required
                            value="<?= htmlspecialchars($editPublisher['TenNXB'] ?? '') ?>">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label for="edit_dia">Địa chỉ</label>
                        <input type="text" id="edit_dia" name="dia_chi" class="form-control"
                            value="<?= htmlspecialchars($editPublisher['DiaChi'] ?? '') ?>">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label for="edit_sdt">Số điện thoại</label>
                            <input type="text" id="edit_sdt" name="sdt" class="form-control"
                                value="<?= htmlspecialchars($editPublisher['SoDienThoai'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="edit_email">Email</label>
                            <input type="email" id="edit_email" name="email" class="form-control"
                                value="<?= htmlspecialchars($editPublisher['Email'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeEditModal()">Hủy</button>
                    <button type="submit" class="btn btn-success">Cập nhật</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() { document.getElementById('addModal').classList.add('active'); }
        function closeAddModal() { document.getElementById('addModal').classList.remove('active'); }
        function closeEditModal() { window.location.href = 'publishers.php'; }

        window.onclick = function (event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (event.target === addModal) closeAddModal();
            if (event.target === editModal) closeEditModal();
        }
    </script>
</body>

</html>