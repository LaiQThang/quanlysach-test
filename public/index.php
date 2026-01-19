<?php
require_once '../config.php';
require_once '../includes/functions.php';

$books_vanHoc = getBooks(6, 'VANHOC');
$books_kinhTe = getBooks(6, 'KINHTE');
$books_cntt   = getBooks(6, 'CNTT');    
$books_new    = getBooks(12);
$categories   = getCategories();
$linhVuc      = getLinhVuc();
?>

<?php
$selected_tl = isset($_GET['tl']) ? $_GET['tl'] : null;
$selected_lv = isset($_GET['lv']) ? $_GET['lv'] : null;

// Lấy dữ liệu sách theo lựa chọn
if ($selected_tl) {
    // Lấy sách theo thể loại
    $books_display = getBooksByCategory(12, $selected_tl);
    $page_title = "Sách theo thể loại";
    // Lấy tên thể loại đang chọn
    $current_category = getCategoryName($selected_tl);
} elseif ($selected_lv) {
    // Lấy sách theo lĩnh vực
    $books_display = getBooksByLinhVuc(12, $selected_lv);
    $page_title = "Sách theo lĩnh vực";
    // Lấy tên lĩnh vực đang chọn
    $current_linhvuc = getLinhVucName($selected_lv);
} else {
    // Mặc định: sách mới nhất
    $books_display = getBooks(12);
    $page_title = "Sách mới nhất";
}
?>

<?php include '../includes/header.php'; ?>

<!-- HERO -->
<section class="hero">
    <div class="hero-text">
        <h1>Tri thức mở ra từ từng trang sách</h1>
        <p>
            Thư viện – nơi lưu giữ và lan tỏa giá trị tri thức.<br>
            Hàng ngàn đầu sách đang chờ bạn khám phá.
        </p>
        <a href="search.php" class="btn-primary">Khám phá sách</a>
    </div>
</section>

<!-- SÁCH VĂN HỌC -->
<section class="container">
    <h2 class="section-title">Sách văn học</h2>
    <div class="books-grid">
        <?php foreach ($books_vanHoc as $book): ?>
        <a href="book-detail.php?id=<?= $book['MaDS'] ?>" class="book-card">
            <img src="<?= "../assets/image/" . ($book['HinhAnh'] ?? 'book-placeholder.jpg') ?>" alt="">
            <span><?= htmlspecialchars($book['TenSach']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<!-- SÁCH KINH TẾ -->
<section class="container">
    <h2 class="section-title">Sách kinh tế</h2>
    <div class="books-grid">
        <?php foreach ($books_kinhTe as $book): ?>
        <a href="book-detail.php?id=<?= $book['MaDS'] ?>" class="book-card">
            <img src="<?= "../assets/image/" . ($book['HinhAnh'] ?? 'book-placeholder.jpg') ?>" alt="">
            <span><?= htmlspecialchars($book['TenSach']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<!-- SÁCH MỚI -->
<section class="container">
    <h2 class="section-title">Sách mới tháng này</h2>
    <div class="books-grid">
        <?php foreach ($books_new as $book): ?>
        <a href="book-detail.php?id=<?= $book['MaDS'] ?>" class="book-card">
            <img src="<?= "../assets/image/" . ($book['HinhAnh'] ?? 'book-placeholder.jpg') ?>" alt="">
            <span><?= htmlspecialchars($book['TenSach']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- MAIN LAYOUT -->
<section class="container main-layout" id="books-section">
    <!-- DANH MỤC -->
    <aside class="category-box">
        <h3>Thể loại</h3>
        <a href="search.php" class="<?= !$selected_tl && !$selected_lv ? 'category-active' : '' ?>">
            Tất cả
        </a>

        <?php foreach ($categories as $cat): ?>
            <a href="index.php?tl=<?= $cat['MaTL'] ?>#books-section" 
               class="<?= $selected_tl == $cat['MaTL'] ? 'category-active' : '' ?>">
                <?= htmlspecialchars($cat['TenTL']) ?>
            </a>
        <?php endforeach; ?>

        <h3>Lĩnh vực</h3>
        <?php foreach ($linhVuc as $lv): ?>
            <a href="index.php?lv=<?= $lv['MaLV'] ?>#books-section" 
               class="<?= $selected_lv == $lv['MaLV'] ? 'category-active' : '' ?>">
                <?= htmlspecialchars($lv['TenLV']) ?>
                <span>(<?= getBookCountByLinhVuc($lv['MaLV']) ?>)</span>
            </a>
        <?php endforeach; ?>
    </aside>

     <!-- SÁCH HIỂN THỊ -->
    <div class="content">
        <!-- Tiêu đề động -->
        <h2 class="section-title">
            <?php 
            if (isset($current_category)) {
                echo htmlspecialchars($current_category);
            } elseif (isset($current_linhvuc)) {
                echo htmlspecialchars($current_linhvuc);
            } else {
                echo "Sách mới nhất";
            }
            ?>
        </h2>
        
        <!-- Danh sách sách -->
        <div class="books-grid">
            <?php if (!empty($books_display)): ?>
                <?php foreach ($books_display as $book): ?>
                <a href="book-detail.php?id=<?= $book['MaDS'] ?>" class="book-card">
                    <img src="<?= "../assets/image/" . ($book['HinhAnh'] ?? '../assets/images/book-placeholder.jpg') ?>" 
                         alt="<?= htmlspecialchars($book['TenSach']) ?>">
                    <span><?= htmlspecialchars($book['TenSach']) ?></span>
                </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-books">Không tìm thấy sách nào trong danh mục này.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Kiểm tra nếu URL có #books-section
    if (window.location.hash === '#books-section') {
        setTimeout(function() {
            const element = document.getElementById('books-section');
            if (element) {
                element.scrollIntoView({ behavior: 'smooth' });
            }
        }, 100);
    }
    
    const filterLinks = document.querySelectorAll('.category-box a[href*="#books-section"]');
    filterLinks.forEach(link => {
        link.addEventListener('click', function() {
            setTimeout(function() {
                const targetElement = document.getElementById('books-section');
                if (targetElement) {
                    targetElement.scrollIntoView({ behavior: 'smooth' });
                }
            }, 50);
        });
    });
});
</script>
</body>
</html>