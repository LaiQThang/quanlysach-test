<?php
require_once '../config.php';
requireRole('DOCGIA');

$maDG = $_SESSION['MaDG'];

// Lấy hồ sơ độc giả
$profile = getReaderProfile($maDG);

// Xử lý đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Kiểm tra mật khẩu hiện tại
    $stmt = $pdo->prepare("SELECT MatKhau FROM TAI_KHOAN WHERE MaDangNhap = ?");
    $stmt->execute([$maDG]);
    $currentHash = $stmt->fetchColumn();
    
    if (!password_verify($currentPassword, $currentHash)) {
        $_SESSION['error'] = "Mật khẩu hiện tại không chính xác";
    } elseif ($newPassword !== $confirmPassword) {
        $_SESSION['error'] = "Mật khẩu mới không khớp";
    } elseif (strlen($newPassword) < 6) {
        $_SESSION['error'] = "Mật khẩu phải có ít nhất 6 ký tự";
    } else {
        // Cập nhật mật khẩu mới
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE TAI_KHOAN SET MatKhau = ?, IsFirstLogin = FALSE WHERE MaDangNhap = ?");
        $stmt->execute([$newHash, $maDG]);
        
        $_SESSION['success'] = "Đổi mật khẩu thành công!";
        unset($_SESSION['error']);
    }
    
    header("Location: change_password.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đổi mật khẩu - Thư viện</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .password-container {
            max-width: 500px;
            margin: 0 auto;
        }
        
        .password-form {
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
        
        .form-title {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 2rem;
            text-align: center;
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
            padding: 0.75rem 1rem;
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
        
        .submit-btn {
            width: 100%;
            padding: 1rem;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            transition: all 0.2s;
            margin-top: 1rem;
        }
        
        .submit-btn:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .password-requirements {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1.5rem;
        }
        
        .requirements-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.5rem;
        }
        
        .requirements-list {
            font-size: 0.875rem;
            color: #64748b;
            list-style-type: none;
            padding: 0;
            margin: 0;
        }
        
        .requirements-list li {
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .requirements-list li::before {
            content: '•';
            color: #cbd5e1;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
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
            <div class="password-container">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?= htmlspecialchars($_SESSION['success']) ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= htmlspecialchars($_SESSION['error']) ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <div class="password-form">
                    <h2 class="form-title">Đổi mật khẩu</h2>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Mật khẩu hiện tại</label>
                            <input type="password" name="current_password" class="form-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Mật khẩu mới</label>
                            <input type="password" name="new_password" class="form-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Xác nhận mật khẩu mới</label>
                            <input type="password" name="confirm_password" class="form-input" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="submit-btn">
                            <i class="fas fa-key"></i> Đổi mật khẩu
                        </button>
                    </form>
                    
                    <div class="password-requirements">
                        <div class="requirements-title">Yêu cầu mật khẩu:</div>
                        <ul class="requirements-list">
                            <li>Ít nhất 6 ký tự</li>
                            <li>Nên kết hợp chữ hoa, chữ thường và số</li>
                            <li>Tránh sử dụng thông tin cá nhân</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include '../includes/footer.php'; ?>
</body>
</html>