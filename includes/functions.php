<?php
function getBooks($limit = 6, $maLV = null) {
    global $pdo;

    $sql = "
        SELECT 
            ds.*,
            GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') AS TacGia,
            COUNT(DISTINCT bs.MaBS) AS SoBanCoSan
        FROM DAU_SACH ds
        JOIN THE_LOAI tl ON ds.MaTL = tl.MaTL
        JOIN LINH_VUC lv ON tl.MaLV = lv.MaLV
        LEFT JOIN VIET_SACH vs ON ds.MaDS = vs.MaDS
        LEFT JOIN TAC_GIA tg ON vs.MaTG = tg.MaTG
        LEFT JOIN BAN_SACH bs 
            ON ds.MaDS = bs.MaDS AND bs.TrangThai = 'CoSan'
        WHERE ds.TrangThai = 'HoatDong'
    ";

    $params = [];

    if ($maLV) {
        $sql .= " AND lv.MaLV = ?";
        $params[] = $maLV;
    }

    $sql .= "
        GROUP BY ds.MaDS
        ORDER BY ds.NgayNhap DESC
        LIMIT ?
    ";
    $params[] = (int)$limit;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT tl.*, COUNT(DISTINCT ds.MaDS) AS SoSach
                        FROM THE_LOAI tl
                        JOIN THE_LOAI_DAU_SACH tlds ON tl.MaTL = tlds.MaTL
                        JOIN DAU_SACH ds ON ds.MaDS = tlds.MaDS
                        GROUP BY tl.MaTL
                        HAVING SoSach > 0
                        ORDER BY tl.TenTL
                        ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getLinhVuc() {
    global $pdo;

    $stmt = $pdo->query("
        SELECT 
            lv.*, 
            COUNT(DISTINCT ds.MaDS) AS SoSach
        FROM LINH_VUC lv
        JOIN THE_LOAI tl ON lv.MaLV = tl.MaLV
        JOIN DAU_SACH ds ON tl.MaTL = ds.MaTL
        WHERE ds.TrangThai = 'HoatDong'
        GROUP BY lv.MaLV
        HAVING SoSach > 0
        ORDER BY lv.TenLV
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getBookCountByLinhVuc($maLV) {
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT ds.MaDS)
        FROM DAU_SACH ds
        JOIN THE_LOAI tl ON ds.MaTL = tl.MaTL
        JOIN LINH_VUC lv ON tl.MaLV = lv.MaLV
        WHERE lv.MaLV = ?
          AND ds.TrangThai = 'HoatDong'
    ");

    $stmt->execute([$maLV]);
    return $stmt->fetchColumn();
}


function login($username, $password) {
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT 
            tk.MaTK,
            tk.MatKhau,
            tk.MaNV,
            tk.MaDG,
            tk.IsFirstLogin,
            nv.HoTen AS NvHoTen,
            nv.ChucVu,
            dg.HoTen AS DgHoTen
        FROM tai_khoan tk
        LEFT JOIN nhan_vien nv ON tk.MaNV = nv.MaNV
        LEFT JOIN doc_gia dg ON tk.MaDG = dg.MaDG
        WHERE (tk.MaNV = ? OR tk.MaDG = ?)
          AND tk.TrangThai = 'HoatDong'
        LIMIT 1
    ");

    $stmt->execute([$username, $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) return null;
    if (!password_verify($password, $user['MatKhau'])) return null;

    session_regenerate_id(true);

    $_SESSION['user'] = $user;
    $_SESSION['user_id'] = $user['MaTK'];
    $_SESSION['username'] = $username;
    $_SESSION['is_first_login'] = (bool)$user['IsFirstLogin'];

    if ($user['MaDG']) {
        $_SESSION['role'] = 'DOCGIA';
        $_SESSION['name'] = $user['DgHoTen'];
        $_SESSION['MaDG'] = $user['MaDG'];
    } else {
        $_SESSION['role'] = $user['ChucVu'];
        $_SESSION['name'] = $user['NvHoTen'];
        $_SESSION['MaNV'] = $user['MaNV'];
    }

    return $user;
}

/**
 * Lấy thông tin hồ sơ độc giả + thẻ thư viện
 */
function getReaderProfile($maDG) {
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT 
            dg.*,
            tv.SoThe,
            tv.NgayCap,
            tv.NgayHetHan,
            tv.TrangThai AS TrangThaiThe,
            tv.SoTienCoc,
            tk.TrangThai AS TrangThaiTK
        FROM DOC_GIA dg
        LEFT JOIN THE_THU_VIEN tv ON dg.MaDG = tv.MaDG
        LEFT JOIN TAI_KHOAN tk ON tk.MaDG = dg.MaDG
        WHERE dg.MaDG = ?
        LIMIT 1
    ");
    $stmt->execute([$maDG]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Cập nhật thông tin cá nhân độc giả
 */
function updateReaderProfile($maDG, $soDienThoai, $email, $diaChi) {
    global $pdo;

    $stmt = $pdo->prepare("
        UPDATE DOC_GIA
        SET SoDienThoai = ?, Email = ?, DiaChi = ?
        WHERE MaDG = ?
    ");

    return $stmt->execute([$soDienThoai, $email, $diaChi, $maDG]);
}

/**
 * Lấy danh sách thông báo của độc giả
 */
function getReaderNotifications($maDG) {
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT 
            tb.*,
            DATE_FORMAT(tb.NgayTao, '%d/%m/%Y %H:%i') AS ThoiGian
        FROM THONG_BAO tb
        JOIN TAI_KHOAN tk ON tb.MaTK = tk.MaTK
        WHERE tk.MaDG = ?
        ORDER BY tb.NgayTao DESC
    ");
    $stmt->execute([$maDG]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Đánh dấu 1 thông báo đã đọc
 */
function markNotificationRead($maTB) {
    global $pdo;

    $stmt = $pdo->prepare("
        UPDATE THONG_BAO 
        SET TrangThai = 'DaXem'
        WHERE MaTB = ?
    ");
    return $stmt->execute([$maTB]);
}

/**
 * Đánh dấu tất cả thông báo đã đọc
 */
function markAllNotificationsRead($maDG) {
    global $pdo;

    $stmt = $pdo->prepare("
        UPDATE THONG_BAO tb
        JOIN TAI_KHOAN tk ON tb.MaTK = tk.MaTK
        SET tb.TrangThai = 'DaXem'
        WHERE tk.MaDG = ? AND tb.TrangThai = 'ChuaXem'
    ");
    return $stmt->execute([$maDG]);
}

/**
 * Lấy thông tin hiển thị sidebar độc giả
 */
function getReaderBasicInfo($maDG) {
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT HoTen, Email
        FROM DOC_GIA
        WHERE MaDG = ?
        LIMIT 1
    ");
    $stmt->execute([$maDG]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// 1. CÔNG NỢ ĐỘC GIẢ
function getCongNoDocGia(PDO $pdo, string $maDG): array {
    $sql = "
        SELECT 
            ctmt.MaCTMT, ctmt.MaBS, ctmt.NgayHenTra, ctmt.TienPhatTreHan,
            ds.TenSach, bs.MaBS,
            COALESCE(SUM(cttt.SoTienTra), 0) AS DaTra,
            GREATEST(ctmt.TienPhatTreHan - COALESCE(SUM(cttt.SoTienTra), 0), 0) AS ConNo
        FROM CHI_TIET_MUON_TRA ctmt
        JOIN BAN_SACH bs ON ctmt.MaBS = bs.MaBS
        JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
        JOIN PHIEU_MUON pm ON ctmt.MaPM = pm.MaPM
        JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
        LEFT JOIN CHI_TIET_THANH_TOAN cttt ON ctmt.MaCTMT = cttt.MaCTMT
        WHERE tv.MaDG = ? AND ctmt.TienPhatTreHan > 0
        GROUP BY ctmt.MaCTMT
        HAVING ConNo > 0
        ORDER BY ctmt.NgayHenTra ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$maDG]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 2. TỔNG CÔNG NỢ
function getTongCongNo(PDO $pdo, string $maDG): float {
    $sql = "
        SELECT COALESCE(SUM(ConNo), 0) as TongNo FROM (
            SELECT GREATEST(ctmt.TienPhatTreHan - COALESCE(SUM(cttt.SoTienTra), 0), 0) AS ConNo
            FROM CHI_TIET_MUON_TRA ctmt
            JOIN PHIEU_MUON pm ON ctmt.MaPM = pm.MaPM
            JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
            LEFT JOIN CHI_TIET_THANH_TOAN cttt ON ctmt.MaCTMT = cttt.MaCTMT
            WHERE tv.MaDG = ? AND ctmt.TienPhatTreHan > 0
            GROUP BY ctmt.MaCTMT HAVING ConNo > 0
        ) tong
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$maDG]);
    return (float)$stmt->fetchColumn();
}

// 3. TÌM KIẾM GIAO DỊCH ✅ SỬA LỖI FIELD NAMES
function searchGiaoDich(PDO $pdo, array $filter = []): array {
    $sql = "
        SELECT 
            gd.MaGD, gd.LoaiGiaoDich, gd.SoTien, gd.NgayGiaoDich, gd.MaNV,
            dg.HoTen, dg.MaDG,
            COALESCE(nv.HoTen, 'Hệ thống') as NVLapHD
        FROM GIAO_DICH gd
        JOIN THE_THU_VIEN tv ON gd.SoThe = tv.SoThe
        JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
        LEFT JOIN NHAN_VIEN nv ON gd.MaNV = nv.MaNV
        WHERE 1=1
    ";
    $params = [];

    if (!empty($filter['keyword'])) {
        $sql .= " AND (dg.HoTen LIKE ? OR gd.MaGD LIKE ?)";
        $params[] = "%{$filter['keyword']}%";
        $params[] = "%{$filter['keyword']}%";
    }
    if (!empty($filter['maDG'])) {
        $sql .= " AND dg.MaDG LIKE ?";
        $params[] = "%{$filter['maDG']}%";
    }
    if (!empty($filter['loai'])) {
        $sql .= " AND gd.LoaiGiaoDich = ?";
        $params[] = $filter['loai'];
    }
    if (!empty($filter['from'])) {
        $sql .= " AND gd.NgayGiaoDich >= ?";
        $params[] = $filter['from'] . ' 00:00:00';
    }
    if (!empty($filter['to'])) {
        $sql .= " AND gd.NgayGiaoDich <= ?";
        $params[] = $filter['to'] . ' 23:59:59';
    }

    $sql .= " ORDER BY gd.NgayGiaoDich DESC LIMIT 100";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 4. THỐNG KÊ GIAO DỊCH
function getThongKeGiaoDich(PDO $pdo, $from = null, $to = null): array {
    $sql = "SELECT LoaiGiaoDich, COUNT(*) as SoLuong, COALESCE(SUM(SoTien), 0) as TongTien 
            FROM GIAO_DICH WHERE 1=1";
    $params = [];
    
    if ($from) {
        $sql .= " AND NgayGiaoDich >= ?";
        $params[] = $from;
    }
    if ($to) {
        $sql .= " AND NgayGiaoDich <= ?";
        $params[] = $to;
    }
    
    $sql .= " GROUP BY LoaiGiaoDich";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 5. CHI TIẾT GIAO DỊCH
function getChiTietGiaoDich(PDO $pdo, string $maGD): array {
    $sql = "
        SELECT 
            cttt.MaCTTT, cttt.MaCTMT, cttt.SoTienTra,
            ds.TenSach, bs.MaBS,
            ctmt.NgayHenTra, ctmt.TienPhatTreHan
        FROM CHI_TIET_THANH_TOAN cttt
        JOIN GIAO_DICH gd ON cttt.MaGD = gd.MaGD
        JOIN CHI_TIET_MUON_TRA ctmt ON cttt.MaCTMT = ctmt.MaCTMT
        JOIN BAN_SACH bs ON ctmt.MaBS = bs.MaBS
        JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
        WHERE gd.MaGD = ?
        ORDER BY cttt.MaCTTT
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$maGD]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 6. TẠO GIAO DỊCH ĐÓNG PHẠT
function taoGiaoDichDongPhat(PDO $pdo, string $soThe, string $maNV, array $items): string {
    $pdo->beginTransaction();
    try {
        $tongTien = array_sum(array_column($items, 'SoTienTra'));
        $maGD = 'GD' . date('YmdHis') . str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
        
        // Tạo GIAO DỊCH
        $stmtGD = $pdo->prepare("
            INSERT INTO GIAO_DICH (MaGD, SoThe, LoaiGiaoDich, SoTien, NgayGiaoDich, MaNV) 
            VALUES (?, ?, 'DongPhat', ?, NOW(), ?)
        ");
        $stmtGD->execute([$maGD, $soThe, $tongTien, $maNV]);

        // Tạo CHI TIẾT THANH TOÁN
        $stmtCTTT = $pdo->prepare("
            INSERT INTO CHI_TIET_THANH_TOAN (MaCTTT, MaGD, MaCTMT, SoTienTra) 
            VALUES (?, ?, ?, ?)
        ");
        foreach ($items as $item) {
            $maCTTT = 'CTTT' . date('YmdHis') . substr($item['MaCTMT'], -4);
            $stmtCTTT->execute([$maCTTT, $maGD, $item['MaCTMT'], $item['SoTienTra']]);
        }

        $pdo->commit();
        return $maGD;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw new Exception("Lỗi tạo giao dịch: " . $e->getMessage());
    }
}

// 7. HOÀN CỌC THẺ
function hoanCocTheThuVien(PDO $pdo, string $soThe, string $maNV, float $soTienHoan): string {
    $pdo->beginTransaction();
    try {
        $maGD = 'GD' . date('YmdHis') . 'HC';
        
        $stmt = $pdo->prepare("
            INSERT INTO GIAO_DICH (MaGD, SoThe, LoaiGiaoDich, SoTien, NgayGiaoDich, MaNV) 
            VALUES (?, ?, 'HoanCoc', ?, NOW(), ?)
        ");
        $stmt->execute([$maGD, $soThe, $soTienHoan, $maNV]);
        
        $pdo->prepare("UPDATE THE_THU_VIEN SET SoTienCoc = 0 WHERE SoThe = ?")
            ->execute([$soThe]);
            
        $pdo->commit();
        return $maGD;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw new Exception("Lỗi hoàn cọc: " . $e->getMessage());
    }
}



// Lấy sách theo thể loại 
function getBooksByCategory($limit, $category_id) {
    global $pdo; // Thay $conn bằng $pdo
    
    $sql = "SELECT ds.*, GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') as TacGia, 
                   COUNT(bs.MaBS) as SoBanCoSan
            FROM DAU_SACH ds 
            LEFT JOIN VIET_SACH vs ON ds.MaDS = vs.MaDS
            LEFT JOIN TAC_GIA tg ON vs.MaTG = tg.MaTG
            LEFT JOIN BAN_SACH bs ON ds.MaDS = bs.MaDS AND bs.TrangThai = 'CoSan'
            JOIN THE_LOAI_DAU_SACH tlds ON ds.MaDS = tlds.MaDS
            WHERE ds.TrangThai = 'HoatDong' AND tlds.MaTL = ?
            GROUP BY ds.MaDS ORDER BY ds.NgayNhap DESC LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $category_id);
    $stmt->bindValue(2, (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC); // Thay fetch_all bằng fetchAll
}

// Lấy sách theo lĩnh vực
function getBooksByLinhVuc($limit, $maLV) {
    global $pdo;

    $sql = "
        SELECT 
            ds.*,
            GROUP_CONCAT(DISTINCT tg.HoTen SEPARATOR ', ') AS TacGia,
            COUNT(DISTINCT bs.MaBS) AS SoBanCoSan
        FROM DAU_SACH ds
        JOIN THE_LOAI tl ON ds.MaTL = tl.MaTL
        JOIN LINH_VUC lv ON tl.MaLV = lv.MaLV
        LEFT JOIN VIET_SACH vs ON ds.MaDS = vs.MaDS
        LEFT JOIN TAC_GIA tg ON vs.MaTG = tg.MaTG
        LEFT JOIN BAN_SACH bs 
            ON ds.MaDS = bs.MaDS AND bs.TrangThai = 'CoSan'
        WHERE ds.TrangThai = 'HoatDong'
          AND lv.MaLV = ?
        GROUP BY ds.MaDS
        ORDER BY ds.NgayNhap DESC
        LIMIT ?
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $maLV);
    $stmt->bindValue(2, (int)$limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Lấy tên thể loại theo mã (sửa lại dùng PDO)
function getCategoryName($category_id) {
    global $pdo; // Thay $conn bằng $pdo
    
    $sql = "SELECT TenTL FROM THE_LOAI WHERE MaTL = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$category_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $row ? $row['TenTL'] : '';
}

// Lấy tên lĩnh vực theo mã (sửa lại dùng PDO)
function getLinhVucName($linhvuc_id) {
    global $pdo; // Thay $conn bằng $pdo
    
    $sql = "SELECT TenLV FROM LINH_VUC WHERE MaLV = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$linhvuc_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $row ? $row['TenLV'] : '';
}

?>
