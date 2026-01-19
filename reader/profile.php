<?php
require_once '../config.php';
requireRole('DOCGIA');

$maDG = $_SESSION['MaDG'];

// Lấy hồ sơ độc giả
$profile = getReaderProfile($maDG);
$stmt = $pdo->prepare("
    SELECT dg.*, 
           tv.SoThe, 
           tv.NgayCap, 
           tv.NgayHetHan, 
           tv.TrangThai AS TrangThaiThe, 
           tv.SoTienCoc
    FROM DOC_GIA dg
    LEFT JOIN THE_THU_VIEN tv ON dg.MaDG = tv.MaDG
    WHERE dg.MaDG = ?
");
$stmt->execute([$maDG]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);




// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_info'])) {
    $soDienThoai = $_POST['soDienThoai'] ?? '';
    $email = $_POST['email'] ?? '';
    $diaChi = $_POST['diaChi'] ?? '';

    $stmt = $pdo->prepare("UPDATE DOC_GIA SET SoDienThoai = ?, Email = ?, DiaChi = ? WHERE MaDG = ?");
    $stmt->execute([$soDienThoai, $email, $diaChi, $maDG]);

    $_SESSION['success'] = "Cập nhật thông tin thành công!";
    header("Location: profile.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Hồ sơ của tôi - Thư viện</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .card {
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }

        .card-title {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .info-label {
            font-size: 0.875rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 1.125rem;
            color: #1e293b;
            font-weight: 500;
        }

        .edit-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
            margin-top: 1.5rem;
        }

        .edit-btn:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .edit-form {
            display: none;
        }

        .edit-form.active {
            display: block;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: #334155;
            font-weight: 500;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .card-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-active {
            background: #dcfce7;
            color: #166534;
        }

        .badge-expired {
            background: #fee2e2;
            color: #991b1b;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border-left: 4px solid #22c55e;
        }
    </style>
</head>

<body>
    <?php include '../includes/header.php'; ?>
    <section class="container">
        <div class="dashboard-container">

                <?php include '../includes/sidebar-reader.php'; ?>

            <!-- Main Content -->
            <div class="main-content">
                <h1 class="page-title">Hồ sơ của tôi</h1>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?= htmlspecialchars($_SESSION['success']) ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <div class="card">
                    <h2 class="card-title">Thông tin đăng nhập</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Tên đăng nhập</span>
                            <span class="info-value"><?= htmlspecialchars($profile['MaDG']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Số điện thoại</span>
                            <span class="info-value"><?= htmlspecialchars($profile['SoDienThoai']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Trạng thái tài khoản</span>
                            <span class="info-value">
                                <span class="badge badge-active">Hoạt động</span>
                            </span>
                        </div>
                    </div>
                    <button class="edit-btn" onclick="toggleEditForm()">
                        <i class="fas fa-edit"></i> Chỉnh sửa
                    </button>
                </div>

                <!-- Form chỉnh sửa -->
                <div class="card edit-form" id="editForm">
                    <h2 class="card-title">Chỉnh sửa thông tin</h2>
                    <form method="POST">
                        <div class="info-grid">
                            <div class="form-group">
                                <label class="form-label">Số điện thoại</label>
                                <input type="tel" name="soDienThoai" class="form-input"
                                    value="<?= htmlspecialchars($profile['SoDienThoai']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-input"
                                    value="<?= htmlspecialchars($profile['Email']) ?>" required>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Địa chỉ</label>
                                <input type="text" name="diaChi" class="form-input"
                                    value="<?= htmlspecialchars($profile['DiaChi']) ?>">
                            </div>
                        </div>
                        <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                            <button type="submit" name="update_info" class="edit-btn">
                                <i class="fas fa-save"></i> Lưu thay đổi
                            </button>
                            <button type="button" class="edit-btn" style="background: #64748b;" onclick="toggleEditForm()">
                                <i class="fas fa-times"></i> Hủy
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Thẻ thư viện -->
                <div class="card">
                    <h2 class="card-title">Thẻ thư viện</h2>
                    <div class="card-row">
                        <div>
                            <div class="info-item">
                                <span class="info-label">Số thẻ</span>
                                <span class="info-value"><?= htmlspecialchars($profile['SoThe']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Ngày cấp</span>
                                <span class="info-value"><?= date('d/m/Y', strtotime($profile['NgayCap'])) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Trạng thái</span>
                                <span class="info-value">
                                    <?php if ($profile['TrangThaiThe'] === 'HoatDong'): ?>
                                        <span class="badge badge-active">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge badge-expired">Hết hạn</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                        <div>
                            <div class="info-item">
                                <span class="info-label">Ngày hết hạn</span>
                                <span class="info-value" style="color: <?= strtotime($profile['NgayHetHan']) < time() ? '#ef4444' : '#166534' ?>">
                                    <?= date('d/m/Y', strtotime($profile['NgayHetHan'])) ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Tiền cọc</span>
                                <span class="info-value"><?= number_format($profile['SoTienCoc'], 0, ',', '.') ?>đ</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
    <?php include '../includes/footer.php'; ?>
    <script>
        function toggleEditForm() {
            const form = document.getElementById('editForm');
            form.classList.toggle('active');
        }

        // Ẩn form khi load trang
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('editForm').classList.remove('active');
        });
    </script>
</body>

</html>