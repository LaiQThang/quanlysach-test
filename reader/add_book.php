<?php
require_once '../config.php';


header('Content-Type: text/plain');

$data = json_decode(file_get_contents("php://input"), true);
$maBS = $data['book_code'] ?? '';

if (!$maBS) {
    echo "Mã bản sách không hợp lệ";
    exit;
}

$maDG = $_SESSION['username'] ?? null;
if (!$maDG) {
    echo "Chưa đăng nhập";
    exit;
}

/* Lấy số thẻ */
$stmt = $pdo->prepare("SELECT SoThe FROM THE_THU_VIEN WHERE MaDG = ?");
$stmt->execute([$maDG]);
$soThe = $stmt->fetchColumn();

if (!$soThe) {
    echo "Không tìm thấy thẻ thư viện";
    exit;
}

/* Kiểm tra sách tồn tại */
$stmt = $pdo->prepare("SELECT COUNT(*) FROM BAN_SACH WHERE MaBS = ?");
$stmt->execute([$maBS]);
if ($stmt->fetchColumn() == 0) {
    echo "Sách không tồn tại";
    exit;
}

/* Lấy phiếu mượn NHÁP */
$stmt = $pdo->prepare("
    SELECT MaPM FROM PHIEU_MUON
    WHERE SoThe = ? AND TrangThaiDuyet = 'NHAP'
");
$stmt->execute([$soThe]);
$maPM = $stmt->fetchColumn();

/* Nếu chưa có → tạo phiếu NHÁP */
if (!$maPM) {
    $stmt = $pdo->prepare("
        INSERT INTO PHIEU_MUON (SoThe, NgayMuon, TrangThaiDuyet)
        VALUES (?, CURDATE(), 'NHAP')
    ");
    $stmt->execute([$soThe]);
    $maPM = $pdo->lastInsertId();
}

/* Không cho thêm trùng sách */
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM CHI_TIET_MUON_TRA
    WHERE MaPM = ? AND MaBS = ?
");
$stmt->execute([$maPM, $maBS]);
if ($stmt->fetchColumn() > 0) {
    echo "Sách đã có trong phiếu mượn";
    exit;
}

/* Thêm sách vào chi tiết mượn */
$stmt = $pdo->prepare("
    INSERT INTO CHI_TIET_MUON_TRA (MaPM, MaBS, NgayHenTra)
    VALUES (?, ?, DATE_ADD(CURDATE(), INTERVAL 7 DAY))
");
$stmt->execute([$maPM, $maBS]);

echo "Đã thêm sách vào phiếu mượn";
