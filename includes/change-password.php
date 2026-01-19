<?php 
require_once '../config.php'; 

if (!isLoggedIn()) {
    header('Location: ../public/login.php'); exit;
}

if (!isset($_SESSION['is_first_login']) || $_SESSION['is_first_login'] === false) {    $redirects = [
        'DOCGIA' => '../reader/index.php',
        'Admin' => '../admin/index.php', 
        'ThuThu' => '../librarian/index.php',
        'NhanVienSach' => '../staff/index.php'
    ];
    header('Location: ' . ($redirects[$_SESSION['role']] ?? '../public/index.php'));
    exit;
}

if ($_POST && $_POST['newpass'] === $_POST['confirmpass'] && strlen($_POST['newpass']) >= 6) {
    $hashedPass = password_hash($_POST['newpass'], PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE TAI_KHOAN SET MatKhau = ?, IsFirstLogin = FALSE WHERE MaTK = ?")
        ->execute([$hashedPass, $_SESSION['username']]);
    
    $_SESSION['is_first_login'] = false;
    
    $redirects = [
        'DOCGIA' => '../reader/index.php',
        'Admin' => '../admin/index.php',
        'ThuThu' => '../librarian/index.php', 
        'NhanVienSach' => '../staff/index.php'
    ];
    header('Location: ' . ($redirects[$_SESSION['role']] ?? '../public/index.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đổi mật khẩu lần đầu</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">

<style>
:root {
    --primary: #c03939;
    --bg: #f3f4f6;
    --card: #ffffff;
    --text: #374151;
    --border: #d1d5db;
}

* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Roboto, sans-serif;
    background: linear-gradient(135deg, #fdf2f2, #f9fafb);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.change-box {
    width: 100%;
    max-width: 440px;
    background: var(--card);
    padding: 36px;
    border-radius: 18px;
    box-shadow: 0 20px 45px rgba(0,0,0,.12);
}

.header {
    text-align: center;
    margin-bottom: 28px;
}

.header img {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    margin-bottom: 12px;
}

.header h1 {
    font-family: Merriweather, serif;
    font-size: 26px;
    margin: 0;
}

.header p {
    font-size: 14px;
    color: #6b7280;
    margin-top: 8px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-size: 14px;
    margin-bottom: 6px;
    font-weight: 500;
}

input {
    width: 100%;
    padding: 13px 14px;
    border-radius: 12px;
    border: 1px solid var(--border);
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 2px rgba(192,57,57,.15);
}

.btn {
    width: 100%;
    padding: 14px;
    border-radius: 12px;
    border: none;
    background: var(--primary);
    color: white;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
}

.btn:hover {
    background: #a83232;
}

.note {
    margin-top: 16px;
    font-size: 13px;
    color: #6b7280;
    text-align: center;
}
</style>
</head>

<body>

<div class="change-box">

    <div class="header">
        <img src="../assets/image/logo.png" alt="Logo">
        <h1>Đổi mật khẩu</h1>
        <p>Vì lý do bảo mật, bạn cần đổi mật khẩu trước khi sử dụng hệ thống</p>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Mật khẩu mới</label>
            <input type="password" name="newpass" minlength="6" required placeholder="Ít nhất 6 ký tự">
        </div>

        <div class="form-group">
            <label>Nhập lại mật khẩu mới</label>
            <input type="password" name="confirmpass" minlength="6" required placeholder="Nhập lại mật khẩu">
        </div>

        <button type="submit" class="btn">Xác nhận đổi mật khẩu</button>
    </form>

    <div class="note">
        🔒 Mật khẩu mới sẽ được sử dụng cho các lần đăng nhập sau
    </div>

</div>

<script>
document.querySelector('form').onsubmit = function() {
    const p1 = document.querySelector('[name="newpass"]').value;
    const p2 = document.querySelector('[name="confirmpass"]').value;
    if (p1 !== p2) {
        alert('Mật khẩu không khớp!');
        return false;
    }
};
</script>

</body>
</html>
