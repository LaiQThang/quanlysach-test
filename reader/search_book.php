<?php
require_once '../config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$bookCode = $data['book_code'] ?? '';

if (!$bookCode) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT MaBS, TenSach FROM BAN_SACH bs JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS WHERE MaBS LIKE ?");
$stmt->execute(['%' . $bookCode . '%']);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($results);