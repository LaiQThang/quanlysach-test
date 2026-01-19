<?php
require_once __DIR__ . '/../config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = login($username, $password);

if ($user) {
    if ($user['IsFirstLogin']) {
        header('Location: /includes/change-password.php');
        exit;
    }

    header('Location: ' . redirectByRole());
    exit;
} else {
    $error = '❌ Sai tên đăng nhập hoặc mật khẩu!';
}

}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đăng nhập - Thư viện</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">

<style>
/* --- CSS GIỮ NGUYÊN --- */
:root {
    --primary: #c03939;
    --bg: #f9fafb;
    --card: #ffffff;
    --text: #374151;
    --border: #d1d5db;
}
* { box-sizing: border-box; }
body {
    margin: 0;
    font-family: Roboto, sans-serif;
    background: var(--bg);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}
.login-box {
    width: 100%;
    max-width: 420px;
    background: var(--card);
    padding: 32px;
    border-radius: 14px;
    box-shadow: 0 10px 25px rgba(0,0,0,.1);
}
.logo {
    text-align: center;
    margin-bottom: 20px;
}
.logo img {
    width: 90px;
    height: 90px;
    object-fit: cover;
    border-radius: 50%;
}
h1 {
    font-family: Merriweather, serif;
    text-align: center;
    margin-bottom: 10px;
}
.sub-links {
    text-align: center;
    font-size: 14px;
    margin-bottom: 25px;
}
.sub-links a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 500;
}
.form-group {
    margin-bottom: 18px;
}
label {
    display: block;
    margin-bottom: 6px;
    font-size: 14px;
}
input {
    width: 100%;
    padding: 12px 14px;
    border-radius: 10px;
    border: 1px solid var(--border);
    font-size: 15px;
}
input:focus {
    outline: none;
    border-color: var(--primary);
}
.btn {
    width: 100%;
    padding: 13px;
    border-radius: 10px;
    border: none;
    background: var(--primary);
    color: white;
    font-size: 17px;
    font-weight: 600;
    cursor: pointer;
}
.btn:hover {
    background: #a83232;
}
.back-home {
    text-align: center;
    margin-top: 18px;
}
.back-home a {
    font-size: 14px;
    color: #555;
    text-decoration: none;
}
.error {
    background: #dc2626;
    color: white;
    padding: 12px;
    border-radius: 10px;
    text-align: center;
    margin-bottom: 20px;
}
</style>
</head>

<body>

<div class="login-box">

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="logo">
        <img src="../assets/image/logo.png" alt="">
    </div>

    <h1>Đăng nhập</h1>

    <div class="sub-links">
        Chưa có tài khoản?
        <a href="register.php">Tạo mới</a>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Tên đăng nhập</label>
            <input type="text" name="username" required placeholder="Mã độc giả / Mã nhân viên">
        </div>

        <div class="form-group">
            <label>Mật khẩu</label>
            <input type="password" name="password" required placeholder="Nhập mật khẩu">
        </div>

        <button class="btn">Đăng nhập</button>
    </form>

    <div class="back-home">
        <a href="../public/index.php">← Quay lại trang chủ</a>
    </div>

</div>

</body>
</html>
