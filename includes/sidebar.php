<?php
$role = $_SESSION['role'] ?? ''; // 'Admin', 'NhanVienSach', 'ThuThu'

// Định nghĩa menu theo vai trò
$menus = [
    'NhanVienSach' => [
        ['url' => 'index.php', 'icon' => '📊', 'label' => 'Tổng quan'],
        ['url' => 'authors.php', 'icon' => '✍️', 'label' => 'Tác giả'],
        ['url' => 'books.php', 'icon' => '📚', 'label' => 'Đầu sách'],
        // ['url'=>'copies.php','icon'=>'📖','label'=>'Bản sách'],
        ['url' => 'publishers.php', 'icon' => '🏢', 'label' => 'Nhà xuất bản'],
    ],
    'ThuThu' => [
        ['url' => 'index.php', 'icon' => '📊', 'label' => 'Tổng quan'],
        ['url' => 'readers.php', 'icon' => '👤', 'label' => 'Độc giả chờ duyệt'],
        ['url' => 'loans.php', 'icon' => '📋', 'label' => 'Phiếu mượn chờ duyệt'],
        ['url' => 'transactions.php', 'icon' => '💰', 'label' => 'Giao dịch'],
    ],
    'Admin' => [
        ['url' => '../admin/index.php', 'icon' => '📊', 'label' => 'Tổng quan'],
        ['url' => '../admin/stats.php', 'icon' => '📈', 'label' => 'Thống kê'],
        ['url' => '../admin/users.php', 'icon' => '👥', 'label' => 'Nhân viên'],
        ['url' => '../admin/settings.php', 'icon' => '⚙️', 'label' => 'Cài đặt'],
        // Admin có thể vào quản lý sách và thủ thư
        ['url' => '../staff/authors.php', 'icon' => '✍️', 'label' => 'Tác giả'],
        ['url' => '../staff/books.php', 'icon' => '📚', 'label' => 'Đầu sách'],
        ['url' => '../staff/publishers.php', 'icon' => '🏢', 'label' => 'Nhà xuất bản'],
        ['url' => '../librarian/readers.php', 'icon' => '👤', 'label' => 'Độc giả chờ duyệt'],
        ['url' => '../librarian/loans.php', 'icon' => '📋', 'label' => 'Phiếu mượn chờ duyệt'],
        ['url' => '../librarian/transactions.php', 'icon' => '💰', 'label' => 'Giao dịch'],
    ]
];

// Lấy menu hiện tại theo role
$menuToShow = $menus[$role] ?? [];
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <div style="font-size: 3rem; margin-bottom: 1rem;">
            <?php
            echo $role === 'Admin' ? '👑' : ($role === 'NhanVienSach' ? '📚' : '📖');
            ?>
        </div>
        <h2>
            <?= $role === 'Admin' ? 'Admin Dashboard' : ($role === 'NhanVienSach' ? 'Quản lý sách' : 'Thủ thư Dashboard') ?>
        </h2>
        <p><?= htmlspecialchars($_SESSION['name'] ?? '') ?></p>
    </div>

    <ul class="sidebar-menu">
        <?php foreach ($menuToShow as $menu): ?>
            <li>
                <a href="<?= $menu['url'] ?>"
                    class="<?= basename($_SERVER['PHP_SELF']) === $menu['url'] ? 'active' : '' ?>">
                    <span class="icon"><?= $menu['icon'] ?></span> <?= $menu['label'] ?>
                </a>
            </li>
        <?php endforeach; ?>
        <li><a href="../public/logout.php"><span class="icon">🚪</span> Đăng xuất</a></li>
    </ul>
</aside>