<?php
require_once '../config.php';

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['NhanVienSach', 'Admin'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'add_genre') {
    header('Content-Type: application/json');
    try {
        $tenTL = trim($_POST['tentl'] ?? '');

        if (empty($tenTL)) {
            throw new Exception("Tên thể loại không được để trống");
        }

        // Check for duplicate (case-insensitive)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM THE_LOAI WHERE LOWER(TenTL) = LOWER(?)");
        $stmt->execute([$tenTL]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Thể loại '$tenTL' đã tồn tại!");
        }

        // Generate MaTL (TL...)
        $stmt = $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaTL, 3) AS UNSIGNED)), 0) + 1 FROM THE_LOAI");
        $nextNum = $stmt->fetchColumn();
        $maTL = 'TL' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        // Insert
        $stmt = $pdo->prepare("INSERT INTO THE_LOAI (MaTL, TenTL) VALUES (?, ?)");
        $stmt->execute([$maTL, $tenTL]);

        echo json_encode([
            'success' => true,
            'data' => [
                'MaTL' => $maTL,
                'TenTL' => $tenTL
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
