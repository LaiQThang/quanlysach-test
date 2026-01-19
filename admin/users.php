<?php
require_once '../config.php';
requireRole('Admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_pass') {
    $maNV = $_POST['manv'];

    try {
        $pdo->prepare("
            UPDATE TAI_KHOAN
            SET MatKhau = ?, IsFirstLogin = 1
            WHERE MaNV = ?
        ")->execute([
            password_hash($maNV, PASSWORD_DEFAULT),
            $maNV
        ]);

        $success = "🔑 Đã reset mật khẩu cho <b>$maNV</b> (mật khẩu = mã NV)";

    } catch (Exception $e) {
        $error = "❌ Không reset được mật khẩu: " . $e->getMessage();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_user') {

    $hoten  = trim($_POST['hoten']);
    $email  = trim($_POST['email']);
    $chucvu = $_POST['chucvu']; // chức vụ hiển thị
    $vaitro = $_POST['chucvu']; // vai trò hệ thống (map 1-1)

    try {
        $pdo->beginTransaction();

        // Sinh mã NV an toàn
        $stmt = $pdo->query("
            SELECT CONCAT('NV', LPAD(IFNULL(MAX(SUBSTRING(MaNV,3)),0)+1, 3, '0')) 
            FROM NHAN_VIEN
        ");
        $maNV = $stmt->fetchColumn();

        // Thêm nhân viên
        $pdo->prepare("
            INSERT INTO NHAN_VIEN (MaNV, HoTen, Email, ChucVu)
            VALUES (?, ?, ?, ?)
        ")->execute([$maNV, $hoten, $email, $chucvu]);

        // Thêm tài khoản
        $pdo->prepare("
            INSERT INTO TAI_KHOAN (MaNV, MatKhau, TrangThai, IsFirstLogin)
            VALUES (?, ?, 'HoatDong', 1)
        ")->execute([
            $maNV,
            password_hash($maNV, PASSWORD_DEFAULT),
            $vaitro
        ]);

        $pdo->commit();
        $success = "✅ Thêm nhân viên <b>$maNV</b> thành công!";

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "❌ Lỗi: " . $e->getMessage();
    }
}

/* =====================
   DANH SÁCH NHÂN VIÊN
===================== */
$users = $pdo->query("
    SELECT nv.MaNV, nv.HoTen, nv.Email, nv.ChucVu
    FROM NHAN_VIEN nv
    JOIN TAI_KHOAN tk ON nv.MaNV = tk.MaNV
    ORDER BY nv.MaNV
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Quản lý nhân viên</title>
<link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>
<div class="dashboard-container">
<?php include '../includes/sidebar.php'; ?>

<div class="main-content">

    <?php if ($success): ?>
        <div style="background:#d1fae5;color:#065f46;padding:1rem;border-radius:8px;margin-bottom:1rem;">
            <?= $success ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div style="background:#fee2e2;color:#991b1b;padding:1rem;border-radius:8px;margin-bottom:1rem;">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- THÊM NHÂN VIÊN -->
    <div style="background:white;padding:2rem;border-radius:12px;margin-bottom:2rem;">
        <h2>➕ Thêm nhân viên mới</h2>

        <form method="POST">
            <input type="hidden" name="action" value="add_user">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
                <div>
                    <label>Họ tên</label>
                    <input type="text" name="hoten" required>
                </div>

                <div>
                    <label>Email</label>
                    <input type="email" name="email">
                </div>

                <div>
                    <label>Chức vụ</label>
                    <select name="chucvu" required>
                        <option value="Admin">Quản trị viên</option>
                        <option value="ThuThu">Thủ thư</option>
                        <option value="NhanVienSach">Nhân viên quản lý sách</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top:1rem;">
                Thêm nhân viên
            </button>
        </form>
    </div>

    <!-- DANH SÁCH -->
    <table class="table">
        <thead>
            <tr>
                <th>Mã NV</th>
                <th>Họ tên</th>
                <th>Email</th>
                <th>Chức vụ</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><code><?= $u['MaNV'] ?></code></td>
                <td><?= htmlspecialchars($u['HoTen']) ?></td>
                <td><?= htmlspecialchars($u['Email']) ?></td>
                <td>
                    <span style="padding:4px 12px;border-radius:20px;background:#dbeafe;">
                        <?= $u['ChucVu'] ?>
                    </span>
                </td>
                <td>
    <form method="POST" onsubmit="return confirm('Reset mật khẩu nhân viên này?')">
        <input type="hidden" name="action" value="reset_pass">
        <input type="hidden" name="manv" value="<?= $u['MaNV'] ?>">
        <button class="btn btn-warning">🔁 Reset</button>
    </form>
</td>

            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

</div>
</div>
</body>
</html>
