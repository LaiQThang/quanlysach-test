<?php
require_once '../config.php';

$maDS = $_GET['id'] ?? '';
if (!$maDS) {
    header('Location: index.php');
    exit;
}

// Lấy thông tin đầu sách
$stmt = $pdo->prepare("
    SELECT ds.*, 
           nxb.TenNXB, 
           GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') AS TacGia,
           COUNT(DISTINCT bs.MaBS) AS SoBanCoSan
    FROM DAU_SACH ds
    LEFT JOIN NHA_XUAT_BAN nxb ON ds.MaNXB = nxb.MaNXB
    LEFT JOIN VIET_SACH vs ON ds.MaDS = vs.MaDS
    LEFT JOIN TAC_GIA tg ON vs.MaTG = tg.MaTG
    LEFT JOIN BAN_SACH bs ON ds.MaDS = bs.MaDS AND bs.TrangThai = 'CoSan'
    WHERE ds.MaDS = ?
    GROUP BY ds.MaDS
");
$stmt->execute([$maDS]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$book) {
    header('Location: index.php');
    exit;
}

// Lấy danh sách bản sách của đầu sách
$stmtBS = $pdo->prepare("SELECT * FROM BAN_SACH WHERE MaDS = ?");
$stmtBS->execute([$maDS]);
$banSach = $stmtBS->fetchAll(PDO::FETCH_ASSOC);

// Xử lý khi form được submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedBooks = $_POST['MaBS'] ?? [];
    $action = $_POST['action'] ?? '';
    
    // Kiểm tra đăng nhập

    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ../public/login.php');
        exit;
    }
    
    if (getUserRole() !== 'DOCGIA') {
        $_SESSION['error'] = 'Chỉ độc giả mới được mượn sách';
        header("Location: ?id=$maDS");
        exit;
    }
    
    
    if (empty($selectedBooks)) {
        $_SESSION['error'] = "Vui lòng chọn ít nhất một quyển sách";
        header("Location: ?id=$maDS");
        exit;
    }
    
    if ($action === 'muon_ngay') {
        $_SESSION['selected_for_borrow'] = $selectedBooks;
        header('Location: ../reader/borrow.php');
        exit;
        
    } elseif ($action === 'gio_muon') {
        // Thêm vào giỏ mượn (DB và session)
        if (empty($selectedBooks)) {
            $_SESSION['error'] = "Vui lòng chọn ít nhất một quyển sách để thêm vào giỏ!";
            header("Location: ?id=$maDS");
            exit;
        }
        
        $maDG = $_SESSION['MaDG'];
        
        if (!isset($_SESSION['borrow_cart'])) {
            $_SESSION['borrow_cart'] = [];
        }
        
        $addedCount = 0;
        foreach ($selectedBooks as $maBS) {
            // Kiểm tra xem sách đã có trong giỏ chưa
            $exists = false;
            foreach ($_SESSION['borrow_cart'] as $item) {
                if ($item['maBS'] === $maBS) {
                    $exists = true;
                    break;
                }
            }
            
            if (!$exists) {
                
                
                // Lấy thông tin bản sách để lưu vào session
                $stmt = $pdo->prepare("SELECT bs.*, ds.TenSach FROM BAN_SACH bs 
                                      JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS 
                                      WHERE bs.MaBS = ?");
                $stmt->execute([$maBS]);
                $bookInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($bookInfo) {
                    $_SESSION['borrow_cart'][] = [
                        'maBS' => $maBS,
                        'tenSach' => $bookInfo['TenSach'],
                        'tinhTrang' => $bookInfo['TinhTrang']
                    ];
                    $addedCount++;
                }
            }
        }
        
        $_SESSION['success'] = "Đã thêm $addedCount quyển sách vào giỏ mượn";
        header("Location: ../reader/cart.php");
        exit;
    }
}

// Kiểm tra thông báo
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($book['TenSach']) ?> - Thư viện</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .book-detail-wrapper {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #f1f5f9;
            color: #334155;
            border-radius: 8px;
            text-decoration: none;
            margin-bottom: 2rem;
            transition: all 0.2s;
        }
        
        .back-link:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }
        
        .book-detail-card {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 3rem;
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .book-cover {
            position: relative;
            height: 450px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .book-cover:hover img {
            transform: scale(1.05);
        }
        
        .book-info h1 {
            font-size: 2.5rem;
            color: #1e293b;
            margin: 0 0 0.5rem 0;
            line-height: 1.2;
        }
        
        .author {
            font-size: 1.25rem;
            color: #64748b;
            margin-bottom: 2rem;
            font-style: italic;
        }
        
        .meta {
            background: #f8fafc;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .meta div {
            margin-bottom: 0.75rem;
            display: flex;
        }
        
        .meta div:last-child {
            margin-bottom: 0;
        }
        
        .meta b {
            min-width: 150px;
            color: #475569;
        }
        
        .summary {
            margin-bottom: 3rem;
        }
        
        .summary h3 {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .summary p {
            line-height: 1.8;
            color: #475569;
            font-size: 1.1rem;
        }
        
        .copy-box {
            border-top: 2px solid #e2e8f0;
            padding-top: 2rem;
        }
        
        .copy-box h3 {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 1.5rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        thead {
            background: #f1f5f9;
        }
        
        th {
            padding: 1.25rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: #334155;
            border-bottom: 2px solid #e2e8f0;
        }
        
        td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        tr:hover {
            background: #f8fafc;
        }
        
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge.available {
            background: #dcfce7;
            color: #166534;
        }
        
        .badge.borrowed {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .btn-outline, .btn-primary {
            padding: 1rem 2rem;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            border: 2px solid;
        }
        
        .btn-outline {
            background: white;
            color: #2563eb;
            border-color: #2563eb;
        }
        
        .btn-outline:hover {
            background: #eff6ff;
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }
        
        .btn-primary:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border-left: 4px solid #22c55e;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        
        @media (max-width: 1024px) {
            .book-detail-card {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .book-cover {
                height: 350px;
                max-width: 250px;
                margin: 0 auto;
            }
        }
        
        @media (max-width: 768px) {
            .actions {
                flex-direction: column;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<div class="book-detail-wrapper">

    <a href="search.php" class="back-link">
        <i class="fas fa-arrow-left"></i> Quay lại danh sách
    </a>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="book-detail-card">

        <!-- ẢNH -->
        <div class="book-cover">
            <img src="<?= "../assets/image/" . $book['HinhAnh'] ?: '../assets/image/logo.png' ?>" alt="<?= htmlspecialchars($book['TenSach']) ?>">
        </div>

        <!-- THÔNG TIN -->
        <div class="book-info">
            <h1><?= htmlspecialchars($book['TenSach']) ?></h1>
            <p class="author"><?= htmlspecialchars($book['TacGia']) ?></p>

            <div class="meta">
                <div><b>Lĩnh vực:</b> Chưa cập nhật</div>
                <div><b>Thể loại:</b> Chưa cập nhật</div>
                <div><b>Năm xuất bản:</b> <?= $book['NamXuatBan'] ?></div>
                <div><b>Số trang:</b> <?= $book['SoTrang'] ?></div>
                <div><b>Giá sách:</b> <?= number_format($book['GiaSach']) ?>đ</div>
                <div><b>Số bản có sẵn:</b> <?= $book['SoBanCoSan'] ?> quyển</div>
            </div>

            <div class="summary">
                <h3>Tóm tắt</h3>
                <p><?= nl2br(htmlspecialchars($book['TomTat'] ?: 'Chưa có tóm tắt')) ?></p>
            </div>

            <!-- DANH SÁCH BẢN SÁCH -->
            <form method="post" id="borrowForm">
                <input type="hidden" name="MaDS" value="<?= $maDS ?>">

                <div class="copy-box">
                    <h3>Danh sách bản sách</h3>

                    <table>
                        <thead>
                            <tr>
                                <th style="width: 60px;">Chọn</th>
                                <th>Mã quyển</th>
                                <th>Tình trạng</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($banSach)): ?>
                                <?php foreach ($banSach as $bs): ?>
                                    <tr>
                                        <td>
                                            <?php if ($bs['TrangThai'] == 'CoSan'): ?>
                                                <input type="checkbox" 
                                                       name="MaBS[]" 
                                                       value="<?= $bs['MaBS'] ?>"
                                                       onchange="updateSelectedCount()">
                                            <?php else: ?>
                                                <input type="checkbox" disabled>
                                            <?php endif; ?>
                                        </td>
                                        <td><code><?= $bs['MaBS'] ?></code></td>
                                        <td>
                                            <?php 
                                            $statusClass = match($bs['TinhTrang']) {
                                                'Moi' => 'badge available',
                                                'Tot' => 'badge available',
                                                default => 'badge borrowed'
                                            };
                                            ?>
                                            <span class="<?= $statusClass ?>">
                                                <?= htmlspecialchars($bs['TinhTrang']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($bs['TrangThai'] == 'CoSan'): ?>
                                                <span class="badge available">
                                                    <i class="fas fa-check-circle"></i> Có sẵn
                                                </span>
                                            <?php else: ?>
                                                <span class="badge borrowed">
                                                    <i class="fas fa-times-circle"></i> 
                                                    <?= match($bs['TrangThai']) {
                                                        'DangMuon' => 'Đang mượn',
                                                        'Mat' => 'Đã mất',
                                                        'BaoTri' => 'Bảo trì',
                                                        default => $bs['TrangThai']
                                                    } ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; color: #64748b;">
                                        <i class="fas fa-book"></i> Không có bản sách nào
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div id="selectedCount" style="margin-bottom: 1rem; color: #2563eb; font-weight: 600;">
                        Đã chọn: 0 quyển
                    </div>

                    <!-- NÚT -->
                    <div class="actions">
                        <?php if (!isLoggedIn()): ?>
                            <a href="../public/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="btn-outline">
                                <i class="fas fa-sign-in-alt"></i> Đăng nhập để mượn
                            </a>
                            <?php elseif (getUserRole() == 'DOCGIA'): ?>
                            <button type="submit" name="action" value="muon_ngay" class="btn-outline" id="btnBorrowNow">
                                <i class="fas fa-bolt"></i> Mượn ngay
                            </button>
                            <button type="submit" name="action" value="gio_muon" class="btn-primary" id="btnAddToCart">
                                <i class="fas fa-cart-plus"></i> Thêm vào giỏ
                            </button>
                        <?php else: ?>
                            <div style="color: #64748b; font-style: italic;">
                                <i class="fas fa-info-circle"></i> Chỉ độc giả mới có thể mượn sách
                            </div>
                        <?php endif; ?>
                    </div>
                    
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    function updateSelectedCount() {
        const checkboxes = document.querySelectorAll('input[name="MaBS[]"]:checked:not(:disabled)');
        const count = checkboxes.length;
        document.getElementById('selectedCount').textContent = `Đã chọn: ${count} quyển`;
        
        // Cập nhật trạng thái nút
        const btnBorrowNow = document.getElementById('btnBorrowNow');
        const btnAddToCart = document.getElementById('btnAddToCart');
        
        if (count === 0) {
            if (btnBorrowNow) btnBorrowNow.disabled = true;
            if (btnAddToCart) btnAddToCart.disabled = true;
        } else {
            if (btnBorrowNow) btnBorrowNow.disabled = false;
            if (btnAddToCart) btnAddToCart.disabled = false;
        }
    }
    
    // Kiểm tra đăng nhập khi submit
    document.getElementById('borrowForm').addEventListener('submit', function(e) {
        const checkboxes = document.querySelectorAll('input[name="MaBS[]"]:checked:not(:disabled)');
        
        if (checkboxes.length === 0) {
            e.preventDefault();
            alert('Vui lòng chọn ít nhất một quyển sách');
            return;
        }
    });
    
    // Khởi tạo
    document.addEventListener('DOMContentLoaded', updateSelectedCount);
</script>
</body>
</html>