<?php
require_once '../config.php';
$success = '';
$error = '';

if ($_POST) {
    $fullname = trim($_POST['fullname']);
    $birthday = $_POST['birthday'];
    $gender   = $_POST['gender'];
    $cccd     = trim($_POST['cccd']);
    $phone    = trim($_POST['phone']);
    $email    = trim($_POST['email']);
    $address  = trim($_POST['address']);

    $check = $pdo->prepare("SELECT MaDG FROM DOC_GIA WHERE CCCD = ?");
    $check->execute([$cccd]);

    if ($check->fetch()) {
        $error = '❌ CCCD này đã được đăng ký!';
    } else {
        $count = $pdo->query("SELECT COUNT(*) FROM DOC_GIA")->fetchColumn() + 1;
        $madg  = 'DG' . str_pad($count, 3, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO DOC_GIA 
            (MaDG, HoTen, NgaySinh, GioiTinh, CCCD, SoDienThoai, Email, DiaChi, TrangThaiDangKy)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ChoDuyet')
        ");

        if ($stmt->execute([$madg, $fullname, $birthday, $gender, $cccd, $phone, $email, $address])) {
            $success = "✅ Đăng ký thành công! Mã độc giả: <b>$madg</b><br>Vui lòng chờ thủ thư duyệt.";
        } else {
            $error = '❌ Lỗi hệ thống!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đăng ký độc giả</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>
:root {
    --primary: #c03939;
    --border: #ddd;
    --text: #333;
    --bg: #f4f4f4;
}

* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Roboto, sans-serif;
    background: var(--bg);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}

.card {
    width: 100%;
    max-width: 420px;
    background: white;
    padding: 28px;
    border-radius: 8px;
    box-shadow: 0 8px 20px rgba(0,0,0,.08);
}

.header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 6px;
}

.header img.logo-img {
    width: 42px;
    height: 42px;
    object-fit: contain;
}

.header h1 {
    font-size: 22px;
    margin: 0;
}

.desc {
    font-size: 14px;
    color: #666;
    margin-bottom: 18px;
}

.alert {
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 16px;
    font-size: 14px;
}

.success { background: #e6fffa; color: #065f46; }
.error   { background: #fee2e2; color: #991b1b; }

.form-group {
    margin-bottom: 14px;
}

.form-row {
    display: flex;
    gap: 12px;
}

.form-row .form-group {
    flex: 1;
}

label {
    display: block;
    font-size: 14px;
    margin-bottom: 5px;
}

input, select {
    width: 100%;
    padding: 10px;
    border-radius: 6px;
    border: 1px solid var(--border);
    font-size: 14px;
}

input:focus, select:focus {
    outline: none;
    border-color: var(--primary);
}

button {
    width: 100%;
    padding: 12px;
    margin-top: 10px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
}

button:hover {
    background: #a83232;
}

.back-home {
    margin-top: 14px;
    text-align: center;
}

.back-home a {
    font-size: 14px;
    color: #555;
    text-decoration: none;
}

.back-home a:hover {
    color: var(--primary);
}

.footer {
    margin-top: 16px;
    text-align: center;
    font-size: 14px;
}

.footer a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 500;
}
</style>
</head>

<body>

<div class="card">

    <div class="header">
        <img src="../assets/image/logo.png" alt="Logo thư viện" class="logo-img">
        <h1>Đăng ký độc giả</h1>
    </div>

    <div class="desc">
        Điền đầy đủ thông tin để đăng ký làm độc giả.<br>
        Thủ thư xét duyệt khi đúng quy định.
    </div>

    <?php if ($success): ?><div class="alert success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= $error ?></div><?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Họ và tên *</label>
            <input name="fullname" required placeholder="Nhập họ tên đầy đủ">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Ngày sinh *</label>
                <input type="date" name="birthday" required>
            </div>
            <div class="form-group">
                <label>Giới tính *</label>
                <select name="gender" required>
                    <option value="">Chọn</option>
                    <option>Nam</option>
                    <option>Nữ</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Số căn cước công dân *</label>
            <input name="cccd" required placeholder="Nhập số CCCD">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Số điện thoại *</label>
                <input name="phone" required>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" required>
            </div>
        </div>

        <div class="form-group">
            <label>Địa chỉ</label>
            <input name="address">
        </div>

        <button>Gửi đăng ký</button>
    </form>

    <div class="back-home">
        <a href="../public/index.php">← Quay lại trang chủ</a>
    </div>

    <div class="footer">
        Bạn đã có tài khoản? <a href="login.php">Đăng nhập</a>
    </div>

</div>

</body>
</html>
