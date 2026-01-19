<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

$profile = null;
if (isset($_SESSION['MaDG'])) {
    $profile = getReaderProfile($_SESSION['MaDG']);
}
?>


<div class="sidebar">
    <div class="sidebar-header">
        <div class="user-info">
            <div style="width: 80px; height: 80px; background: #e2e8f0; border-radius: 50%; margin: 0 auto; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: #64748b;">
                <?= strtoupper(substr($profile['HoTen'], 0, 1)) ?>
            </div>
            <div class="user-name"><?= htmlspecialchars($profile['HoTen']) ?></div>
            <div class="user-email"><?= htmlspecialchars($profile['Email']) ?></div>
        </div>
    </div>
    <?php
    $currentPage = basename($_SERVER['PHP_SELF']);
    ?>
    <div class="sidebar-nav">
        <a href="profile.php" class="nav-item <?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <i class="fas fa-user"></i> Hồ sơ của tôi
        </a>
        <a href="cart.php" class="nav-item <?= $currentPage == 'cart.php' ? 'active' : '' ?>">

            <i class="fas fa-shopping-cart"></i> Giỏ mượn
        </a>
        <a href="history.php" class="nav-item <?= $currentPage == 'history.php' ? 'active' : '' ?>">
            <i class="fas fa-history"></i> Lịch sử mượn
        </a>
        <a href="notifications.php" class="nav-item <?= $currentPage == 'notifications.php' ? 'active' : '' ?>">
            <i class="fas fa-bell"></i> Thông báo
        </a>
        <a href="fines.php" class="nav-item <?= $currentPage == 'fines.php' ? 'active' : '' ?>">
            <i class="fas fa-money-bill-wave"></i> Phạt và giao dịch
        </a>
        <a href="renewals.php" class="nav-item <?= $currentPage == 'renewals.php' ? 'active' : '' ?>">
        <i class="fas fa-redo"></i> Gia hạn sách
        </a>
        <a href="change_password.php" class="nav-item <?= $currentPage == 'change_password.php' ? 'active' : '' ?>">
            <i class="fas fa-key"></i> Đổi mật khẩu
        </a>
        <a href="../public/logout.php" class="nav-item " style="color: #ef4444;">
            <i class="fas fa-sign-out-alt"></i> Đăng xuất
        </a>
    </div>
</div>