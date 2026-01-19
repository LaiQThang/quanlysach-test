// Sau khi UPDATE TrangThaiDuyet = 'DaDuyet'

// Lấy MaDG
$stmt = $pdo->prepare("
    SELECT t.MaDG
    FROM PHIEU_MUON pm
    JOIN THE_THU_VIEN t ON pm.SoThe = t.SoThe
    WHERE pm.MaPM = ?
");
$stmt->execute([$maPM]);
$maDG = $stmt->fetchColumn();

// Thêm thông báo
$tieuDe = 'Phiếu mượn được duyệt';
$noiDung = "📚 Phiếu mượn #$maPM đã được duyệt. Bạn có thể đến thư viện nhận sách.";

$stmt = $pdo->prepare("
    INSERT INTO THONG_BAO (MaDG, TieuDe, NoiDung, TrangThai, ThoiGian)
    VALUES (?, ?, ?, 'ChuaXem', NOW())
");
$stmt->execute([$maDG, $tieuDe, $noiDung]);
