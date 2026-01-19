<?php
require_once '../config.php';
requireRole('Admin');

/* ===============================
   XỬ LÝ XUẤT FILE
================================ */
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    // Xuất Excel
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="bao_cao_' . date('Ymd_His') . '.xls"');
    header('Cache-Control: max-age=0');
    
    // Thêm biến để nhận biết đang xuất Excel
    $exportExcel = true;
} elseif (isset($_GET['print']) && $_GET['print'] == '1') {
    // Chế độ in/PDF
    $printMode = true;
} else {
    // Chế độ xem bình thường
    $exportExcel = false;
    $printMode = false;
}

/* ===============================
   KHỞI TẠO BIẾN
================================ */
$borrowChartData = [];
$categoryChart = [];
$readerData = [];
$bookStatsData = [];
$newBooksData = [];
$topBooksData = [];
$borrowStatsData = [];
$violationData = [];
$cardStats = [];

/* ===============================
   FILTER
================================ */
$from     = $_GET['from'] ?? date('Y-m-01');
$to       = $_GET['to']   ?? date('Y-m-d');
$type     = $_GET['type'] ?? 'tongquan';
$criteria = $_GET['criteria'] ?? 'time';
$nxb      = $_GET['nxb'] ?? '';
$theloai  = $_GET['theloai'] ?? '';
$timeGroup = $_GET['timegroup'] ?? 'day';

/* ===============================
   LẤY DỮ LIỆU CHO FILTER
================================ */
$nxbList = $pdo->query("
    SELECT MaNXB, TenNXB 
    FROM NHA_XUAT_BAN
    ORDER BY TenNXB
")->fetchAll(PDO::FETCH_ASSOC);

$theloaiList = $pdo->query("
    SELECT MaTL, TenTL 
    FROM THE_LOAI
    ORDER BY TenTL
")->fetchAll(PDO::FETCH_ASSOC);

/* ===============================
   TÍNH STATS TỔNG QUAN (cho tất cả loại báo cáo)
================================ */
// Tính stats độc giả trước để dùng chung
$readers_total = $pdo->query("
    SELECT COUNT(*) 
    FROM DOC_GIA 
    WHERE TrangThaiDangKy = 'DaDuyet'
")->fetchColumn() ?? 0;

// SÁCH TỔNG QUAN
$books_total = $pdo->query("
    SELECT COUNT(DISTINCT MaDS) 
    FROM DAU_SACH 
    WHERE TrangThai = 'HoatDong'
")->fetchColumn() ?? 0;

// Thẻ đọc
$cards_active = $pdo->query("
    SELECT COUNT(*) 
    FROM THE_THU_VIEN 
    WHERE TrangThai = 'HoatDong'
      AND NgayHetHan >= CURDATE()
")->fetchColumn() ?? 0;

/* ===============================
   THỐNG KÊ TỔNG QUAN (chỉ tính khi type = tongquan)
================================ */
if ($type === 'tongquan') {
    // 1. Số lượng độc giả (dùng biến đã tính)
    $stats['readers_total'] = $readers_total;
    
    $stats['readers_new'] = $pdo->prepare("
        SELECT COUNT(*) 
        FROM DOC_GIA 
        WHERE TrangThaiDangKy = 'DaDuyet'
          AND NgayDangKy BETWEEN ? AND ?
    ");
    $stats['readers_new']->execute([$from, $to]);
    $stats['readers_new'] = $stats['readers_new']->fetchColumn() ?? 0;
    
    // 2. Số lượng sách
    $stats['books_total'] = $books_total;
    
    $stats['books_copies'] = $pdo->query("
        SELECT COUNT(*) 
        FROM BAN_SACH bs
        JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
        WHERE ds.TrangThai = 'HoatDong'
          AND bs.TrangThai IN ('CoSan', 'DangMuon')
    ")->fetchColumn() ?? 0;
    
    $stats['books_new'] = $pdo->prepare("
        SELECT COUNT(DISTINCT MaDS) 
        FROM DAU_SACH 
        WHERE TrangThai = 'HoatDong'
          AND NgayNhap BETWEEN ? AND ?
    ");
    $stats['books_new']->execute([$from, $to]);
    $stats['books_new'] = $stats['books_new']->fetchColumn() ?? 0;
    
    // 3. Thẻ đọc
    $stats['cards_active'] = $cards_active;
    
    $stats['cards_expired'] = $pdo->query("
        SELECT COUNT(*) 
        FROM THE_THU_VIEN 
        WHERE TrangThai = 'HoatDong'
          AND NgayHetHan < CURDATE()
    ")->fetchColumn() ?? 0;
    
    $stats['cards_locked'] = $pdo->query("
        SELECT COUNT(*) 
        FROM THE_THU_VIEN 
        WHERE TrangThai = 'BiKhoa'
    ")->fetchColumn() ?? 0;
    
    // 4. Mượn trả
    $stats['borrows'] = $pdo->prepare("
        SELECT COUNT(*) 
        FROM CHI_TIET_MUON_TRA ct
        JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
        WHERE ct.TrangThaiDuyet = 'DA_DUYET'
          AND pm.NgayMuon BETWEEN ? AND ?
    ");
    $stats['borrows']->execute([$from, $to]);
    $stats['borrows'] = $stats['borrows']->fetchColumn() ?? 0;
    
    $stats['returns'] = $pdo->prepare("
        SELECT COUNT(*) 
        FROM CHI_TIET_MUON_TRA ct
        JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
        WHERE ct.TrangThaiDuyet = 'DA_DUYET'
          AND ct.NgayTraThucTe IS NOT NULL
          AND pm.NgayMuon BETWEEN ? AND ?
    ");
    $stats['returns']->execute([$from, $to]);
    $stats['returns'] = $stats['returns']->fetchColumn() ?? 0;
    
    // 5. Vi phạm
    $stats['overdue'] = $pdo->prepare("
        SELECT COUNT(*) 
        FROM CHI_TIET_MUON_TRA ct
        JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
        WHERE ct.TrangThaiDuyet = 'DA_DUYET'
          AND ct.TienPhatTreHan > 0
          AND pm.NgayMuon BETWEEN ? AND ?
    ");
    $stats['overdue']->execute([$from, $to]);
    $stats['overdue'] = $stats['overdue']->fetchColumn() ?? 0;
    
    $stats['fine'] = $pdo->prepare("
        SELECT COALESCE(SUM(TienPhatTreHan), 0)
        FROM CHI_TIET_MUON_TRA ct
        JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
        WHERE ct.TrangThaiDuyet = 'DA_DUYET'
          AND pm.NgayMuon BETWEEN ? AND ?
    ");
    $stats['fine']->execute([$from, $to]);
    $stats['fine'] = $stats['fine']->fetchColumn();
}

/* ===============================
   BIỂU ĐỒ MƯỢN THEO THỜI GIAN
================================ */
if ($type === 'tongquan' || $type === 'muon') {
    // Xác định GROUP BY theo timeGroup
    $groupBy = "";
    $dateFormat = "";
    switch($timeGroup) {
        case 'month':
            $groupBy = "DATE_FORMAT(pm.NgayMuon, '%Y-%m')";
            $dateFormat = "%Y-%m";
            break;
        case 'year':
            $groupBy = "YEAR(pm.NgayMuon)";
            $dateFormat = "%Y";
            break;
        default: // day
            $groupBy = "DATE(pm.NgayMuon)";
            $dateFormat = "%Y-%m-%d";
    }
    
    try {
        $borrowChart = $pdo->prepare("
            SELECT 
                DATE_FORMAT(pm.NgayMuon, ?) AS time_period,
                COUNT(ct.MaCTMT) AS so_luot,
                SUM(CASE WHEN ct.TienPhatTreHan > 0 THEN 1 ELSE 0 END) AS qua_han,
                COALESCE(SUM(ct.TienPhatTreHan), 0) AS tien_phat
            FROM PHIEU_MUON pm
            JOIN CHI_TIET_MUON_TRA ct ON pm.MaPM = ct.MaPM
            WHERE ct.TrangThaiDuyet = 'DA_DUYET'
              AND pm.NgayMuon BETWEEN ? AND ?
            GROUP BY $groupBy
            ORDER BY pm.NgayMuon ASC
        ");
        $borrowChart->execute([$dateFormat, $from, $to]);
        $borrowChartData = $borrowChart->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $borrowChartData = [];
        error_log("Lỗi biểu đồ mượn: " . $e->getMessage());
    }
}

/* ===============================
   BIỂU ĐỒ SÁCH THEO THỂ LOẠI
================================ */
if ($type === 'tongquan' || $type === 'sach') {
    $categoryChart = $pdo->query("
        SELECT tl.TenTL, 
               COUNT(DISTINCT tlds.MaDS) AS so_dausach,
               COUNT(bs.MaBS) AS so_bansach
        FROM THE_LOAI tl
        LEFT JOIN THE_LOAI_DAU_SACH tlds ON tl.MaTL = tlds.MaTL
        LEFT JOIN DAU_SACH ds ON tlds.MaDS = ds.MaDS AND ds.TrangThai = 'HoatDong'
        LEFT JOIN BAN_SACH bs ON ds.MaDS = bs.MaDS AND bs.TrangThai IN ('CoSan', 'DangMuon')
        GROUP BY tl.MaTL, tl.TenTL
        HAVING so_dausach > 0
        ORDER BY so_dausach DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/* ===============================
   BÁO CÁO ĐỘC GIẢ
================================ */
if ($type === 'docgia') {
    // Sử dụng biến $readers_total đã tính ở trên
    $readerSummary = $readers_total;
    
    // Thống kê độc giả theo trạng thái thẻ
    $readerStats = $pdo->query("
        SELECT 
            CASE 
                WHEN tv.NgayHetHan >= CURDATE() THEN 'Còn hạn'
                WHEN tv.NgayHetHan < CURDATE() AND tv.TrangThai = 'HoatDong' THEN 'Hết hạn'
                WHEN tv.TrangThai = 'BiKhoa' THEN 'Bị khóa'
                ELSE 'Không có thẻ'
            END AS trang_thai_the,
            COUNT(DISTINCT dg.MaDG) AS so_luong,
            ROUND(COUNT(DISTINCT dg.MaDG) * 100.0 / $readers_total, 1) AS ty_le
        FROM DOC_GIA dg
        LEFT JOIN THE_THU_VIEN tv ON dg.MaDG = tv.MaDG
        WHERE dg.TrangThaiDangKy = 'DaDuyet'
        GROUP BY trang_thai_the
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Độc giả mượn nhiều nhất
    $topReaders = $pdo->prepare("
        SELECT 
            dg.MaDG,
            dg.HoTen,
            dg.Email,
            dg.SoDienThoai,
            tv.NgayHetHan,
            COUNT(ct.MaCTMT) AS so_luot_muon,
            SUM(CASE WHEN ct.TienPhatTreHan > 0 THEN 1 ELSE 0 END) AS so_lan_quahan,
            COALESCE(SUM(ct.TienPhatTreHan), 0) AS tong_tien_phat
        FROM DOC_GIA dg
        JOIN THE_THU_VIEN tv ON dg.MaDG = tv.MaDG
        LEFT JOIN PHIEU_MUON pm ON tv.SoThe = pm.SoThe
        LEFT JOIN CHI_TIET_MUON_TRA ct ON pm.MaPM = ct.MaPM AND ct.TrangThaiDuyet = 'DA_DUYET'
        WHERE dg.TrangThaiDangKy = 'DaDuyet'
          AND (pm.NgayMuon BETWEEN ? AND ? OR pm.NgayMuon IS NULL)
        GROUP BY dg.MaDG, dg.HoTen, dg.Email, dg.SoDienThoai, tv.NgayHetHan
        ORDER BY so_luot_muon DESC
        LIMIT 20
    ");
    $topReaders->execute([$from, $to]);
    $readerData = $topReaders->fetchAll();
}

/* ===============================
   BÁO CÁO SÁCH
================================ */
if ($type === 'sach') {
    // Xây dựng điều kiện WHERE cho báo cáo sách
    $whereSach = [];
    $paramsSach = [];
    $joinSach = [];
    
    // Điều kiện cơ bản
    $whereSach[] = "ds.TrangThai = 'HoatDong'";
    
    // Lọc theo NXB
    if ($criteria === 'nxb' && $nxb !== '') {
        $whereSach[] = "ds.MaNXB = ?";
        $paramsSach[] = $nxb;
    }
    
    // Lọc theo thể loại
    if ($criteria === 'theloai' && $theloai !== '') {
        $joinSach[] = "JOIN THE_LOAI_DAU_SACH tlds ON ds.MaDS = tlds.MaDS";
        $whereSach[] = "tlds.MaTL = ?";
        $paramsSach[] = $theloai;
    }
    
    // Lọc theo thời gian nhập sách
    if ($criteria === 'time' || ($criteria !== 'nxb' && $criteria !== 'theloai')) {
        $whereSach[] = "ds.NgayNhap BETWEEN ? AND ?";
        $paramsSach[] = $from;
        $paramsSach[] = $to;
    }
    
    $whereSqlSach = "";
    if (!empty($whereSach)) {
        $whereSqlSach = "WHERE " . implode(' AND ', $whereSach);
    }
    $joinSqlSach = implode(' ', $joinSach);
    
    // Sách theo thể loại và NXB
    $bookStats = $pdo->prepare("
        SELECT 
            ds.MaDS,
            ds.TenSach,
            lv.TenLV AS LinhVuc,
            nxb.TenNXB,
            ds.NamXuatBan,
            ds.SoSach AS TongSoBan,
            COUNT(DISTINCT tlds2.MaTL) AS SoTheLoai,
            COUNT(bs.MaBS) AS SoBanHienCo,
            SUM(CASE WHEN bs.TrangThai = 'CoSan' THEN 1 ELSE 0 END) AS CoSan,
            SUM(CASE WHEN bs.TrangThai = 'DangMuon' THEN 1 ELSE 0 END) AS DangMuon,
            SUM(CASE WHEN bs.TrangThai = 'BaoTri' THEN 1 ELSE 0 END) AS BaoTri,
            SUM(CASE WHEN bs.TrangThai = 'Mat' THEN 1 ELSE 0 END) AS Mat
        FROM DAU_SACH ds
        JOIN LINH_VUC lv ON ds.MaLV = lv.MaLV
        LEFT JOIN NHA_XUAT_BAN nxb ON ds.MaNXB = nxb.MaNXB
        LEFT JOIN THE_LOAI_DAU_SACH tlds2 ON ds.MaDS = tlds2.MaDS
        LEFT JOIN BAN_SACH bs ON ds.MaDS = bs.MaDS
        $joinSqlSach
        $whereSqlSach
        GROUP BY ds.MaDS, ds.TenSach, lv.TenLV, nxb.TenNXB, ds.NamXuatBan, ds.SoSach
        ORDER BY ds.NgayNhap DESC
        LIMIT 50
    ");
    $bookStats->execute($paramsSach);
    $bookStatsData = $bookStats->fetchAll(PDO::FETCH_ASSOC);
    
    // Sách mới nhập trong kỳ (chỉ khi lọc theo thời gian)
    $newBooks = null;
    $newBooksData = [];
    if ($criteria === 'time' || ($criteria !== 'nxb' && $criteria !== 'theloai')) {
        $newBooks = $pdo->prepare("
            SELECT 
                ds.MaDS,
                ds.TenSach,
                nxb.TenNXB,
                ds.NgayNhap,
                ds.SoSach AS SoLuongNhap
            FROM DAU_SACH ds
            LEFT JOIN NHA_XUAT_BAN nxb ON ds.MaNXB = nxb.MaNXB
            WHERE ds.TrangThai = 'HoatDong'
              AND ds.NgayNhap BETWEEN ? AND ?
              " . ($criteria === 'nxb' && $nxb !== '' ? "AND ds.MaNXB = ?" : "") . "
              " . ($criteria === 'theloai' && $theloai !== '' ? "AND EXISTS (SELECT 1 FROM THE_LOAI_DAU_SACH tlds WHERE tlds.MaDS = ds.MaDS AND tlds.MaTL = ?)" : "") . "
            ORDER BY ds.NgayNhap DESC
            LIMIT 20
        ");
        
        $newBookParams = [$from, $to];
        if ($criteria === 'nxb' && $nxb !== '') {
            $newBookParams[] = $nxb;
        }
        if ($criteria === 'theloai' && $theloai !== '') {
            $newBookParams[] = $theloai;
        }
        
        if ($newBooks) {
            $newBooks->execute($newBookParams);
            $newBooksData = $newBooks->fetchAll();
        }
    }
    
    // Thống kê sách theo NXB
    $nxbStats = $pdo->prepare("
        SELECT 
            nxb.TenNXB,
            COUNT(DISTINCT ds.MaDS) AS so_dau_sach,
            COUNT(bs.MaBS) AS so_ban_sach,
            SUM(CASE WHEN bs.TrangThai = 'CoSan' THEN 1 ELSE 0 END) AS co_san,
            SUM(CASE WHEN bs.TrangThai = 'DangMuon' THEN 1 ELSE 0 END) AS dang_muon,
            ROUND(COUNT(DISTINCT ds.MaDS) * 100.0 / (
                SELECT COUNT(DISTINCT MaDS) 
                FROM DAU_SACH 
                WHERE TrangThai = 'HoatDong'
                " . ($criteria === 'time' || ($criteria !== 'nxb' && $criteria !== 'theloai') ? "AND NgayNhap BETWEEN ? AND ?" : "") . "
            ), 1) AS ty_le
        FROM NHA_XUAT_BAN nxb
        LEFT JOIN DAU_SACH ds ON nxb.MaNXB = ds.MaNXB AND ds.TrangThai = 'HoatDong'
        LEFT JOIN BAN_SACH bs ON ds.MaDS = bs.MaDS
        WHERE 1=1
        " . ($criteria === 'nxb' && $nxb !== '' ? "AND nxb.MaNXB = ?" : "") . "
        " . ($criteria === 'theloai' && $theloai !== '' ? "AND EXISTS (SELECT 1 FROM THE_LOAI_DAU_SACH tlds WHERE tlds.MaDS = ds.MaDS AND tlds.MaTL = ?)" : "") . "
        " . ($criteria === 'time' || ($criteria !== 'nxb' && $criteria !== 'theloai') ? "AND (ds.NgayNhap IS NULL OR ds.NgayNhap BETWEEN ? AND ?)" : "") . "
        GROUP BY nxb.MaNXB, nxb.TenNXB
        ORDER BY so_dau_sach DESC
    ");
    
    $nxbStatsParams = [];
    if ($criteria === 'time' || ($criteria !== 'nxb' && $criteria !== 'theloai')) {
        $nxbStatsParams[] = $from;
        $nxbStatsParams[] = $to;
        $nxbStatsParams[] = $from;
        $nxbStatsParams[] = $to;
    }
    if ($criteria === 'nxb' && $nxb !== '') {
        $nxbStatsParams[] = $nxb;
    }
    if ($criteria === 'theloai' && $theloai !== '') {
        $nxbStatsParams[] = $theloai;
    }
    
    $nxbStats->execute($nxbStatsParams);
    $nxbStatsData = $nxbStats->fetchAll();
}

/* ===============================
   BÁO CÁO MƯỢN TRẢ - SỬA LỖI LỌC
================================ */
if ($type === 'muon') {
    // Khởi tạo biến
    $topBooksData = [];
    $borrowStatsData = [];
    
    // Xây dựng truy vấn động
    $whereConditions = [];
    $params = [$from, $to];
    $joins = "";
    
    // Điều kiện cơ bản
    $whereConditions[] = "ct.TrangThaiDuyet = 'DA_DUYET'";
    $whereConditions[] = "pm.NgayMuon BETWEEN ? AND ?";
    
    // Xử lý lọc theo NXB
    if ($criteria === 'nxb' && $nxb !== '') {
        $whereConditions[] = "ds.MaNXB = ?";
        $params[] = $nxb;
    }
    
    // Xử lý lọc theo thể loại
    if ($criteria === 'theloai' && $theloai !== '') {
        $joins .= " JOIN THE_LOAI_DAU_SACH tlds ON ds.MaDS = tlds.MaDS";
        $whereConditions[] = "tlds.MaTL = ?";
        $params[] = $theloai;
    }
    
    $whereSql = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";
    
    try {
        // Truy vấn top sách
        $sql = "
            SELECT 
                ds.MaDS,
                ds.TenSach,
                nxb.TenNXB,
                COUNT(ct.MaCTMT) AS so_luot_muon,
                COUNT(DISTINCT dg.MaDG) AS so_doc_gia,
                SUM(CASE WHEN ct.TienPhatTreHan > 0 THEN 1 ELSE 0 END) AS so_lan_quahan,
                COALESCE(SUM(ct.TienPhatTreHan), 0) AS tong_tien_phat
            FROM CHI_TIET_MUON_TRA ct
            JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
            JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
            JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
            JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
            JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
            LEFT JOIN NHA_XUAT_BAN nxb ON ds.MaNXB = nxb.MaNXB
            $joins
            $whereSql
            GROUP BY ds.MaDS, ds.TenSach, nxb.TenNXB
            ORDER BY so_luot_muon DESC
            LIMIT 25
        ";
        
        $topBooks = $pdo->prepare($sql);
        $topBooks->execute($params);
        $topBooksData = $topBooks->fetchAll();
        
        // Truy vấn thống kê
        $statsSql = "
            SELECT 
                COUNT(*) AS tong_luot_muon,
                COUNT(DISTINCT pm.SoThe) AS so_doc_gia_muon,
                AVG(DATEDIFF(COALESCE(ct.NgayTraThucTe, CURDATE()), pm.NgayMuon)) AS thoi_gian_muon_tb,
                ROUND(SUM(CASE WHEN ct.NgayTraThucTe IS NULL THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 1) AS ty_le_chua_tra
            FROM CHI_TIET_MUON_TRA ct
            JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
            JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
            JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
            $joins
            $whereSql
        ";
        
        $borrowStats = $pdo->prepare($statsSql);
        $borrowStats->execute($params);
        $borrowStatsData = $borrowStats->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Lỗi báo cáo mượn: " . $e->getMessage());
        $topBooksData = [];
        $borrowStatsData = [
            'tong_luot_muon' => 0,
            'so_doc_gia_muon' => 0,
            'thoi_gian_muon_tb' => 0,
            'ty_le_chua_tra' => 0
        ];
    }
}

/* ===============================
   BÁO CÁO VI PHẠM (PHẠT)
================================ */
if ($type === 'phat') {
    // Chi tiết vi phạm
    $violations = $pdo->prepare("
        SELECT 
            ct.MaCTMT,
            dg.HoTen AS TenDocGia,
            ds.TenSach,
            pm.NgayMuon,
            ct.NgayHenTra,
            ct.NgayTraThucTe,
            DATEDIFF(COALESCE(ct.NgayTraThucTe, CURDATE()), ct.NgayHenTra) AS so_ngay_tre,
            ct.TienPhatTreHan,
            CASE 
                WHEN ct.TienPhatTreHan > 0 AND ct.NgayTraThucTe IS NULL THEN 'Đang quá hạn'
                WHEN ct.TienPhatTreHan > 0 AND ct.NgayTraThucTe IS NOT NULL THEN 'Đã trả trễ'
                WHEN ct.NgayTraThucTe IS NULL AND CURDATE() > ct.NgayHenTra THEN 'Đang quá hạn (chưa phạt)'
                ELSE 'Khác'
            END AS trang_thai,
            gd.NgayGiaoDich AS NgayDongPhat
        FROM CHI_TIET_MUON_TRA ct
        JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
        JOIN THE_THU_VIEN tv ON pm.SoThe = tv.SoThe
        JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
        JOIN BAN_SACH bs ON ct.MaBS = bs.MaBS
        JOIN DAU_SACH ds ON bs.MaDS = ds.MaDS
        LEFT JOIN GIAO_DICH gd ON gd.SoThe = tv.SoThe 
            AND gd.LoaiGiaoDich = 'DongPhat'
            AND gd.NgayGiaoDich = (
                SELECT MAX(gd2.NgayGiaoDich)
                FROM GIAO_DICH gd2
                WHERE gd2.SoThe = tv.SoThe
                  AND gd2.LoaiGiaoDich = 'DongPhat'
            )
        WHERE ct.TrangThaiDuyet = 'DA_DUYET'
          AND pm.NgayMuon BETWEEN ? AND ?
          AND (ct.TienPhatTreHan > 0 OR CURDATE() > ct.NgayHenTra)
        ORDER BY so_ngay_tre DESC
        LIMIT 50
    ");
    $violations->execute([$from, $to]);
    $violationData = $violations->fetchAll();
    
    // Tổng hợp vi phạm
    $violationStats = $pdo->prepare("
        SELECT 
            COUNT(*) AS tong_vi_pham,
            SUM(CASE WHEN ct.TienPhatTreHan > 0 THEN 1 ELSE 0 END) AS da_bi_phat,
            SUM(CASE WHEN ct.NgayTraThucTe IS NULL AND CURDATE() > ct.NgayHenTra THEN 1 ELSE 0 END) AS dang_qua_han,
            COALESCE(SUM(ct.TienPhatTreHan), 0) AS tong_tien_phat,
            COALESCE(SUM(gd.SoTien), 0) AS tien_da_thu,
            COALESCE(SUM(ct.TienPhatTreHan) - SUM(gd.SoTien), 0) AS tien_con_no
        FROM CHI_TIET_MUON_TRA ct
        JOIN PHIEU_MUON pm ON ct.MaPM = pm.MaPM
        LEFT JOIN (
            SELECT SoThe, SUM(SoTien) AS SoTien
            FROM GIAO_DICH
            WHERE LoaiGiaoDich = 'DongPhat'
            GROUP BY SoThe
        ) gd ON pm.SoThe = gd.SoThe
        WHERE ct.TrangThaiDuyet = 'DA_DUYET'
          AND pm.NgayMuon BETWEEN ? AND ?
          AND (ct.TienPhatTreHan > 0 OR CURDATE() > ct.NgayHenTra)
    ");
    $violationStats->execute([$from, $to]);
    $violationStatsData = $violationStats->fetch(PDO::FETCH_ASSOC);
}

/* ===============================
   BÁO CÁO THẺ ĐỌC
================================ */
if ($type === 'the') {
    // Thẻ đọc chi tiết
    $cardStats = $pdo->query("
        SELECT 
            tv.SoThe,
            dg.HoTen,
            dg.Email,
            dg.SoDienThoai,
            tv.NgayCap,
            tv.NgayHetHan,
            tv.TrangThai,
            tv.SoTienCoc,
            CASE 
                WHEN tv.NgayHetHan >= CURDATE() THEN 'Còn hạn'
                ELSE 'Hết hạn'
            END AS tinh_trang_hieu_luc,
            DATEDIFF(tv.NgayHetHan, CURDATE()) AS so_ngay_con_lai,
            COUNT(pm.MaPM) AS so_phieu_muon,
            COUNT(ct.MaCTMT) AS so_luot_muon
        FROM THE_THU_VIEN tv
        JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
        LEFT JOIN PHIEU_MUON pm ON tv.SoThe = pm.SoThe
        LEFT JOIN CHI_TIET_MUON_TRA ct ON pm.MaPM = ct.MaPM AND ct.TrangThaiDuyet = 'DA_DUYET'
        WHERE dg.TrangThaiDangKy = 'DaDuyet'
        GROUP BY tv.SoThe, dg.HoTen, dg.Email, dg.SoDienThoai, tv.NgayCap, tv.NgayHetHan, tv.TrangThai, tv.SoTienCoc
        ORDER BY tv.NgayHetHan ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Thống kê thẻ
    $cardSummary = $pdo->query("
        SELECT 
            tv.TrangThai,
            COUNT(*) AS so_luong,
            CASE 
                WHEN tv.NgayHetHan >= CURDATE() THEN 'Còn hạn'
                ELSE 'Hết hạn'
            END AS hieu_luc,
            SUM(CASE WHEN tv.NgayHetHan >= CURDATE() THEN 1 ELSE 0 END) AS con_hieu_luc,
            SUM(CASE WHEN tv.NgayHetHan < CURDATE() THEN 1 ELSE 0 END) AS het_hieu_luc
        FROM THE_THU_VIEN tv
        JOIN DOC_GIA dg ON tv.MaDG = dg.MaDG
        WHERE dg.TrangThaiDangKy = 'DaDuyet'
        GROUP BY tv.TrangThai, hieu_luc
        WITH ROLLUP
    ")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<?php if (!$exportExcel): ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo thống kê - Hệ thống Quản lý Thư viện</title>
    <link rel="stylesheet" href="../assets/css/bcaothongke.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <?php if (in_array($type, ['tongquan', 'muon'])): ?>
    <script>
        // Truyền dữ liệu biểu đồ - thêm kiểm tra null
        window.chartData = {
            borrow: {
                labels: <?= json_encode(isset($borrowChartData) ? array_column($borrowChartData, 'time_period') : []) ?>,
                values: <?= json_encode(isset($borrowChartData) ? array_column($borrowChartData, 'so_luot') : []) ?>,
                overdue: <?= json_encode(isset($borrowChartData) ? array_column($borrowChartData, 'qua_han') : []) ?>,
                fine: <?= json_encode(isset($borrowChartData) ? array_column($borrowChartData, 'tien_phat') : []) ?>
            },
            category: {
                labels: <?= json_encode(isset($categoryChart) ? array_column($categoryChart, 'TenTL') : []) ?>,
                values: <?= json_encode(isset($categoryChart) ? array_column($categoryChart, 'so_dausach') : []) ?>,
                copies: <?= json_encode(isset($categoryChart) ? array_column($categoryChart, 'so_bansach') : []) ?>
            }
        };
        window.timeGroup = "<?= $timeGroup ?>";
    </script>
    <?php endif; ?>
    <script src="../assets/js/chart.js"></script>

    <style>
        <?php if ($printMode): ?>
        /* CSS cho chế độ in */
        body { 
            font-family: 'Times New Roman', serif; 
            background: white !important; 
            color: black !important;
        }
        .dashboard-container { margin: 0; padding: 0; }
        .sidebar { display: none !important; }
        .main-content { margin-left: 0 !important; padding: 20px; }
        .filter-section, .btn-filter, .export-buttons { display: none !important; }
        .stat-card { 
            background: white !important; 
            border: 1px solid #ddd !important;
            box-shadow: none !important;
        }
        .table { 
            border: 1px solid #000 !important;
            page-break-inside: avoid;
        }
        .table th { 
            background: #f2f2f2 !important; 
            color: black !important;
            border: 1px solid #000 !important;
        }
        .table td { border: 1px solid #ddd !important; }
        .badge { 
            border: 1px solid #000 !important;
            background: #f2f2f2 !important;
            color: black !important;
        }
        canvas { display: none !important; } /* Ẩn biểu đồ khi in */
        <?php endif; ?>
        
        <?php if ($exportExcel): ?>
        /* CSS cho Excel */
        body { font-family: Arial, sans-serif; }
        .stat-grid { display: table; width: 100%; border-collapse: collapse; }
        .stat-card { display: table-cell; border: 1px solid #000; padding: 10px; }
        .table { border: 1px solid #000; }
        .table th, .table td { border: 1px solid #000; padding: 5px; }
        .badge { border: 1px solid #000; padding: 2px 5px; display: inline-block; }
        canvas { display: none !important; }
        <?php endif; ?>
    </style>
</head>
<body>
<?php endif; ?>

<div class="dashboard-container">
<?php if (!$printMode && !$exportExcel): ?>
<?php include '../includes/sidebar.php'; ?>
<?php endif; ?>

<div class="main-content">

<?php if (!$printMode && !$exportExcel): ?>
<h1>📊 Báo cáo thống kê toàn diện</h1>

<!-- FILTER SECTION -->
<div class="filter-section">
    <form method="get" id="reportFilter">
        <div class="filter-row">
            <div class="filter-group">
                <label>Loại báo cáo</label>
                <select name="type" id="reportType" onchange="updateFilter()">
                    <option value="tongquan" <?= $type=='tongquan'?'selected':'' ?>>Tổng quan hệ thống</option>
                    <option value="docgia" <?= $type=='docgia'?'selected':'' ?>>Báo cáo độc giả</option>
                    <option value="sach" <?= $type=='sach'?'selected':'' ?>>Báo cáo sách</option>
                    <option value="muon" <?= $type=='muon'?'selected':'' ?>>Báo cáo mượn trả</option>
                    <option value="phat" <?= $type=='phat'?'selected':'' ?>>Báo cáo vi phạm & phạt</option>
                    <option value="the" <?= $type=='the'?'selected':'' ?>>Báo cáo thẻ đọc</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label>Tiêu chí lọc</label>
                <select name="criteria" id="criteria" onchange="updateFilter()">
                    <option value="time" <?= $criteria=='time'?'selected':'' ?>>Thời gian</option>
                    <option value="nxb" <?= $criteria=='nxb'?'selected':'' ?>>Nhà xuất bản</option>
                    <option value="theloai" <?= $criteria=='theloai'?'selected':'' ?>>Thể loại</option>
                </select>
            </div>
            
            <div class="filter-group" id="nxbGroup" style="display: <?= $criteria=='nxb'?'block':'none' ?>;">
                <label>Nhà xuất bản</label>
                <select name="nxb">
                    <option value="">Tất cả NXB</option>
                    <?php foreach ($nxbList as $n): ?>
                        <option value="<?= $n['MaNXB'] ?>" <?= $nxb==$n['MaNXB']?'selected':'' ?>>
                            <?= htmlspecialchars($n['TenNXB']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group" id="theloaiGroup" style="display: <?= $criteria=='theloai'?'block':'none' ?>;">
                <label>Thể loại</label>
                <select name="theloai">
                    <option value="">Tất cả thể loại</option>
                    <?php foreach ($theloaiList as $tl): ?>
                        <option value="<?= $tl['MaTL'] ?>" <?= $theloai==$tl['MaTL']?'selected':'' ?>>
                            <?= htmlspecialchars($tl['TenTL']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="filter-row">
            <div class="filter-group">
                <label>Từ ngày</label>
                <input type="date" name="from" value="<?= $from ?>">
            </div>
            
            <div class="filter-group">
                <label>Đến ngày</label>
                <input type="date" name="to" value="<?= $to ?>">
            </div>
            
            <div class="filter-group" id="timeGroupSelect" style="display: <?= in_array($type, ['tongquan', 'muon'])?'block':'none' ?>;">
                <label>Nhóm theo</label>
                <select name="timegroup">
                    <option value="day" <?= $timeGroup=='day'?'selected':'' ?>>Ngày</option>
                    <option value="month" <?= $timeGroup=='month'?'selected':'' ?>>Tháng</option>
                    <option value="year" <?= $timeGroup=='year'?'selected':'' ?>>Năm</option>
                </select>
            </div>
        </div>
        
        <div class="filter-row">
            <button class="btn-filter">📊 Lọc báo cáo</button>
            
            <a href="export_pdf.php?<?= http_build_query($_GET) ?>" class="btn-export pdf" target="_blank">
                📄 Xuất PDF/In
            </a>
            <a href="export_excel.php?<?= http_build_query($_GET) ?>" class="btn-export excel" target="_blank">
                📊 Xuất Excel
            </a>
        </div>
    </form>
</div>

<?php elseif ($printMode): ?>
<!-- Tiêu đề cho chế độ in -->
<div style="text-align: center; margin-bottom: 20px;">
    <h1 style="margin: 0;">BÁO CÁO THỐNG KÊ THƯ VIỆN</h1>
    <p style="margin: 5px 0;">Thời gian: <?= date('d/m/Y', strtotime($from)) ?> đến <?= date('d/m/Y', strtotime($to)) ?></p>
    <p style="margin: 5px 0;">Loại báo cáo: <?= 
        $type == 'tongquan' ? 'Tổng quan' : 
        ($type == 'docgia' ? 'Độc giả' : 
        ($type == 'sach' ? 'Sách' : 
        ($type == 'muon' ? 'Mượn trả' : 
        ($type == 'phat' ? 'Vi phạm' : 'Thẻ đọc')))) 
    ?></p>
    <p style="margin: 5px 0;">Xuất ngày: <?= date('d/m/Y H:i:s') ?></p>
</div>
<?php elseif ($exportExcel): ?>
<!-- Tiêu đề cho Excel -->
<div style="text-align: center; margin-bottom: 20px;">
    <h1 style="margin: 0;">BÁO CÁO THỐNG KÊ THƯ VIỆN</h1>
    <p style="margin: 5px 0;">Thời gian: <?= date('d/m/Y', strtotime($from)) ?> đến <?= date('d/m/Y', strtotime($to)) ?></p>
    <p style="margin: 5px 0;">Loại báo cáo: <?= 
        $type == 'tongquan' ? 'Tổng quan' : 
        ($type == 'docgia' ? 'Độc giả' : 
        ($type == 'sach' ? 'Sách' : 
        ($type == 'muon' ? 'Mượn trả' : 
        ($type == 'phat' ? 'Vi phạm' : 'Thẻ đọc')))) 
    ?></p>
</div>
<?php endif; ?>

<!-- TỔNG QUAN -->
<?php if ($type === 'tongquan'): ?>
<div class="report-summary">
    <h2 class="section-title">📈 Tổng quan hệ thống</h2>
    
    <div class="stat-grid">
        <div class="stat-card reader">
            <h2><?= number_format($stats['readers_total']) ?></h2>
            <p>👤 Tổng độc giả</p>
            <small><?= number_format($stats['readers_new']) ?> độc giả mới (<?= date('m/Y', strtotime($from)) ?>)</small>
        </div>
        
        <div class="stat-card book">
            <h2><?= number_format($stats['books_total']) ?></h2>
            <p>📚 Đầu sách</p>
            <small><?= number_format($stats['books_copies']) ?> bản sách | <?= number_format($stats['books_new']) ?> sách mới</small>
        </div>
        
        <div class="stat-card card">
            <h2><?= number_format($stats['cards_active']) ?></h2>
            <p>🪪 Thẻ còn hạn</p>
            <small><?= number_format($stats['cards_expired']) ?> hết hạn | <?= number_format($stats['cards_locked']) ?> bị khóa</small>
        </div>
        
        <div class="stat-card borrow">
            <h2><?= number_format($stats['borrows']) ?></h2>
            <p>🔄 Lượt mượn</p>
            <small><?= number_format($stats['returns']) ?> lượt trả | <?= number_format($stats['overdue']) ?> quá hạn</small>
        </div>
        
        <div class="stat-card fine">
            <h2><?= number_format($stats['fine']) ?>đ</h2>
            <p>💸 Tổng phí phạt</p>
            <small><?= number_format($stats['overdue']) ?> vi phạm</small>
        </div>
    </div>
    
    <div class="chart-grid">
        <div class="chart-card">
            <h3>📅 Biểu đồ mượn trả theo <?= $timeGroup=='day'?'ngày':($timeGroup=='month'?'tháng':'năm') ?></h3>
            <div style="height: 400px;">
                <canvas id="borrowChart"></canvas>
            </div>
        </div>
        
        <div class="chart-card">
            <h3>📚 Phân bổ sách theo thể loại</h3>
            <div style="height: 400px;">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- BÁO CÁO ĐỘC GIẢ -->
<?php if ($type === 'docgia'): ?>
<div class="report-summary">
    <h2 class="section-title">👤 Báo cáo độc giả</h2>
    
    <div class="stat-grid">
        <div class="stat-card">
            <h2><?= number_format($readers_total) ?></h2>
            <p>Tổng độc giả</p>
            <small>(<?= date('d/m/Y', strtotime($from)) ?> - <?= date('d/m/Y', strtotime($to)) ?>)</small>
        </div>
        
        <?php if (!empty($readerStats)): ?>
        <?php foreach ($readerStats as $stat): ?>
        <div class="stat-card">
            <h2><?= number_format($stat['so_luong']) ?></h2>
            <p><?= $stat['trang_thai_the'] ?></p>
            <small><?= $stat['ty_le'] ?>%</small>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <h3>🏆 Top 20 độc giả mượn nhiều nhất (<?= date('d/m/Y', strtotime($from)) ?> - <?= date('d/m/Y', strtotime($to)) ?>)</h3>
    
    <table class="table">
        <thead>
            <tr>
                <th>STT</th>
                <th>Họ tên</th>
                <th>Số lượt mượn</th>
                <th>Số lần quá hạn</th>
                <th>Tổng tiền phạt</th>
                <th>Hạn thẻ</th>
                <th>Liên hệ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($readerData)): ?>
            <?php foreach ($readerData as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($r['HoTen']) ?></strong></td>
                <td><span class="badge badge-info"><?= $r['so_luot_muon'] ?></span></td>
                <td><span class="badge badge-<?= $r['so_lan_quahan'] > 0 ? 'danger' : 'success' ?>"><?= $r['so_lan_quahan'] ?></span></td>
                <td><strong><?= number_format($r['tong_tien_phat']) ?>đ</strong></td>
                <td>
                    <?php if ($r['NgayHetHan']): ?>
                    <span class="badge badge-<?= strtotime($r['NgayHetHan']) > time() ? 'success' : 'danger' ?>">
                        <?= date('d/m/Y', strtotime($r['NgayHetHan'])) ?>
                    </span>
                    <?php else: ?>
                    <span class="badge badge-warning">Chưa có thẻ</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($r['Email']) ?><br><?= htmlspecialchars($r['SoDienThoai']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr>
                <td colspan="7" style="text-align: center;">Không có dữ liệu</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- BÁO CÁO SÁCH -->
<?php if ($type === 'sach'): ?>
<div class="report-summary">
    <h2 class="section-title">📚 Báo cáo sách 
        <?php if ($criteria === 'nxb' && $nxb !== ''): ?>
        - NXB: <?= htmlspecialchars(array_column($nxbList, 'TenNXB', 'MaNXB')[$nxb] ?? $nxb) ?>
        <?php elseif ($criteria === 'theloai' && $theloai !== ''): ?>
        - Thể loại: <?= htmlspecialchars(array_column($theloaiList, 'TenTL', 'MaTL')[$theloai] ?? $theloai) ?>
        <?php elseif ($criteria === 'time'): ?>
        - Nhập từ <?= date('d/m/Y', strtotime($from)) ?> đến <?= date('d/m/Y', strtotime($to)) ?>
        <?php endif; ?>
    </h2>
    
    <?php if (!empty($nxbStatsData)): ?>
    <div class="stat-grid">
        <?php foreach ($nxbStatsData as $nxbStat): ?>
        <div class="stat-card">
            <h2><?= number_format($nxbStat['so_dau_sach']) ?></h2>
            <p><?= htmlspecialchars($nxbStat['TenNXB'] ?? 'Không có NXB') ?></p>
            <small><?= $nxbStat['so_ban_sach'] ?> bản sách</small>
            <?php if ($nxbStat['ty_le']): ?>
            <small><?= $nxbStat['ty_le'] ?>% tổng sách</small>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <h3>📖 Danh sách sách 
        <?php if ($criteria === 'nxb' && $nxb !== ''): ?>
        thuộc NXB: <?= htmlspecialchars(array_column($nxbList, 'TenNXB', 'MaNXB')[$nxb] ?? $nxb) ?>
        <?php elseif ($criteria === 'theloai' && $theloai !== ''): ?>
        thuộc thể loại: <?= htmlspecialchars(array_column($theloaiList, 'TenTL', 'MaTL')[$theloai] ?? $theloai) ?>
        <?php elseif ($criteria === 'time'): ?>
        nhập từ <?= date('d/m/Y', strtotime($from)) ?> đến <?= date('d/m/Y', strtotime($to)) ?>
        <?php endif; ?>
    </h3>
    
    <table class="table">
        <thead>
            <tr>
                <th>Mã sách</th>
                <th>Tên sách</th>
                <th>Lĩnh vực</th>
                <th>NXB</th>
                <th>Năm XB</th>
                <th>Tổng số bản</th>
                <th>Tình trạng bản sách</th>
                <th>Số thể loại</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($bookStatsData)): ?>
            <?php foreach ($bookStatsData as $book): ?>
            <tr>
                <td><code><?= htmlspecialchars($book['MaDS']) ?></code></td>
                <td><strong><?= htmlspecialchars($book['TenSach']) ?></strong></td>
                <td><?= htmlspecialchars($book['LinhVuc']) ?></td>
                <td><?= htmlspecialchars($book['TenNXB'] ?? 'Không có NXB') ?></td>
                <td><?= $book['NamXuatBan'] ?></td>
                <td><?= $book['TongSoBan'] ?></td>
                <td>
                    <?php if ($book['CoSan'] > 0): ?>
                    <span class="badge badge-success">Có sẵn: <?= $book['CoSan'] ?></span><br>
                    <?php endif; ?>
                    <?php if ($book['DangMuon'] > 0): ?>
                    <span class="badge badge-warning">Đang mượn: <?= $book['DangMuon'] ?></span><br>
                    <?php endif; ?>
                    <?php if ($book['BaoTri'] > 0): ?>
                    <span class="badge badge-info">Bảo trì: <?= $book['BaoTri'] ?></span><br>
                    <?php endif; ?>
                    <?php if ($book['Mat'] > 0): ?>
                    <span class="badge badge-danger">Mất: <?= $book['Mat'] ?></span><br>
                    <?php endif; ?>
                </td>
                <td><?= $book['SoTheLoai'] ?></td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr>
                <td colspan="8" style="text-align: center;">
                    <?php if ($criteria === 'nxb' && $nxb !== ''): ?>
                    Không có sách nào thuộc NXB đã chọn
                    <?php elseif ($criteria === 'theloai' && $theloai !== ''): ?>
                    Không có sách nào thuộc thể loại đã chọn
                    <?php else: ?>
                    Không có dữ liệu sách trong khoảng thời gian này
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if (!empty($newBooksData) && ($criteria === 'time' || ($criteria !== 'nxb' && $criteria !== 'theloai'))): ?>
    <h3>🆕 Sách mới nhập trong kỳ (<?= date('d/m/Y', strtotime($from)) ?> - <?= date('d/m/Y', strtotime($to)) ?>)</h3>
    <table class="table">
        <thead>
            <tr>
                <th>STT</th>
                <th>Tên sách</th>
                <th>NXB</th>
                <th>Ngày nhập</th>
                <th>Số lượng nhập</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($newBooksData as $i => $book): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($book['TenSach']) ?></strong></td>
                <td><?= htmlspecialchars($book['TenNXB'] ?? 'Không có NXB') ?></td>
                <td><?= date('d/m/Y', strtotime($book['NgayNhap'])) ?></td>
                <td><?= $book['SoLuongNhap'] ?> bản</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- BÁO CÁO MƯỢN TRẢ -->
<?php if ($type === 'muon'): ?>
<div class="report-summary">
    <h2 class="section-title">🔄 Báo cáo mượn trả</h2>
    
    <?php if (isset($borrowStatsData) && !empty($borrowStatsData)): ?>
    <div class="stat-grid">
        <div class="stat-card">
            <h2><?= number_format($borrowStatsData['tong_luot_muon'] ?? 0) ?></h2>
            <p>Tổng lượt mượn</p>
        </div>
        <div class="stat-card">
            <h2><?= number_format($borrowStatsData['so_doc_gia_muon'] ?? 0) ?></h2>
            <p>Số độc giả mượn</p>
        </div>
        <div class="stat-card">
            <h2><?= number_format($borrowStatsData['thoi_gian_muon_tb'] ?? 0, 1) ?></h2>
            <p>Thời gian mượn TB (ngày)</p>
        </div>
        <div class="stat-card">
            <h2><?= $borrowStatsData['ty_le_chua_tra'] ?? '0' ?>%</h2>
            <p>Tỷ lệ chưa trả</p>
        </div>
    </div>
    <?php else: ?>
    <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; border: 1px solid #ffeaa7;">
        <p style="margin: 0; color: #856404;">⚠️ Không có thống kê dữ liệu mượn trả trong khoảng thời gian này</p>
    </div>
    <?php endif; ?>
    
    <?php if ($type === 'tongquan' || $type === 'muon'): ?>
    <h3>📅 Biểu đồ mượn trả theo <?= $timeGroup=='day'?'ngày':($timeGroup=='month'?'tháng':'năm') ?></h3>
    <div style="height: 400px; margin: 20px 0; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <?php if (!empty($borrowChartData)): ?>
        <canvas id="borrowChart"></canvas>
        <?php else: ?>
        <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #7f8c8d;">
            <p>Không có dữ liệu biểu đồ trong khoảng thời gian này</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <h3>📖 Top 25 sách được mượn nhiều nhất 
        <?php if ($criteria === 'nxb' && $nxb !== ''): ?>
        - NXB: <?= htmlspecialchars(array_column($nxbList, 'TenNXB', 'MaNXB')[$nxb] ?? $nxb) ?>
        <?php elseif ($criteria === 'theloai' && $theloai !== ''): ?>
        - Thể loại: <?= htmlspecialchars(array_column($theloaiList, 'TenTL', 'MaTL')[$theloai] ?? $theloai) ?>
        <?php endif; ?>
        (<?= date('d/m/Y', strtotime($from)) ?> - <?= date('d/m/Y', strtotime($to)) ?>)
    </h3>
    
    <table class="table">
        <thead>
            <tr>
                <th>STT</th>
                <th>Tên sách</th>
                <th>NXB</th>
                <th>Số lượt mượn</th>
                <th>Số độc giả</th>
                <th>Số lần quá hạn</th>
                <th>Tổng tiền phạt</th>
            </tr>
        </thead>
        <tbody>
            <?php if (isset($topBooksData) && !empty($topBooksData)): ?>
            <?php foreach ($topBooksData as $i => $book): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($book['TenSach']) ?></strong></td>
                <td><?= htmlspecialchars($book['TenNXB'] ?? 'Không có NXB') ?></td>
                <td><span class="badge badge-info"><?= $book['so_luot_muon'] ?></span></td>
                <td><?= $book['so_doc_gia'] ?></td>
                <td><span class="badge badge-<?= $book['so_lan_quahan'] > 0 ? 'danger' : 'success' ?>"><?= $book['so_lan_quahan'] ?></span></td>
                <td><strong><?= number_format($book['tong_tien_phat']) ?>đ</strong></td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr>
                <td colspan="7" style="text-align: center;">
                    <?php if ($criteria === 'nxb' && $nxb !== ''): ?>
                    Không có dữ liệu mượn trả cho NXB đã chọn trong khoảng thời gian này
                    <?php elseif ($criteria === 'theloai' && $theloai !== ''): ?>
                    Không có dữ liệu mượn trả cho thể loại đã chọn trong khoảng thời gian này
                    <?php else: ?>
                    Không có dữ liệu mượn trả trong khoảng thời gian này
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- BÁO CÁO VI PHẠM -->
<?php if ($type === 'phat'): ?>
<div class="report-summary">
    <h2 class="section-title">⚠️ Báo cáo vi phạm & phạt</h2>
    
    <?php if (!empty($violationStatsData)): ?>
    <div class="stat-grid">
        <div class="stat-card">
            <h2><?= number_format($violationStatsData['tong_vi_pham']) ?></h2>
            <p>Tổng vi phạm</p>
        </div>
        <div class="stat-card">
            <h2><?= number_format($violationStatsData['da_bi_phat']) ?></h2>
            <p>Đã bị phạt</p>
        </div>
        <div class="stat-card">
            <h2><?= number_format($violationStatsData['dang_qua_han']) ?></h2>
            <p>Đang quá hạn</p>
        </div>
        <div class="stat-card">
            <h2><?= number_format($violationStatsData['tong_tien_phat']) ?>đ</h2>
            <p>Tổng tiền phạt</p>
        </div>
        <div class="stat-card">
            <h2><?= number_format($violationStatsData['tien_da_thu']) ?>đ</h2>
            <p>Tiền đã thu</p>
        </div>
        <div class="stat-card">
            <h2><?= number_format($violationStatsData['tien_con_no']) ?>đ</h2>
            <p>Tiền còn nợ</p>
        </div>
    </div>
    <?php endif; ?>
    
    <h3>📋 Chi tiết vi phạm (<?= date('d/m/Y', strtotime($from)) ?> - <?= date('d/m/Y', strtotime($to)) ?>)</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Mã CTMT</th>
                <th>Độc giả</th>
                <th>Tên sách</th>
                <th>Ngày mượn</th>
                <th>Hạn trả</th>
                <th>Ngày trả thực</th>
                <th>Số ngày trễ</th>
                <th>Tiền phạt</th>
                <th>Trạng thái</th>
                <th>Ngày đóng phạt</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($violationData)): ?>
            <?php foreach ($violationData as $violation): ?>
            <tr>
                <td><code><?= htmlspecialchars($violation['MaCTMT']) ?></code></td>
                <td><strong><?= htmlspecialchars($violation['TenDocGia']) ?></strong></td>
                <td><?= htmlspecialchars($violation['TenSach']) ?></td>
                <td><?= date('d/m/Y', strtotime($violation['NgayMuon'])) ?></td>
                <td><?= date('d/m/Y', strtotime($violation['NgayHenTra'])) ?></td>
                <td>
                    <?= $violation['NgayTraThucTe'] ? date('d/m/Y', strtotime($violation['NgayTraThucTe'])) : '<span class="badge badge-warning">Chưa trả</span>' ?>
                </td>
                <td>
                    <span class="badge badge-<?= $violation['so_ngay_tre'] > 0 ? 'danger' : 'warning' ?>">
                        <?= $violation['so_ngay_tre'] > 0 ? $violation['so_ngay_tre'] . ' ngày' : 'Sắp hết hạn' ?>
                    </span>
                </td>
                <td><strong><?= number_format($violation['TienPhatTreHan']) ?>đ</strong></td>
                <td>
                    <?php
                    $statusClass = '';
                    if (strpos($violation['trang_thai'], 'Đang quá hạn') !== false) $statusClass = 'badge-danger';
                    elseif (strpos($violation['trang_thai'], 'Đã trả trễ') !== false) $statusClass = 'badge-warning';
                    else $statusClass = 'badge-info';
                    ?>
                    <span class="badge <?= $statusClass ?>"><?= $violation['trang_thai'] ?></span>
                </td>
                <td>
                    <?= $violation['NgayDongPhat'] ? date('d/m/Y', strtotime($violation['NgayDongPhat'])) : '<span class="badge badge-danger">Chưa đóng</span>' ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr>
                <td colspan="10" style="text-align: center;">Không có vi phạm trong khoảng thời gian này</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- BÁO CÁO THẺ ĐỌC -->
<?php if ($type === 'the'): ?>
<div class="report-summary">
    <h2 class="section-title">🪪 Báo cáo thẻ đọc</h2>
    
    <?php if (!empty($cardSummary)): ?>
    <div class="stat-grid">
        <?php foreach ($cardSummary as $summary): ?>
            <?php if (!empty($summary['TrangThai']) && !empty($summary['hieu_luc'])): ?>
            <div class="stat-card">
                <h2><?= number_format($summary['so_luong']) ?></h2>
                <p><?= $summary['TrangThai'] ?> - <?= $summary['hieu_luc'] ?></p>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <h3>📋 Danh sách thẻ đọc</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Số thẻ</th>
                <th>Độc giả</th>
                <th>Ngày cấp</th>
                <th>Ngày hết hạn</th>
                <th>Trạng thái</th>
                <th>Hiệu lực</th>
                <th>Số ngày còn lại</th>
                <th>Tiền cọc</th>
                <th>Số phiếu mượn</th>
                <th>Số lượt mượn</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($cardStats)): ?>
            <?php foreach ($cardStats as $card): ?>
            <tr>
                <td><code><?= htmlspecialchars($card['SoThe']) ?></code></td>
                <td><strong><?= htmlspecialchars($card['HoTen']) ?></strong></td>
                <td><?= date('d/m/Y', strtotime($card['NgayCap'])) ?></td>
                <td><?= date('d/m/Y', strtotime($card['NgayHetHan'])) ?></td>
                <td>
                    <?php
                    $statusClass = '';
                    switch($card['TrangThai']) {
                        case 'HoatDong': $statusClass = 'badge-success'; break;
                        case 'HetHan': $statusClass = 'badge-warning'; break;
                        case 'BiKhoa': $statusClass = 'badge-danger'; break;
                        default: $statusClass = 'badge-info';
                    }
                    ?>
                    <span class="badge <?= $statusClass ?>"><?= $card['TrangThai'] ?></span>
                </td>
                <td>
                    <span class="badge badge-<?= $card['tinh_trang_hieu_luc'] == 'Còn hạn' ? 'success' : 'danger' ?>">
                        <?= $card['tinh_trang_hieu_luc'] ?>
                    </span>
                </td>
                <td>
                    <?php if ($card['so_ngay_con_lai'] > 0): ?>
                    <span class="badge badge-success"><?= $card['so_ngay_con_lai'] ?> ngày</span>
                    <?php else: ?>
                    <span class="badge badge-danger"><?= abs($card['so_ngay_con_lai']) ?> ngày</span>
                    <?php endif; ?>
                </td>
                <td><?= number_format($card['SoTienCoc']) ?>đ</td>
                <td><?= $card['so_phieu_muon'] ?></td>
                <td><span class="badge badge-info"><?= $card['so_luot_muon'] ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr>
                <td colspan="10" style="text-align: center;">Không có dữ liệu</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

</div>
</div>

<?php if (!$exportExcel): ?>
<script>
function updateFilter() {
    const type = document.getElementById('reportType').value;
    const criteria = document.getElementById('criteria').value;
    const timeGroupSelect = document.getElementById('timeGroupSelect');
    const nxbGroup = document.getElementById('nxbGroup');
    const theloaiGroup = document.getElementById('theloaiGroup');
    
    // Hiển thị/ẩn nhóm thời gian
    if (type === 'tongquan' || type === 'muon') {
        timeGroupSelect.style.display = 'block';
    } else {
        timeGroupSelect.style.display = 'none';
    }
    
    // Hiển thị/ẩn filter NXB và thể loại
    nxbGroup.style.display = criteria === 'nxb' ? 'block' : 'none';
    theloaiGroup.style.display = criteria === 'theloai' ? 'block' : 'none';
}

// Gọi hàm khi trang tải xong
document.addEventListener('DOMContentLoaded', updateFilter);

// Thêm nút in và xuất file
document.addEventListener('DOMContentLoaded', function() {
    // Thêm nút in
    const printBtn = document.createElement('button');
    printBtn.innerHTML = '🖨️ In báo cáo';
    printBtn.className = 'btn-export';
    printBtn.style.background = '#3498db';
    printBtn.style.marginLeft = '10px';
    printBtn.onclick = function() {
        window.print();
    };
    
    // Thêm vào container export-buttons
    const exportContainer = document.querySelector('.export-buttons');
    if (exportContainer) {
        exportContainer.appendChild(printBtn);
    }
    
    // Ẩn biểu đồ khi in
    const style = document.createElement('style');
    style.innerHTML = `
        @media print {
            .filter-section, .btn-filter, .export-buttons { display: none !important; }
            .sidebar { display: none !important; }
            .main-content { margin-left: 0 !important; }
            canvas { display: none !important; }
            .stat-card { break-inside: avoid; }
            .table { page-break-inside: avoid; }
        }
    `;
    document.head.appendChild(style);
});

// Hàm xuất Excel đơn giản
function exportToExcel() {
    // Tạo một bảng ẩn chứa dữ liệu
    const table = document.createElement('table');
    
    // Copy nội dung báo cáo
    const content = document.querySelector('.report-summary').cloneNode(true);
    
    // Ẩn các phần tử không cần thiết
    const charts = content.querySelectorAll('canvas');
    charts.forEach(chart => chart.remove());
    
    // Tạo file Excel
    const html = `
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                table { border-collapse: collapse; width: 100%; }
                th, td { border: 1px solid #000; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; }
            </style>
        </head>
        <body>
            <h1>Báo cáo thống kê</h1>
            ${content.innerHTML}
        </body>
        </html>
    `;
    
    // Tạo blob và download
    const blob = new Blob([html], {type: 'application/vnd.ms-excel'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'bao_cao_<?= date('Ymd_His') ?>.xls';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
</script>
</body>
</html>
<?php endif; ?>