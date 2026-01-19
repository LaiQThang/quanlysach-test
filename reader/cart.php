<?php
require_once '../config.php';
requireRole('DOCGIA');

$maDG = $_SESSION['MaDG'];

// Lấy hồ sơ độc giả
if (!isset($_SESSION['borrow_cart'])) {
    $_SESSION['borrow_cart'] = []; // chỉ lưu MaBS
}

/* ================== XÓA 1 SÁCH ================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    $maBS = $_POST['maBS'];

    $_SESSION['borrow_cart'] = array_values(
        array_filter($_SESSION['borrow_cart'], fn($bs) => $bs !== $maBS)
    );

    $_SESSION['success'] = "Đã xóa sách khỏi giỏ mượn";
    header("Location: cart.php");
    exit;
}

/* ================== XÓA TẤT CẢ ================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_all'])) {
    $_SESSION['borrow_cart'] = [];
    $_SESSION['success'] = "Đã xóa tất cả sách khỏi giỏ mượn";
    header("Location: cart.php");
    exit;
}

/* ================== TẠO PHIẾU MƯỢN ================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_borrow'])) {
    if (empty($_SESSION['borrow_cart'])) {
        $_SESSION['error'] = "Giỏ mượn trống!";
        header("Location: cart.php");
        exit;
    }

    $_SESSION['selected_for_borrow'] = $_SESSION['borrow_cart'];
    header("Location: borrow.php");
    exit;
}

/* ================== LẤY SÁCH TRONG GIỎ ================== */
$cartItems = [];

if (!empty($_SESSION['borrow_cart'])) {
    $maBSList = $_SESSION['borrow_cart'];
    $placeholders = implode(',', array_fill(0, count($maBSList), '?'));

    $sql = "
        SELECT 
            bs.MaBS,
            bs.TrangThai,
            bs.TinhTrang,
            ds.TenSach,
            ds.HinhAnh,
            ds.NamXuatBan,
            GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') AS TacGia
        FROM ban_sach bs
        JOIN dau_sach ds ON bs.MaDS = ds.MaDS
        LEFT JOIN viet_sach vs ON ds.MaDS = vs.MaDS
        LEFT JOIN tac_gia tg ON vs.MaTG = tg.MaTG
        WHERE bs.MaBS IN ($placeholders)
          AND bs.TrangThai = 'CoSan'
        GROUP BY bs.MaBS
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($maBSList);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ mượn - Thư viện</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .cart-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .cart-count {
            font-size: 0.875rem;
            color: #64748b;
        }
        
        .clear-all-btn {
            padding: 0.5rem 1rem;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .cart-items {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 1.5rem;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #e2e8f0;
            align-items: center;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .book-image {
            width: 80px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .book-info {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .book-title {
            font-weight: 600;
            color: #1e293b;
            font-size: 1.1rem;
        }
        
        .book-meta {
            font-size: 0.875rem;
            color: #64748b;
        }
        
        .book-status {
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
        }
        
        .status-available {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-unavailable {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .remove-btn {
            padding: 0.5rem 1rem;
            background: none;
            border: 1px solid #e2e8f0;
            color: #64748b;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
        }
        
        .remove-btn:hover {
            background: #fee2e2;
            color: #ef4444;
            border-color: #fecaca;
        }
        
        .cart-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 2rem;
            background: #f8fafc;
            border-top: 2px solid #e2e8f0;
        }
        
        .create-borrow-btn {
            padding: 1rem 2rem;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s;
        }
        
        .create-borrow-btn:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .create-borrow-btn:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            transform: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #64748b;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
        }
        
        .browse-books-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            margin-top: 1rem;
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
            <div class="cart-container">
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
                
                <div class="cart-header">
                    <div>
                        <h1 class="page-title">Giỏ mượn</h1>
                        <div class="cart-count"><?= count($cartItems) ?> sản phẩm</div>
                    </div>
                    
                    <?php if (!empty($cartItems)): ?>
                        <form method="POST">
                            <button type="submit" name="clear_all" class="clear-all-btn">
                                <i class="fas fa-trash"></i> Xóa tất cả
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                
                <?php if (empty($cartItems)): ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <h3>Giỏ mượn trống</h3>
                        <p>Bạn chưa thêm sách nào vào giỏ mượn.</p>
                        <a href="../public/search.php" class="browse-books-btn">
                            <i class="fas fa-book"></i> Duyệt sách
                        </a>
                    </div>
                <?php else: ?>
                    <div class="cart-items">
                        <?php foreach ($cartItems as $item): ?>
                            <div class="cart-item">
                                <img src="<?= htmlspecialchars("../assets/image/" . $item['HinhAnh'] ?: '../assets/image/book-default.jpg') ?>" 
                                     alt="<?= htmlspecialchars($item['TenSach']) ?>" 
                                     class="book-image">
                                
                                <div class="book-info">
                                    <div class="book-title"><?= htmlspecialchars($item['TenSach']) ?></div>
                                    <div class="book-meta">
                                        Mã sách: <?= htmlspecialchars($item['MaBS']) ?> | 
                                        Tác giả: <?= htmlspecialchars($item['TacGia']) ?> | 
                                        Năm: <?= htmlspecialchars($item['NamXuatBan']) ?>
                                    </div>
                                    <div class="book-meta">
                                        Ngày mượn: <?= date('d/m/Y') ?> | 
                                        Ngày trả dự kiến: <?= date('d/m/Y', strtotime('+30 days')) ?> (Hạn 30 ngày)
                                    </div>
                                    <div>
                                        <span class="book-status status-available">
                                            Có sẵn
                                        </span>
                                    </div>
                                </div>
                                
                                <form method="POST">
                                    <input type="hidden" name="maBS" value="<?= $item['MaBS'] ?>">
                                    <button type="submit" name="remove" class="remove-btn">
                                        <i class="fas fa-trash"></i> Xóa
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="cart-footer">
                            <div>
                                <strong>Tổng cộng:</strong> <?= count($cartItems) ?> quyển sách
                            </div>
                            <form method="POST">
                                <button type="submit" name="create_borrow" class="create-borrow-btn">
                                    <i class="fas fa-file-alt"></i> Tạo phiếu mượn
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php include '../includes/footer.php'; ?>
</body>
</html>

