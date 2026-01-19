<?php require_once '../config.php'; $rules = getRules(); ?>
<!DOCTYPE html>
<html>
<head><title>Nội quy thư viện</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container" style="max-width:800px;margin:4rem auto;background:white;padding:3rem;border-radius:16px;box-shadow:0 20px 40px rgba(0,0,0,0.1);">
    <h1 style="text-align:center;color:#1e293b;margin-bottom:2rem;">📜 Nội quy thư viện</h1>
    
    <div style="background:#f8fafc;padding:2rem;border-radius:12px;margin-bottom:2rem;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:2rem;">
            <?php foreach($rules as $rule): ?>
            <div style="background:white;padding:1.5rem;border-radius:12px;box-shadow:0 4px 6px rgba(0,0,0,0.05);">
                <p style="color:#64748b;margin-top:0.5rem;"><?= $rule['MoTa'] ?></p>
                <div style="font-size:1.5rem;font-weight:bold;color:#10b981;"><?= number_format($rule['GiaTri'],0,',','.') ?> <?= $rule['DonVi'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div style="background:#fef3c7;padding:2rem;border-radius:12px;">
        <h2 style="color:#92400e;">⚠️ Các trường hợp phạt</h2>
        <ul style="line-height:1.8;color:#92400e;">
            <li>Trễ hạn: <strong><?= number_format($rules[4]['GiaTri'] ?? 5000) ?>đ/ngày</strong></li>
            <li>Hư hỏng: <strong><?= number_format($rules[5]['GiaTri'] ?? 30000) ?>đ/quyển</strong></li>
            <li>Mất sách: <strong><?= $rules[6]['GiaTri'] ?? 150 ?>% giá sách</strong></li>
        </ul>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
</body>
</html>
