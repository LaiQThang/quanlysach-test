<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

$isLogin = isLoggedIn();
$role = $isLogin ? getUserRole() : '';

$unreadCount = 0;

if ($isLogin && $role === 'DOCGIA') {
    $stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM THONG_BAO tb
    JOIN TAI_KHOAN tk ON tb.MaTK = tk.MaTK
    WHERE tk.MaDG = ?
    AND tb.TrangThai = 'ChuaXem'
");
$stmt->execute([$_SESSION['MaDG']]);

    $unreadCount = (int)$stmt->fetchColumn();
}
?>



<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thư viện Hà Nội</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>

<body>
    <header class="header">
        <nav class="nav container">

            <!-- LOGO -->
            <a href="../public/index.php" class="logo">
                <img src="../assets/image/logo.png" alt="Logo thư viện" class="logo-img">
            </a>

            <a href="../public/index.php">Trang chủ</a>
            <a href="../public/search.php">Danh sách sách</a>
            <a href="../public/rules.php">Nội quy</a>

            <!-- SEARCH BOX -->
            <form action="../public/search.php" method="GET" class="search-box">
                <input type="text" name="q" placeholder="Tìm sách, tác giả..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                <button type="submit"><i class="fa fa-search fa-b" aria-hidden="true"></i></button>
            </form>

            <!-- MENU + ICON -->
            <div class="nav-right">

                <?php if (!$isLogin): ?>
                    <!-- CHƯA ĐĂNG NHẬP -->
                    <a href="../public/register.php" class="nav-link">Đăng ký</a>
                    <a href="../public/login.php" class="nav-link">Đăng nhập</a>

                <?php elseif ($role === 'DOCGIA'): ?>
                    <!-- ĐỘC GIẢ -->

                    <!-- GIỎ MƯỢN -->
                    <a href="../reader/cart.php" class="icon-btn" title="Giỏ mượn"><i class="fa fa-shopping-cart" aria-hidden="true"></i></a>

                    <!-- THÔNG BÁO -->
                    <a href="../reader/notifications.php" class="icon-btn notif-btn" title="Thông báo">
                        <i class="fa fa-bell" aria-hidden="true"></i>

                        <?php if ($unreadCount > 0): ?>
                            <span class="notif-badge"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- USER DROPDOWN -->
                    <div class="user-menu">
                        <button class="user-btn"><i class="fa fa-user" aria-hidden="true"></i> <?= htmlspecialchars($_SESSION['name']) ?>
                        </button>
                        <div class="dropdown">
                            <a href="../reader/profile.php"><i class="fa fa-user fa-b" aria-hidden="true"></i> Hồ sơ</a>
                            <a href="../reader/history.php"><i class="fa fa-history fa-b" aria-hidden="true"></i> Lịch sử mượn</a>
                            <hr>
                            <a href="../public/logout.php" class="logout"><i class="fa fa-sign-out fa-b" aria-hidden="true"></i> Đăng xuất</a>
                        </div>
                    </div>

                <?php endif; ?>

            </div>
        </nav>
    </header>
</body>
</html>