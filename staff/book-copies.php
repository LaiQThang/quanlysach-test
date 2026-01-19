<?php
require_once '../config.php';
requireRole(['NhanVienSach', 'Admin']);

$maDS = $_GET['mads'] ?? '';
if (!$maDS) {
    header('Location: books.php');
    exit;
}

// Lấy thông tin đầu sách
$stmt = $pdo->prepare("
    SELECT ds.*, lv.TenLV, nxb.TenNXB
    FROM DAU_SACH ds
    LEFT JOIN LINH_VUC lv ON ds.MaLV = lv.MaLV
    LEFT JOIN NHA_XUAT_BAN nxb ON ds.MaNXB = nxb.MaNXB
    WHERE ds.MaDS = ?
");
$stmt->execute([$maDS]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$book) {
    header('Location: books.php');
    exit;
}

// Lấy danh sách bản sách với thông tin mượn trả
$stmt = $pdo->prepare("
    SELECT bs.*, 
           pm.MaPM,
           dg.HoTen as DocGia,
           ctm.NgayHenTra,
           ctm.NgayTraThucTe,
           CASE 
               WHEN ctm.NgayTraThucTe IS NOT NULL THEN 'Đã trả'
               WHEN ctm.NgayHenTra < CURDATE() THEN 'Quá hạn'
               WHEN ctm.MaBS IS NOT NULL THEN 'Đang mượn'
               ELSE 'Có sẵn'
           END as TrangThaiMuon
    FROM BAN_SACH bs
    LEFT JOIN CHI_TIET_MUON_TRA ctm ON bs.MaBS = ctm.MaBS AND ctm.NgayTraThucTe IS NULL
    LEFT JOIN PHIEU_MUON pm ON ctm.MaPM = pm.MaPM
    LEFT JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
    LEFT JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
    WHERE bs.MaDS = ?
    ORDER BY bs.MaBS
");
$stmt->execute([$maDS]);
$copies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Xử lý cập nhật bản sách
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_copy') {
        $maBS = $_POST['mabs'];
        $tinhTrang = $_POST['tinhtrang'];
        $trangThai = $_POST['trangthai'];
        
        $stmt = $pdo->prepare("UPDATE BAN_SACH SET TinhTrang = ?, TrangThai = ? WHERE MaBS = ?");
        $stmt->execute([$tinhTrang, $trangThai, $maBS]);
        
        $_SESSION['success'] = "Cập nhật bản sách thành công!";
        header("Location: book-copies.php?mads=$maDS");
        exit;
    }
}

// Lấy thông báo
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bản sách: <?= htmlspecialchars($book['TenSach']) ?></title>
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
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }
        
        .header h1 {
            font-size: 1.25rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .book-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
            font-size: 0.875rem;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .info-label {
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.75rem;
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
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            overflow: hidden;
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
        
        .table {
            width: 100%;
            border-collapse: collapse;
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
        
        .status-overdue {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .status-returned {
            background: #dbeafe;
            color: #1e40af;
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
        
        .form-control {
            padding: 0.375rem 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            font-size: 0.75rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .card-body {
                padding: 1rem;
            }
            
            .table {
                display: block;
                overflow-x: auto;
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
                <i class="fas fa-book"></i>
                Bản sách của: <?= htmlspecialchars($book['TenSach']) ?>
            </h1>
            <div class="book-info">
                <div class="info-item">
                    <span class="info-label">Mã sách:</span>
                    <span style="font-family: 'Courier New', monospace; font-weight: 600;"><?= $maDS ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Lĩnh vực:</span>
                    <span><?= htmlspecialchars($book['TenLV']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">NXB:</span>
                    <span><?= htmlspecialchars($book['TenNXB'] ?? 'N/A') ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Tổng số bản:</span>
                    <span><?= count($copies) ?> bản</span>
                </div>
            </div>
            <div style="margin-top: 1rem;">
                <a href="books.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Quay lại
                </a>
                <a href="book-edit.php?id=<?= $maDS ?>" class="btn btn-primary" style="margin-left: 0.5rem;">
                    <i class="fas fa-edit"></i> Sửa đầu sách
                </a>
            </div>
        </div>
        
        <!-- Thông báo -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <!-- Bảng bản sách -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-list"></i>
                    Danh sách bản sách (<?= count($copies) ?>)
                </h2>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã bản sách</th>
                            <th>Tình trạng</th>
                            <th>Trạng thái mượn</th>
                            <th>Người mượn</th>
                            <th>Hạn trả</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($copies)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 1.5rem; color: var(--secondary);">
                                    <i class="fas fa-book" style="font-size: 1.5rem; margin-bottom: 0.5rem; color: #e2e8f0;"></i>
                                    <div>Chưa có bản sách nào</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($copies as $copy): ?>
                                <tr>
                                    <td class="copy-code"><?= $copy['MaBS'] ?></td>
                                    <td>
                                        <?php 
                                        $conditionClass = match($copy['TinhTrang']) {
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
                                        $statusClass = match($copy['TrangThaiMuon']) {
                                            'Có sẵn' => 'status-available',
                                            'Đang mượn' => 'status-borrowed',
                                            'Quá hạn' => 'status-overdue',
                                            'Đã trả' => 'status-returned',
                                            default => 'status-available'
                                        };
                                        ?>
                                        <span class="status-badge <?= $statusClass ?>">
                                            <?= $copy['TrangThaiMuon'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($copy['DocGia']): ?>
                                            <?= htmlspecialchars($copy['DocGia']) ?>
                                            <div style="font-size: 0.75rem; color: var(--secondary);">
                                                Phiếu: <?= $copy['MaPM'] ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--secondary);">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($copy['NgayHenTra']): ?>
                                            <?= date('d/m/Y', strtotime($copy['NgayHenTra'])) ?>
                                            <?php if ($copy['NgayTraThucTe']): ?>
                                                <div style="font-size: 0.75rem; color: var(--success);">
                                                    Đã trả: <?= date('d/m/Y', strtotime($copy['NgayTraThucTe'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: var(--secondary);">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button onclick="editCopy('<?= $copy['MaBS'] ?>', '<?= $copy['TinhTrang'] ?>', '<?= $copy['TrangThai'] ?>')" 
                                                class="btn btn-outline btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal chỉnh sửa bản sách -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 10px; padding: 1.5rem; width: 400px; max-width: 90%;">
            <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-edit"></i>
                Chỉnh sửa bản sách
            </h3>
            
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="update_copy">
                <input type="hidden" name="mabs" id="editMaBS">
                
                <div style="margin-bottom: 1rem;">
                    <div style="font-size: 0.875rem; font-weight: 600; color: var(--secondary); margin-bottom: 0.375rem;">
                        Mã bản sách
                    </div>
                    <div id="editCopyCode" style="font-family: 'Courier New', monospace; font-weight: 600; color: var(--primary);"></div>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.875rem; font-weight: 600; color: var(--secondary); margin-bottom: 0.375rem;">
                        Tình trạng
                    </label>
                    <select name="tinhtrang" class="form-control" style="width: 100%;" id="editTinhTrang">
                        <option value="Moi">Mới</option>
                        <option value="Tot">Tốt</option>
                        <option value="Cu">Cũ</option>
                        <option value="Hong">Hỏng</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.875rem; font-weight: 600; color: var(--secondary); margin-bottom: 0.375rem;">
                        Trạng thái
                    </label>
                    <select name="trangthai" class="form-control" style="width: 100%;" id="editTrangThai">
                        <option value="CoSan">Có sẵn</option>
                        <option value="DangMuon">Đang mượn</option>
                        <option value="Mat">Đã mất</option>
                        <option value="BaoTri">Bảo trì</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: 0.75rem;">
                    <button type="button" onclick="closeEditModal()" style="flex: 1; padding: 0.5rem; border: 1px solid #e2e8f0; background: none; border-radius: 6px; cursor: pointer;">
                        Hủy
                    </button>
                    <button type="submit" style="flex: 1; padding: 0.5rem; background: var(--primary); color: white; border: none; border-radius: 6px; cursor: pointer;">
                        Lưu
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function editCopy(maBS, tinhTrang, trangThai) {
            document.getElementById('editMaBS').value = maBS;
            document.getElementById('editCopyCode').textContent = maBS;
            document.getElementById('editTinhTrang').value = tinhTrang;
            document.getElementById('editTrangThai').value = trangThai;
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Đóng modal khi click bên ngoài
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });
    </script>
</body>
</html>