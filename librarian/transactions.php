<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$filter = $_GET;
$transactions = [];

$transactions = searchGiaoDich($pdo, $filter);

// THỐNG KÊ
$stats = getThongKeGiaoDich($pdo, $filter['from'] ?? null, $filter['to'] ?? null);

// INFO NV hiện tại
$stmtNV = $pdo->prepare("SELECT HoTen FROM NHAN_VIEN WHERE MaNV = ?");
$stmtNV->execute([$_SESSION['user_id']]);
$nvHienTai = $stmtNV->fetchColumn();
?>
<!DOCTYPE html>
<html>
<head>
    <title>💰 Quản lý giao dịch</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .action-buttons { display: flex; gap: 1rem; margin-bottom: 2rem; }
        .quick-actions { 
            display: flex; gap: 1rem; flex-wrap: wrap; 
            background: white; padding: 20px; border-radius: 12px; margin-bottom: 2rem;
        }
        .quick-btn { 
            padding: 12px 24px; border: 2px solid #e2e8f0; border-radius: 10px; 
            text-decoration: none; font-weight: 600; transition: all 0.3s ease;
        }
        .quick-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .quick-btn.primary { background: #b00020; color: white; border-color: #b00020; }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1>💰 Quản lý giao dịch</h1>
            <div style="font-size: 1.1em; color: #64748b;">
                👤 <?= htmlspecialchars($nvHienTai) ?> | 📅 <?= date('d/m/Y H:i') ?>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="quick-actions">
            <a href="cong-no.php" class="quick-btn primary">📊 Xem công nợ độc giả</a>
            <a href="tao-giao-dich.php" class="quick-btn">💳 Tạo giao dịch mới</a>
            <a href="hoan-coc.php" class="quick-btn">↩️ Hoàn cọc thẻ</a>
            <a href="giao-dich.php#print-all" class="quick-btn" onclick="printAll()">🖨️ In tất cả</a>
        </div>

        <!-- FILTER FORM -->
        <div style="background: white; padding: 24px; border-radius: 12px; margin-bottom: 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <form method="GET">
                <div class="filter-grid">
                    <input type="text" name="keyword" placeholder="🔍 Tên độc giả/Mã GD..." value="<?= htmlspecialchars($filter['keyword'] ?? '') ?>">
                    <input type="text" name="maDG" placeholder="Mã DG (DG001...)" value="<?= htmlspecialchars($filter['maDG'] ?? '') ?>">
                    <select name="loai">
                        <option value="">Tất cả loại GD</option>
                        <option value="NopCoc" <?= ($filter['loai'] ?? '') == 'NopCoc' ? 'selected' : '' ?>>💰 Nộp cọc</option>
                        <option value="DongPhat" <?= ($filter['loai'] ?? '') == 'DongPhat' ? 'selected' : '' ?>>⚠️ Đóng phạt</option>
                        <option value="HoanCoc" <?= ($filter['loai'] ?? '') == 'HoanCoc' ? 'selected' : '' ?>>↩️ Hoàn cọc</option>
                    </select>
                    <input type="date" name="from" value="<?= htmlspecialchars($filter['from'] ?? '') ?>">
                    <input type="date" name="to" value="<?= htmlspecialchars($filter['to'] ?? '') ?>">
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" class="btn-primary" style="flex: 1; padding: 12px;">🔍 Lọc ngay</button>
                        <a href="transactions.php" class="btn" style="padding: 12px 16px;">🧹 Xóa filter</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- STATS CARDS -->
        <div class="stats-grid">
            <?php foreach(['NopCoc','DongPhat','HoanCoc'] as $type):
                $stat = array_values(array_filter($stats, fn($s)=>$s['LoaiGiaoDich']==$type))[0] ?? ['SoLuong'=>0,'TongTien'=>0];
                $color = $type=='NopCoc' ? '#10b981' : ($type=='DongPhat' ? '#ef4444' : '#3b82f6');
            ?>
            <div class="stat-card" style="border-left: 5px solid <?= $color ?>;">
                <div class="stat-number" style="color: <?= $color ?>;"><?= number_format($stat['TongTien'] ?? 0) ?>đ</div>
                <div style="font-size: 0.95em; font-weight: 600;"><?= 
                    $type=='NopCoc' ? 'Nộp cọc thẻ' : 
                    ($type=='DongPhat' ? 'Đóng phạt' : 'Hoàn cọc')
                ?></div>
                <div style="font-size: 0.85em; color: #64748b;">
                    <?= $stat['SoLuong'] ?? 0 ?> giao dịch
                </div>
            </div>
            <?php endforeach; ?>
            <div class="stat-card">
                <div class="stat-number"><?= count($transactions) ?></div>
                <div>Hiển thị</div>
                <div style="font-size: 0.85em; color: #64748b;">Kết quả hiện tại</div>
            </div>
        </div>

        <!-- TABLE GIAO DỊCH -->
        <div style="background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <div style="padding: 20px; border-bottom: 1px solid #e2e8f0; background: #f8fafc;">
                <strong><?= count($transactions) ?> giao dịch</strong> 
                <?php if (!empty($filter)): ?>
                (đã lọc theo: <?= implode(', ', array_filter($filter, fn($v)=>$v)) ?>)
                <?php endif; ?>
            </div>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr style="background: #f8fafc;">
                            <th style="width: 140px;">Mã GD</th>
                            <th>Độc giả</th>
                            <th style="width: 120px;">Loại GD</th>
                            <th style="width: 140px;">Số tiền</th>
                            <th style="width: 140px;">Thời gian</th>
                            <th style="width: 120px;">NV lập</th>
                            <th style="width: 100px;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 4rem; color: #64748b;">
                                <div style="font-size: 1.5em; margin-bottom: 1rem;">📭</div>
                                Không có giao dịch nào
                            </td>
                        </tr>
                        <?php else: foreach($transactions as $gd): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="font-family: monospace; font-weight: 600;"><code><?= htmlspecialchars($gd['MaGD']) ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($gd['HoTen']) ?></strong><br>
                                <small style="color: #64748b;"><?= $gd['MaDG'] ?></small>
                            </td>
                            <td>
                                <span style="padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 0.85em; 
                                    background: <?= 
                                        $gd['LoaiGiaoDich']=='NopCoc' ? '#d1fae5' : 
                                        ($gd['LoaiGiaoDich']=='DongPhat' ? 'fee2e2' : 'dbeafe') ?>; 
                                    color: <?= 
                                        $gd['LoaiGiaoDich']=='NopCoc' ? '#047857' : 
                                        ($gd['LoaiGiaoDich']=='DongPhat' ? 'dc2626' : '1d4ed8') ?>;">
                                    <?= $gd['LoaiGiaoDich'] ?>
                                </span>
                            </td>
                            <td style="font-weight: 700; color: #059669; font-size: 1.1em;">
                                <?= number_format($gd['SoTien']) ?>đ
                            </td>
                            <td style="white-space: nowrap;">
                                <?= date('d/m/y<br>H:i', strtotime($gd['NgayGiaoDich'])) ?>
                            </td>
                            <td><?= htmlspecialchars($gd['NVLapHD'] ?? 'Hệ thống') ?></td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <a href="hoa-don.php?magd=<?= $gd['MaGD'] ?>" target="_blank" 
                                       class="btn" style="padding: 6px 12px; font-size: 0.85em;">🖨️ In</a>
                                    <a href="chi-tiet-gd.php?magd=<?= $gd['MaGD'] ?>" 
                                       class="btn" style="padding: 6px 12px; font-size: 0.85em; background: #f3f4f6;">📋 Chi tiết</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function printAll() {
    window.open('hoa-don.php?print=all&from=<?= $filter['from'] ?? '' ?>&to=<?= $filter['to'] ?? '' ?>', '_blank');
}
</script>
</body>
</html>
