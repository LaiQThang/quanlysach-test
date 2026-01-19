<?php
require_once '../config.php';
requireRole(['ThuThu', 'Admin']);

$q = $_GET['q'] ?? '';
if (empty($q)) exit;

$query = "SELECT dg.*, tt.SoThe FROM DOC_GIA dg 
          LEFT JOIN THE_THU_VIEN tt ON dg.MaDG = tt.MaDG 
          WHERE dg.HoTen LIKE ? OR dg.MaDG LIKE ? OR dg.CCCD LIKE ? OR tt.SoThe LIKE ?
          ORDER BY dg.NgayDangKy DESC LIMIT 20";
$stmt = $pdo->prepare($query);
$searchTerm = "%$q%";
$stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
$results = $stmt->fetchAll();

if (empty($results)) {
    echo '<div class="empty-state">Không tìm thấy kết quả</div>';
} else {
    foreach ($results as $reader) {
        $statusClass = match($reader['TrangThaiDangKy']) {
            'DaDuyet' => 'status-approved',
            'ChoDuyet' => 'status-pending',
            'TuChoi' => 'status-rejected',
            default => ''
        };
        ?>
        <div style="padding: 15px; border: 1px solid #ddd; margin-bottom: 10px; border-radius: 6px; background: #fff;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <strong><?= htmlspecialchars($reader['HoTen']) ?></strong>
                    <div style="font-size: 14px; color: #666;">
                        Mã: <?= htmlspecialchars($reader['MaDG']) ?> 
                        | CCCD: <?= htmlspecialchars($reader['CCCD']) ?>
                        <?php if ($reader['SoThe']): ?> | Thẻ: <?= htmlspecialchars($reader['SoThe']) ?> <?php endif; ?>
                    </div>
                </div>
                <div>
                    <span class="status-badge <?= $statusClass ?>">
                        <?= $reader['TrangThaiDangKy'] ?>
                    </span>
                    <?php if ($reader['SoThe']): ?>
                        <a href="print_card.php?maDG=<?= $reader['MaDG'] ?>" target="_blank" 
                           class="btn btn-success" style="padding: 4px 8px; font-size: 12px;">
                            <i class="fas fa-print"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}
?>