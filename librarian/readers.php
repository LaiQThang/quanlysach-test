<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

// Xử lý duyệt độc giả
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $maDG = $_POST['maDG'] ?? '';
    $maNV = $_SESSION['username'] ?? ''; // MaNV

    if (empty($maDG) || empty($maNV)) {
        echo "<script>alert('Thiếu thông tin!');</script>";
    } else {
        try {
            if ($action == 'approve') {
                $pdo->beginTransaction();

                // Kiểm tra xem độc giả đã có thẻ chưa
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) as count FROM THE_THU_VIEN WHERE MaDG = ?");
                $stmtCheck->execute([$maDG]);
                $result = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                $hasCard = $result['count'] > 0;

                if ($hasCard) {
                    echo "<script>alert('Độc giả này đã có thẻ thư viện rồi!');</script>";
                } else {
                    // Lấy quy định
                    $rules = $pdo->query("SELECT TenQD, GiaTri FROM QUY_DINH")->fetchAll(PDO::FETCH_KEY_PAIR);
                    $hanThe = $rules['HanTheThuVien'] ?? 2;
                    $tienCoc = $rules['TienCocToiThieu'] ?? 100000;

                    // 1. Cập nhật DOC_GIA
                    $pdo->prepare("UPDATE DOC_GIA SET TrangThaiDangKy = 'DaDuyet', MaNV_Duyet = ?, NgayDuyet = NOW() WHERE MaDG = ?")
                        ->execute([$maNV, $maDG]);

                    // 2. Tạo THE_THU_VIEN
                    $soThe = 'TV-' . $maDG . '-1';
                    $pdo->prepare("INSERT INTO THE_THU_VIEN (SoThe, MaDG, NgayCap, NgayHetHan, TrangThai, SoTienCoc) 
                                 VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? YEAR), 'HoatDong', ?)")
                        ->execute([$soThe, $maDG, $hanThe, $tienCoc]);

                    // 3. Tạo GIAO_DICH nộp cọc
                    $datePart = date('ymd');
                    $maGD = 'GD-' . $maDG . '-' . $datePart . '-01';
                    
                    // Kiểm tra mã GD trùng
                    $checkGD = $pdo->prepare("SELECT COUNT(*) FROM GIAO_DICH WHERE MaGD = ?");
                    $checkGD->execute([$maGD]);
                    if ($checkGD->fetchColumn() > 0) {
                        $maGD = 'GD-' . $maDG . '-' . $datePart . '-02';
                    }
                    
                    $pdo->prepare("INSERT INTO GIAO_DICH (MaGD, SoThe, LoaiGiaoDich, SoTien, NgayGiaoDich, MaNV) 
                                 VALUES (?, ?, 'NopCoc', ?, NOW(), ?)")
                        ->execute([$maGD, $soThe, $tienCoc, $maNV]);

                    // 4. Tạo TAI_KHOAN (chỉ nếu chưa có)
                    $checkTK = $pdo->prepare("SELECT COUNT(*) FROM TAI_KHOAN WHERE MaDangNhap = ?");
                    $checkTK->execute([$maDG]);
                    
                    if ($checkTK->fetchColumn() == 0) {
                        $pdo->prepare("INSERT INTO TAI_KHOAN (MaDangNhap, MatKhau, IsFirstLogin, VaiTro, TrangThai) 
                                     VALUES (?, ?, TRUE, 'DOCGIA', 'HoatDong')")
                            ->execute([$maDG, password_hash($maDG, PASSWORD_DEFAULT)]);
                    }

                    $pdo->commit();
                    echo "<script>alert('Duyệt thành công! Đã tạo thẻ, giao dịch cọc và tài khoản cho $maDG');</script>";
                    echo "<script>window.location.href = 'readers.php?status=approved';</script>";
                    exit;
                }
                
            } elseif ($action == 'reject') {
                $lyDo = $_POST['ly_do'] ?? '';
                $pdo->prepare("UPDATE DOC_GIA SET TrangThaiDangKy = 'TuChoi', MaNV_Duyet = ?, NgayDuyet = NOW() WHERE MaDG = ?")
                    ->execute([$maNV, $maDG]);
                echo "<script>alert('Đã từ chối độc giả $maDG');</script>";
                echo "<script>window.location.reload();</script>";
                exit;
                
            } elseif ($action == 'add_manual') {
                // Thêm độc giả thủ công
                $hoTen = $_POST['ho_ten'] ?? '';
                $cccd = $_POST['cccd'] ?? '';
                $ngaySinh = $_POST['ngay_sinh'] ?? '';
                $gioiTinh = $_POST['gioi_tinh'] ?? '';
                $diaChi = $_POST['dia_chi'] ?? '';
                $sdt = $_POST['sdt'] ?? '';
                $email = $_POST['email'] ?? '';
                
                if (empty($hoTen) || empty($cccd)) {
                    echo "<script>alert('Vui lòng nhập đầy đủ thông tin bắt buộc!');</script>";
                } else {
                    // Kiểm tra CCCD trùng
                    $checkCCCD = $pdo->prepare("SELECT COUNT(*) FROM DOC_GIA WHERE CCCD = ?");
                    $checkCCCD->execute([$cccd]);
                    if ($checkCCCD->fetchColumn() > 0) {
                        echo "<script>alert('CCCD đã tồn tại trong hệ thống!');</script>";
                    } else {
                        // Tạo mã DG mới
                        $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(MaDG, 3) AS UNSIGNED)) FROM DOC_GIA WHERE MaDG LIKE 'DG%'");
                        $max = $stmt->fetchColumn() ?: 0;
                        $maDGNew = 'DG' . str_pad($max + 1, 3, '0', STR_PAD_LEFT);
                        
                        $pdo->beginTransaction();
                        
                        // Thêm độc giả
                        $stmt = $pdo->prepare("INSERT INTO DOC_GIA (MaDG, HoTen, NgaySinh, GioiTinh, DiaChi, SoDienThoai, Email, CCCD, NgayDangKy, TrangThaiDangKy, MaNV_Duyet, NgayDuyet) 
                                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 'DaDuyet', ?, NOW())");
                        $stmt->execute([$maDGNew, $hoTen, $ngaySinh, $gioiTinh, $diaChi, $sdt, $email, $cccd, $maNV]);
                        
                        // Tạo thẻ ngay
                        $rules = $pdo->query("SELECT TenQD, GiaTri FROM QUY_DINH")->fetchAll(PDO::FETCH_KEY_PAIR);
                        $hanThe = $rules['HanTheThuVien'] ?? 2;
                        $tienCoc = $rules['TienCocToiThieu'] ?? 100000;
                        
                        $soThe = 'TV-' . $maDGNew . '-1';
                        $pdo->prepare("INSERT INTO THE_THU_VIEN (SoThe, MaDG, NgayCap, NgayHetHan, TrangThai, SoTienCoc) 
                                     VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? YEAR), 'HoatDong', ?)")
                            ->execute([$soThe, $maDGNew, $hanThe, $tienCoc]);
                        
                        // Giao dịch cọc
                        $datePart = date('ymd');
                        $maGD = 'GD-' . $maDGNew . '-' . $datePart . '-01';
                        $pdo->prepare("INSERT INTO GIAO_DICH (MaGD, SoThe, LoaiGiaoDich, SoTien, NgayGiaoDich, MaNV) 
                                     VALUES (?, ?, 'NopCoc', ?, NOW(), ?)")
                            ->execute([$maGD, $soThe, $tienCoc, $maNV]);
                        
                        // Tài khoản
                        $pdo->prepare("INSERT INTO TAI_KHOAN (MaDangNhap, MatKhau, IsFirstLogin, VaiTro, TrangThai) 
                                     VALUES (?, ?, TRUE, 'DOCGIA', 'HoatDong')")
                            ->execute([$maDGNew, password_hash($maDGNew, PASSWORD_DEFAULT)]);
                        
                        $pdo->commit();
                        
                        echo "<script>alert('Thêm độc giả thành công! Mã: $maDGNew, Số thẻ: $soThe');</script>";
                        echo "<script>window.location.href = 'readers.php?status=approved';</script>";
                        exit;
                    }
                }
            }
        } catch (Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error: " . $e->getMessage());
            echo "<script>alert('Lỗi: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}

// Xử lý in thẻ
if (isset($_GET['print_card']) && !empty($_GET['maDG'])) {
    $maDG = $_GET['maDG'];
    $stmt = $pdo->prepare("SELECT dg.*, tt.SoThe, tt.NgayCap, tt.NgayHetHan 
                          FROM DOC_GIA dg 
                          LEFT JOIN THE_THU_VIEN tt ON dg.MaDG = tt.MaDG 
                          WHERE dg.MaDG = ?");
    $stmt->execute([$maDG]);
    $reader = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reader) {
        // Hiển thị trang in
        echo "<script>window.open('print_card.php?maDG=$maDG', '_blank');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Quản lý độc giả - Thủ thư</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Giữ nguyên các style CSS cũ */
        .btn { display: inline-block; padding: 8px 16px; margin: 4px; border-radius: 6px; text-decoration: none; font-size: 14px; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background-color: #3b82f6; color: white; }
        .btn-outline { background-color: white; color: #3b82f6; border-color: #3b82f6; }
        .btn-danger { background-color: #ef4444; color: white; }
        .btn-success { background-color: #10b981; color: white; }
        .btn-info { background-color: #06b6d4; color: white; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .table th, .table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .table th { background-color: #3b82f6; color: white; font-weight: bold; }
        .table tr:hover { background-color: #f8fafc; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; display: inline-block; font-weight: 500; }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .reject-reason { padding: 6px 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; width: 180px; }
        .empty-state { text-align: center; padding: 40px; color: #6b7280; background: #f9fafb; border-radius: 8px; margin: 20px 0; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: white; margin: 5% auto; padding: 30px; border-radius: 12px; width: 90%; max-width: 600px; max-height: 80vh; overflow-y: auto; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #e5e7eb; }
        .modal-title { font-size: 1.5rem; color: #1f2937; font-weight: 600; }
        .close-modal { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #6b7280; }
        .close-modal:hover { color: #374151; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 500; color: #374151; }
        .form-input { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; transition: border-color 0.2s; }
        .form-input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        .form-row { display: flex; gap: 20px; margin-bottom: 20px; }
        .form-col { flex: 1; }
        .card-preview { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; border-radius: 12px; margin: 20px 0; box-shadow: 0 10px 20px rgba(0,0,0,0.15); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card-title { font-size: 1.2rem; font-weight: 600; }
        .card-body { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .card-info { margin-bottom: 10px; }
        .card-label { font-size: 0.8rem; opacity: 0.9; margin-bottom: 4px; }
        .card-value { font-size: 1.1rem; font-weight: 500; }
        .card-qr { text-align: center; display: flex; align-items: center; justify-content: center; }
        .qr-placeholder { width: 120px; height: 120px; background: rgba(255,255,255,0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; }
        .tab-buttons { display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px; }
        .tab-button { padding: 10px 20px; background: none; border: none; font-size: 1rem; cursor: pointer; border-radius: 6px 6px 0 0; transition: all 0.2s; }
        .tab-button:hover { background: #f3f4f6; color: #374151; }
        .tab-button.active { background: #3b82f6; color: white; font-weight: 500; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-content">
            <h1>Quản lý độc giả</h1>
            
            <!-- Tab buttons -->
            <div class="tab-buttons">
                <button class="tab-button active" onclick="showTab('list')">
                    <i class="fas fa-list"></i> Danh sách độc giả
                </button>
                <button class="tab-button" onclick="showTab('add')">
                    <i class="fas fa-user-plus"></i> Thêm độc giả thủ công
                </button>
                <button class="tab-button" onclick="showTab('search')">
                    <i class="fas fa-search"></i> Tìm kiếm
                </button>
            </div>
            
            <!-- Tab 1: Danh sách -->
            <div id="tab-list" class="tab-content active">
                <div style="margin-bottom: 2rem;">
                    <a href="?status=pending" class="btn <?= ($_GET['status'] ?? '') == 'pending' ? 'btn-primary' : 'btn-outline' ?>">
                        <i class="fas fa-clock"></i> Chờ duyệt
                    </a>
                    <a href="?status=approved" class="btn <?= ($_GET['status'] ?? '') == 'approved' ? 'btn-primary' : 'btn-outline' ?>">
                        <i class="fas fa-check"></i> Đã duyệt
                    </a>
                    <a href="?status=rejected" class="btn <?= ($_GET['status'] ?? '') == 'rejected' ? 'btn-primary' : 'btn-outline' ?>">
                        <i class="fas fa-times"></i> Đã từ chối
                    </a>
                </div>

                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã DG</th>
                            <th>Họ tên</th>
                            <th>CCCD</th>
                            <th>Ngày đăng ký</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $status = $_GET['status'] ?? 'pending';
                        $statusMap = [
                            'pending' => 'ChoDuyet',
                            'approved' => 'DaDuyet', 
                            'rejected' => 'TuChoi'
                        ];
                        $statusValue = $statusMap[$status] ?? 'ChoDuyet';
                        
                        $stmt = $pdo->prepare("SELECT * FROM DOC_GIA WHERE TrangThaiDangKy = ? ORDER BY NgayDangKy DESC");
                        $stmt->execute([$statusValue]);
                        $readers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (empty($readers)): ?>
                            <tr>
                                <td colspan="6" class="empty-state">
                                    <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                    <h3>Không có độc giả nào</h3>
                                    <p>Hiện không có độc giả ở trạng thái này.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($readers as $reader): 
                                // Lấy thông tin thẻ - SỬA CÁCH LẤY
                                $stmtCard = $pdo->prepare("SELECT SoThe, NgayCap, NgayHetHan FROM THE_THU_VIEN WHERE MaDG = ?");
                                $stmtCard->execute([$reader['MaDG']]);
                                $card = $stmtCard->fetch(PDO::FETCH_ASSOC);
                                $hasCard = !empty($card);
                            ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($reader['MaDG']) ?></strong></td>
                                    <td><?= htmlspecialchars($reader['HoTen']) ?></td>
                                    <td><?= htmlspecialchars($reader['CCCD']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($reader['NgayDangKy'])) ?></td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        switch ($reader['TrangThaiDangKy']) {
                                            case 'DaDuyet': $statusClass = 'status-approved'; break;
                                            case 'ChoDuyet': $statusClass = 'status-pending'; break;
                                            case 'TuChoi': $statusClass = 'status-rejected'; break;
                                        }
                                        ?>
                                        <span class="status-badge <?= $statusClass ?>">
                                            <?= $reader['TrangThaiDangKy'] ?>
                                            <?= $hasCard ? ' (Có thẻ)' : '' ?>
                                        </span>
                                        <?php if ($hasCard): ?>
                                            <br>
                                            <small>Thẻ: <?= $card['SoThe'] ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($reader['TrangThaiDangKy'] == 'ChoDuyet'): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="approve">
                                                    <input type="hidden" name="maDG" value="<?= htmlspecialchars($reader['MaDG']) ?>">
                                                    <button type="submit" class="btn btn-primary" 
                                                            onclick="return confirm('Duyệt độc giả <?= htmlspecialchars($reader['HoTen']) ?>?')">
                                                        <i class="fas fa-check"></i> Duyệt
                                                    </button>
                                                </form>
                                                
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="reject">
                                                    <input type="hidden" name="maDG" value="<?= htmlspecialchars($reader['MaDG']) ?>">
                                                    <input type="text" name="ly_do" placeholder="Lý do từ chối" class="reject-reason">
                                                    <button type="submit" class="btn btn-danger" 
                                                            onclick="return confirm('Từ chối độc giả <?= htmlspecialchars($reader['HoTen']) ?>?')">
                                                        <i class="fas fa-times"></i> Từ chối
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <?php if ($hasCard): ?>
                                                    <a href="print_card.php?maDG=<?= $reader['MaDG'] ?>" 
                                                       target="_blank" class="btn btn-success">
                                                        <i class="fas fa-print"></i> In thẻ
                                                    </a>
                                                    <button class="btn btn-info" onclick="viewCard('<?= $reader['MaDG'] ?>')">
                                                        <i class="fas fa-eye"></i> Xem thẻ
                                                    </button>
                                                <?php endif; ?>
                                                <button class="btn btn-outline" onclick="viewDetails('<?= $reader['MaDG'] ?>')">
                                                    <i class="fas fa-info-circle"></i> Chi tiết
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Tab 2: Thêm độc giả thủ công -->
            <div id="tab-add" class="tab-content" style="display: none;">
                <div class="card-preview">
                    <div class="card-header">
                        <div class="card-title">Mẫu thẻ thư viện</div>
                        <div><i class="fas fa-id-card fa-2x"></i></div>
                    </div>
                    <div class="card-body">
                        <div>
                            <div class="card-info">
                                <div class="card-label">Họ và tên</div>
                                <div class="card-value">[Tên độc giả]</div>
                            </div>
                            <div class="card-info">
                                <div class="card-label">Mã độc giả</div>
                                <div class="card-value">[Mã DG]</div>
                            </div>
                            <div class="card-info">
                                <div class="card-label">Số thẻ</div>
                                <div class="card-value">[Số thẻ]</div>
                            </div>
                            <div class="card-info">
                                <div class="card-label">Ngày cấp / Hạn thẻ</div>
                                <div class="card-value">[Ngày] / [Hạn]</div>
                            </div>
                        </div>
                        <div class="card-qr">
                            <div class="qr-placeholder">
                                <i class="fas fa-qrcode fa-3x"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form method="POST" id="addForm">
                    <input type="hidden" name="action" value="add_manual">
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label class="form-label">Họ và tên <span style="color: red">*</span></label>
                                <input type="text" name="ho_ten" class="form-input" required 
                                       placeholder="Nhập họ tên đầy đủ">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label class="form-label">Số CCCD <span style="color: red">*</span></label>
                                <input type="text" name="cccd" class="form-input" required 
                                       placeholder="Nhập số CCCD">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label class="form-label">Ngày sinh</label>
                                <input type="date" name="ngay_sinh" class="form-input">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label class="form-label">Giới tính</label>
                                <select name="gioi_tinh" class="form-input">
                                    <option value="">Chọn giới tính</option>
                                    <option value="Nam">Nam</option>
                                    <option value="Nu">Nữ</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Địa chỉ</label>
                        <input type="text" name="dia_chi" class="form-input" 
                               placeholder="Nhập địa chỉ">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label class="form-label">Số điện thoại</label>
                                <input type="tel" name="sdt" class="form-input" 
                                       placeholder="Nhập số điện thoại">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-input" 
                                       placeholder="Nhập email">
                            </div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 30px; text-align: center;">
                        <button type="submit" class="btn btn-primary" style="padding: 12px 30px; font-size: 16px;">
                            <i class="fas fa-save"></i> Lưu và tạo thẻ
                        </button>
                        <button type="button" class="btn btn-outline" onclick="resetForm()" style="padding: 12px 30px; font-size: 16px;">
                            <i class="fas fa-redo"></i> Nhập lại
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Tab 3: Tìm kiếm -->
            <div id="tab-search" class="tab-content" style="display: none;">
                <div class="form-group">
                    <input type="text" id="searchInput" class="form-input" 
                           placeholder="Tìm kiếm theo tên, mã DG, CCCD hoặc số thẻ..."
                           style="padding: 12px; font-size: 16px; width: 100%; max-width: 500px;">
                </div>
                
                <div id="searchResults" style="margin-top: 20px;">
                    <!-- Kết quả tìm kiếm sẽ hiển thị ở đây -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal xem chi tiết thẻ -->
    <div id="cardModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Thẻ thư viện</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div id="cardModalContent">
                <!-- Nội dung thẻ sẽ được tải ở đây -->
            </div>
        </div>
    </div>
    
    <!-- Modal chi tiết độc giả -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Thông tin chi tiết</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div id="detailsModalContent">
                <!-- Nội dung chi tiết sẽ được tải ở đây -->
            </div>
        </div>
    </div>

    <script>
    // Tab switching
    function showTab(tabName) {
        // Ẩn tất cả các tab
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.style.display = 'none';
        });
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Hiển thị tab được chọn
        document.getElementById('tab-' + tabName).style.display = 'block';
        event.target.classList.add('active');
    }
    
    // Modal functions
    function viewCard(maDG) {
        fetch(`get_card_info.php?maDG=${maDG}`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('cardModalContent').innerHTML = html;
                document.getElementById('cardModal').style.display = 'block';
            });
    }
    
    function viewDetails(maDG) {
        fetch(`get_reader_details.php?maDG=${maDG}`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('detailsModalContent').innerHTML = html;
                document.getElementById('detailsModal').style.display = 'block';
            });
    }
    
    function closeModal() {
        document.getElementById('cardModal').style.display = 'none';
        document.getElementById('detailsModal').style.display = 'none';
    }
    
    // Reset form
    function resetForm() {
        document.getElementById('addForm').reset();
    }
    
    // Tìm kiếm thời gian thực
    document.getElementById('searchInput').addEventListener('input', function() {
        const query = this.value.trim();
        if (query.length >= 2) {
            fetch(`search_readers.php?q=${encodeURIComponent(query)}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('searchResults').innerHTML = html;
                });
        } else {
            document.getElementById('searchResults').innerHTML = '';
        }
    });
    
    // Đóng modal khi click bên ngoài
    window.onclick = function(event) {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>