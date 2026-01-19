<?php
require_once '../config.php';
requireRole('DOCGIA');

$maDG = $_SESSION['MaDG'];

/* ================== ĐÁNH DẤU 1 THÔNG BÁO ĐÃ ĐỌC ================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'], $_POST['maTB'])) {
    $stmt = $pdo->prepare("
        UPDATE THONG_BAO
        SET TrangThai = 'DaXem'
        WHERE MaTB = ? AND MaDG = ?
    ");
    $stmt->execute([$_POST['maTB'], $maDG]);

    header('Location: notifications.php');
    exit;
}

/* ================== ĐÁNH DẤU TẤT CẢ ĐÃ ĐỌC ================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $stmt = $pdo->prepare("
        UPDATE THONG_BAO
        SET TrangThai = 'DaXem'
        WHERE MaDG = ?
    ");
    $stmt->execute([$maDG]);

    header('Location: notifications.php');
    exit;
}

/* ================== LẤY DANH SÁCH THÔNG BÁO ================== */
$stmt = $pdo->prepare("
    SELECT MaTB, TieuDe, NoiDung, TrangThai, NgayTao
    FROM THONG_BAO
    WHERE MaDG = ?
      AND TrangThai != 'An'
    ORDER BY NgayTao DESC
");
$stmt->execute([$maDG]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================== ĐẾM CHƯA ĐỌC ================== */
$unreadCount = 0;
foreach ($notifications as $n) {
    if ($n['TrangThai'] === 'ChuaXem') {
        $unreadCount++;
    }
}

/* ================== LẤY PROFILE ĐỘC GIẢ ================== */
$stmt = $pdo->prepare("
    SELECT *
    FROM DOC_GIA
    WHERE MaDG = ?
");
$stmt->execute([$maDG]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thông báo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .notifications-container { max-width: 800px; margin: 0 auto; }
        .notifications-header {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;
        }
        .notifications-count {
            background: #2563eb; color: #fff; padding: 4px 12px;
            border-radius: 20px; font-size: 14px; font-weight: 600;
        }
        .mark-all-read-btn {
            background: #22c55e; color: #fff; border: none;
            padding: 8px 14px; border-radius: 8px; cursor: pointer;
            margin-left: 12px;
        }
        .notification-item {
            background: #fff; border-radius: 12px; padding: 20px;
            margin-bottom: 16px; border-left: 4px solid;
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }
        .notification-item.unread {
            border-left-color: #2563eb; background: #eff6ff;
        }
        .notification-item.read { border-left-color: #cbd5e1; }
        .notification-header {
            display: flex; justify-content: space-between; margin-bottom: 8px;
        }
        .notification-title { font-size: 18px; font-weight: 600; color: #1e293b; }
        .notification-time { font-size: 13px; color: #64748b; }
        .notification-content { color: #475569; line-height: 1.6; margin-bottom: 12px; }
        .mark-read-btn {
            background: #22c55e; color: #fff; border: none;
            padding: 6px 12px; border-radius: 6px; cursor: pointer;
            font-size: 13px;
        }
        .empty-state {
            text-align: center; padding: 60px 20px; color: #64748b;
        }
    </style>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="dashboard-container">

<?php 
    $stmt = $pdo->prepare("
    SELECT dg.*
    FROM DOC_GIA dg
    JOIN TAI_KHOAN tk ON dg.MaTK = tk.MaTK
    WHERE tk.MaTK = ?
");
$stmt->execute([$maTK]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
include '../includes/sidebar-reader.php'; 
?>

<div class="main-content">
    <div class="notifications-container">

        <div class="notifications-header">
            <h1>🔔 Thông báo</h1>
            <div>
                <?php if ($unreadCount > 0): ?>
                    <span class="notifications-count"><?= $unreadCount ?> mới</span>
                    <form method="POST" action="notifications.php" style="display:inline">
                        <button type="submit" name="mark_all_read" class="mark-all-read-btn">
                            Đánh dấu tất cả đã đọc
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <h3>📭 Không có thông báo</h3>
                <p>Bạn chưa có thông báo nào.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="notification-item <?= $notif['TrangThai'] === 'ChuaXem' ? 'unread' : 'read' ?>">
                    <div class="notification-header">
                        <div class="notification-title">
                            <?= htmlspecialchars($notif['TieuDe']) ?>
                        </div>
                        <div class="notification-time">
                            <?= date('d/m/Y H:i', strtotime($notif['NgayTao'])) ?>
                        </div>
                    </div>

                    <div class="notification-content">
                        <?= nl2br(htmlspecialchars($notif['NoiDung'])) ?>
                    </div>

                    <?php if ($notif['TrangThai'] === 'ChuaXem'): ?>
                        <form method="POST" action="notifications.php">
                            <input type="hidden" name="maTB" value="<?= $notif['MaTB'] ?>">
                            <button type="submit" name="mark_read" class="mark-read-btn">
                                Đánh dấu đã đọc
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>
