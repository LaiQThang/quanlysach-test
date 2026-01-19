<?php
require_once '../config.php';
requireRole('DOCGIA');

$maDG = $_SESSION['MaDG'];

// Lấy hồ sơ độc giả
$profile = getReaderProfile($maDG);

// Lấy số thẻ
$soThe = $pdo->query("SELECT SoThe FROM THE_THU_VIEN WHERE MaDG = '$maDG'")->fetchColumn();

// Lấy thông tin tiền phạt tổng
$stmt = $pdo->prepare("
    SELECT 
        SUM(ctmt.TienPhatTreHan) as TongPhat,
        tv.SoTienCoc,
        SUM(CASE WHEN gd.LoaiGiaoDich = 'DongPhat' THEN gd.SoTien ELSE 0 END) as TongDaDong
    FROM THE_THU_VIEN tv
    LEFT JOIN PHIEU_MUON pm ON tv.SoThe = pm.SoThe
    LEFT JOIN CHI_TIET_MUON_TRA ctmt ON pm.MaPM = ctmt.MaPM AND ctmt.NgayTraThucTe IS NOT NULL
    LEFT JOIN GIAO_DICH gd ON tv.SoThe = gd.SoThe AND gd.LoaiGiaoDich = 'DongPhat'
    WHERE tv.MaDG = ?
");
$stmt->execute([$maDG]);
$fines = $stmt->fetch(PDO::FETCH_ASSOC);

$tongPhat = $fines['TongPhat'] ?? 0;
$tongDaDong = $fines['TongDaDong'] ?? 0;
$tienConNo = $tongPhat - $tongDaDong;

// Lấy lịch sử giao dịch
$stmt = $pdo->prepare("
    SELECT gd.*, nv.HoTen as TenNV
    FROM GIAO_DICH gd
    LEFT JOIN NHAN_VIEN nv ON gd.MaNV = nv.MaNV
    WHERE gd.SoThe = ?
    ORDER BY gd.NgayGiaoDich DESC
");
$stmt->execute([$soThe]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Phạt và giao dịch - Thư viện</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .fines-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .summary-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .card-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        
        .card-title {
            font-size: 0.875rem;
            color: #64748b;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .card-value {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .value-positive {
            color: #22c55e;
        }
        
        .value-negative {
            color: #ef4444;
        }
        
        .value-neutral {
            color: #2563eb;
        }
        
        .transactions-section {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
        
        .section-title {
            font-size: 1.25rem;
            color: #1e293b;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .transactions-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .transaction-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
            padding: 1rem 1.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            align-items: center;
        }
        
        .transaction-type {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .type-deposit {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .type-fine {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .type-refund {
            background: #dcfce7;
            color: #166534;
        }
        
        .transaction-amount {
            font-weight: 600;
            text-align: right;
        }
        
        .amount-positive {
            color: #22c55e;
        }
        
        .amount-negative {
            color: #ef4444;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #64748b;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
        }
        
        .pay-fine-btn {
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
            margin: 2rem auto 0;
            transition: all 0.2s;
        }
        
        .pay-fine-btn:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .pay-fine-btn:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            transform: none;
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
            <div class="fines-container">
                <h1 class="page-title">Phạt và giao dịch</h1>
                
                <div class="summary-cards">
                    <div class="summary-card">
                        <div class="card-icon" style="color: #ef4444;">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="card-title">Tổng tiền phạt</div>
                        <div class="card-value value-negative">
                            <?= number_format($tongPhat, 0, ',', '.') ?>đ
                        </div>
                    </div>
                    
                    <div class="summary-card">
                        <div class="card-icon" style="color: #22c55e;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="card-title">Đã thanh toán</div>
                        <div class="card-value value-positive">
                            <?= number_format($tongDaDong, 0, ',', '.') ?>đ
                        </div>
                    </div>
                    
                    <div class="summary-card">
                        <div class="card-icon" style="color: #f59e0b;">
                            <i class="fas fa-balance-scale"></i>
                        </div>
                        <div class="card-title">Còn nợ</div>
                        <div class="card-value" style="color: <?= $tienConNo > 0 ? '#ef4444' : '#22c55e' ?>;">
                            <?= number_format($tienConNo, 0, ',', '.') ?>đ
                        </div>
                    </div>
                </div>
                
                <?php if ($tienConNo > 0): ?>
                    <div style="text-align: center;">
                        <button class="pay-fine-btn" onclick="showPaymentModal()">
                            <i class="fas fa-credit-card"></i> Thanh toán phạt
                        </button>
                    </div>
                <?php endif; ?>
                
                <div class="transactions-section" style="margin-top: 2rem;">
                    <h3 class="section-title">Lịch sử giao dịch</h3>
                    
                    <?php if (empty($transactions)): ?>
                        <div class="empty-state">
                            <i class="fas fa-receipt"></i>
                            <h3>Không có giao dịch</h3>
                            <p>Bạn chưa có giao dịch nào.</p>
                        </div>
                    <?php else: ?>
                        <div class="transactions-list">
                            <?php foreach ($transactions as $transaction): ?>
                                <div class="transaction-item">
                                    <div>
                                        <div style="font-weight: 500; color: #1e293b;">
                                            <?= htmlspecialchars($transaction['TenNV'] ?? 'Hệ thống') ?>
                                        </div>
                                        <div style="font-size: 0.875rem; color: #64748b;">
                                            <?= date('d/m/Y H:i', strtotime($transaction['NgayGiaoDich'])) ?>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <span class="transaction-type type-<?= strtolower($transaction['LoaiGiaoDich']) ?>">
                                            <?= match($transaction['LoaiGiaoDich']) {
                                                'NopCoc' => 'Nộp cọc',
                                                'DongPhat' => 'Đóng phạt',
                                                'HoanCoc' => 'Hoàn cọc',
                                                default => $transaction['LoaiGiaoDich']
                                            } ?>
                                        </span>
                                    </div>
                                    
                                    <div>
                                        <?= htmlspecialchars($transaction['MaGD']) ?>
                                    </div>
                                    
                                    <div>
                                        <?= htmlspecialchars($transaction['TenNV'] ?? 'Hệ thống') ?>
                                    </div>
                                    
                                    <div class="transaction-amount <?= $transaction['LoaiGiaoDich'] === 'HoanCoc' ? 'amount-positive' : 'amount-negative' ?>">
                                        <?= number_format($transaction['SoTien'], 0, ',', '.') ?>đ
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal thanh toán -->
    <div id="paymentModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 16px; padding: 2rem; width: 400px; max-width: 90%;">
            <h3 style="margin-bottom: 1.5rem;">Thanh toán phạt</h3>
            
            <div style="margin-bottom: 1.5rem;">
                <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem;">Số tiền còn nợ</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: #ef4444;">
                    <?= number_format($tienConNo, 0, ',', '.') ?>đ
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button onclick="hidePaymentModal()" style="flex: 1; padding: 0.75rem; border: 1px solid #e2e8f0; background: none; border-radius: 8px; cursor: pointer;">
                    Hủy
                </button>
                <button onclick="processPayment()" style="flex: 1; padding: 0.75rem; background: #2563eb; color: white; border: none; border-radius: 8px; cursor: pointer;">
                    Thanh toán
                </button>
            </div>
        </div>
    </div>
    </section>
<?php include '../includes/footer.php'; ?>
    <script>
        function showPaymentModal() {
            document.getElementById('paymentModal').style.display = 'flex';
        }
        
        function hidePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }
        
        function processPayment() {
            // Gửi yêu cầu thanh toán qua AJAX
            fetch('process_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'amount=<?= $tienConNo ?>'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Thanh toán thành công!');
                    location.reload();
                } else {
                    alert('Có lỗi xảy ra: ' + data.message);
                }
            })
            .catch(error => {
                alert('Có lỗi xảy ra!');
            });
        }
        
        // Đóng modal khi click ra ngoài
        document.getElementById('paymentModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hidePaymentModal();
            }
        });
    </script>
</body>
</html>