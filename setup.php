<?php
require_once 'db.php';

echo "🚀 KHỞI TẠO CSDL THƯ VIỆN\n";
echo str_repeat("=", 80) . "\n\n";
date_default_timezone_set('Asia/Ho_Chi_Minh');

class LibraryCodeGenerator {
    private $pdo;
    private $counter = [];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function generateDauSachCode($maTL, $tenSach = null) {
        if ($tenSach) {
            $stmt = $this->pdo->prepare("
                SELECT ds.MaDS 
                FROM dau_sach ds
                JOIN the_loai tl ON ds.MaTL = tl.MaTL
                WHERE ds.TenSach = ? AND tl.MaTL = ?
            ");
            $stmt->execute([$tenSach, $maTL]);
            $existingCode = $stmt->fetchColumn();
            
            if ($existingCode) {
                return $existingCode;
            }
        }
        
        $prefix = $maTL . '-';
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(MAX(CAST(SUBSTRING(MaDS, LENGTH(?) + 1) AS UNSIGNED)), 0) as max_num 
            FROM dau_sach 
            WHERE MaDS LIKE CONCAT(?, '%')
            AND MaTL = ?
        ");
        $stmt->execute([$prefix, $prefix, $maTL]);
        $max = $stmt->fetchColumn();
        $nextNum = (int)$max + 1;
        
        return $prefix . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
    }
    
    public function generateBanSachCodes($maDS, $soLuong) {
        $banSachList = [];
        for ($i = 1; $i <= $soLuong; $i++) {
            $banSachList[] = $maDS . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
        }
        return $banSachList;
    }
    
    public function generateMaNV() {
        return $this->getSequentialCodeFromDB('nhan_vien', 'MaNV', 'NV', 2);
    }
    
    public function generateMaDG() {
        return $this->getSequentialCodeFromDB('doc_gia', 'MaDG', 'DG', 3);
    }
    
    public function generateMaTG() {
        return $this->getSequentialCodeFromDB('tac_gia', 'MaTG', 'TG', 3);
    }
    
    public function generateMaNXB() {
        return $this->getSequentialCodeFromDB('nha_xuat_ban', 'MaNXB', 'NXB', 2);
    }
    
    public function generateMaTB() {
        return $this->getSequentialCodeFromDB('thong_bao', 'MaTB', 'TB', 3);
    }
    
    public function generateSoThe($maDG, $stt = 1) {
        return 'TV-' . $maDG . '-' . $stt;
    }
    
    public function generateMaPM($maDG, $ngayMuon, $stt = 1) {
        $dateYMD = date('ymd', strtotime($ngayMuon));
        return 'PM-' . $maDG . '-' . $dateYMD . '-' . str_pad($stt, 2, '0', STR_PAD_LEFT);
    }
    
    public function generateMaCTMT($ngayMuon, $stt, $maBS) {
        $dateYMD = date('ymd', strtotime($ngayMuon));
        $bsSuffix = substr($maBS, -5);
        return 'CTMT' . $dateYMD . str_pad($stt, 2, '0', STR_PAD_LEFT) . '-' . $bsSuffix;
    }
    
    public function generateMaPGH($maCTMT, $stt = 1) {
        return 'PGH-' . $maCTMT . '-' . str_pad($stt, 2, '0', STR_PAD_LEFT);
    }
    
    public function generateMaPGHT($soThe, $stt = 1) {
        $dateYMD = date('ymd');
        $soTheShort = substr($soThe, 3);
        return 'PGHT-' . $soTheShort . '-' . $dateYMD . '-' . str_pad($stt, 2, '0', STR_PAD_LEFT);
    }
    
    public function generateMaGD($soThe, $ngayGD, $loai, $stt = 1) {
        $dateYMD = date('ymd', strtotime($ngayGD));
        $soTheShort = substr($soThe, 3);
        return 'GD-' . $soTheShort . '-' . $dateYMD . '-' . strtoupper($loai) . str_pad($stt, 2, '0', STR_PAD_LEFT);
    }
    
    private function getSequentialCodeFromDB($table, $field, $prefix, $digits) {
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(MAX(CAST(SUBSTRING($field, LENGTH(?) + 1) AS UNSIGNED)), 0) as max_num 
            FROM $table WHERE $field LIKE CONCAT(?, '%')
        ");
        $stmt->execute([$prefix, $prefix]);
        $max = $stmt->fetchColumn();
        $nextNum = (int)$max + 1;
        return $prefix . str_pad($nextNum, $digits, '0', STR_PAD_LEFT);
    }
}

try {
    // Tạo database nếu chưa tồn tại
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");
    logMsg("✅ Database: $dbname", 'success');

    $gen = new LibraryCodeGenerator($pdo);
    logMsg("✅ Đã khởi tạo bộ sinh mã", 'success');

    // 1. TẠO CẤU TRÚC BẢNG
    logMsg("Đang tạo cấu trúc bảng...", 'info');
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Xóa bảng cũ nếu tồn tại
    $dropTables = [
        'thong_bao', 'cai_dat', 'quy_dinh', 'giao_dich', 'phieu_gia_han_the',
        'phieu_gia_han', 'chi_tiet_muon_tra', 'phieu_muon', 'viet_sach',
        'ban_sach', 'dau_sach', 'tac_gia', 'nha_xuat_ban', 'the_loai',
        'linh_vuc', 'the_thu_vien', 'tai_khoan', 'doc_gia', 'nhan_vien'
    ];
    
    foreach ($dropTables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS `$table`");
    }
    
    // Tạo bảng mới
    $tableDefinitions = [
        // NHÂN VIÊN
        "CREATE TABLE nhan_vien (
            MaNV VARCHAR(10) PRIMARY KEY,
            HoTen VARCHAR(150) NOT NULL,
            Email VARCHAR(100),
            ChucVu ENUM('Admin','ThuThu','NhanVienSach'),
            TrangThai ENUM('HoatDong','NgungHoatDong') DEFAULT 'HoatDong'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // ĐỘC GIẢ
        "CREATE TABLE doc_gia (
            MaDG VARCHAR(10) PRIMARY KEY,
            HoTen VARCHAR(150) NOT NULL,
            NgaySinh DATE,
            GioiTinh ENUM('Nam','Nu'),
            DiaChi VARCHAR(255),
            SoDienThoai VARCHAR(20),
            Email VARCHAR(100),
            CCCD VARCHAR(20) UNIQUE,
            NgayDangKy DATE DEFAULT (CURRENT_DATE),
            TrangThaiDuyet ENUM('ChoDuyet','DaDuyet','TuChoi') DEFAULT 'ChoDuyet',
            MaNV_Duyet VARCHAR(10),
            NgayDuyet DATETIME,
            LyDoTuChoi VARCHAR(500),
            FOREIGN KEY (MaNV_Duyet) REFERENCES nhan_vien(MaNV) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // TÀI KHOẢN
        "CREATE TABLE tai_khoan (
            MaTK INT AUTO_INCREMENT PRIMARY KEY,
            MaNV VARCHAR(10) UNIQUE,
            MaDG VARCHAR(10) UNIQUE,
            MatKhau VARCHAR(255) NOT NULL,
            IsFirstLogin BOOLEAN DEFAULT TRUE,
            TrangThai ENUM('HoatDong','NgungHoatDong') DEFAULT 'HoatDong',
            CONSTRAINT chk_tk CHECK (
                (MaNV IS NOT NULL AND MaDG IS NULL) OR 
                (MaNV IS NULL AND MaDG IS NOT NULL)
            ),
            FOREIGN KEY (MaNV) REFERENCES nhan_vien(MaNV) ON DELETE CASCADE,
            FOREIGN KEY (MaDG) REFERENCES doc_gia(MaDG) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // THẺ THƯ VIỆN
        "CREATE TABLE the_thu_vien (
            SoThe VARCHAR(20) PRIMARY KEY,
            MaDG VARCHAR(10) UNIQUE,
            NgayCap DATE DEFAULT (CURRENT_DATE),
            NgayHetHan DATE NOT NULL,
            TrangThai ENUM('HoatDong','HetHan','BiKhoa') DEFAULT 'HoatDong',
            SoTienCoc DECIMAL(12,2) DEFAULT 0,
            FOREIGN KEY (MaDG) REFERENCES doc_gia(MaDG) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // LĨNH VỰC
        "CREATE TABLE linh_vuc (
            MaLV VARCHAR(20) PRIMARY KEY,
            TenLV VARCHAR(100) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // THỂ LOẠI
        "CREATE TABLE the_loai (
            MaTL VARCHAR(20) PRIMARY KEY,
            TenTL VARCHAR(100) NOT NULL,
            MaLV VARCHAR(20) NOT NULL,
            FOREIGN KEY (MaLV) REFERENCES linh_vuc(MaLV) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // NHÀ XUẤT BẢN
        "CREATE TABLE nha_xuat_ban (
            MaNXB VARCHAR(10) PRIMARY KEY,
            TenNXB VARCHAR(150) NOT NULL,
            DiaChi VARCHAR(255),
            SoDienThoai VARCHAR(20),
            Email VARCHAR(100)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // TÁC GIẢ
        "CREATE TABLE tac_gia (
            MaTG VARCHAR(10) PRIMARY KEY,
            HoTen VARCHAR(150) NOT NULL,
            NoiLamViec VARCHAR(150)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // ĐẦU SÁCH
        "CREATE TABLE dau_sach (
            MaDS VARCHAR(20) PRIMARY KEY,
            TenSach VARCHAR(200) NOT NULL,
            MaTL VARCHAR(20) NOT NULL,
            MaNXB VARCHAR(10),
            HinhAnh VARCHAR(255),
            NamXuatBan YEAR,
            SoTrang INT,
            SoSach INT DEFAULT 0,
            GiaSach DECIMAL(12,2),
            TomTat TEXT,
            NgayNhap DATE DEFAULT (CURRENT_DATE),
            TrangThai ENUM('HoatDong','NgungHoatDong') DEFAULT 'HoatDong',
            FOREIGN KEY (MaTL) REFERENCES the_loai(MaTL) ON DELETE CASCADE,
            FOREIGN KEY (MaNXB) REFERENCES nha_xuat_ban(MaNXB) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // BẢN SÁCH
        "CREATE TABLE ban_sach (
            MaBS VARCHAR(30) PRIMARY KEY,
            MaDS VARCHAR(20) NOT NULL,
            TinhTrang ENUM('Moi','Tot','Cu','Hong') DEFAULT 'Moi',
            TrangThai ENUM('CoSan','DangMuon','Mat','BaoTri') DEFAULT 'CoSan',
            FOREIGN KEY (MaDS) REFERENCES dau_sach(MaDS) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // VIẾT SÁCH
        "CREATE TABLE viet_sach (
            MaTG VARCHAR(10) NOT NULL,
            MaDS VARCHAR(20) NOT NULL,
            PRIMARY KEY (MaTG, MaDS),
            FOREIGN KEY (MaTG) REFERENCES tac_gia(MaTG) ON DELETE CASCADE,
            FOREIGN KEY (MaDS) REFERENCES dau_sach(MaDS) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // PHIẾU MƯỢN
        "CREATE TABLE phieu_muon (
            MaPM VARCHAR(50) PRIMARY KEY,
            SoThe VARCHAR(20) NOT NULL,
            NgayMuon DATETIME DEFAULT CURRENT_TIMESTAMP,
            TrangThaiDuyet ENUM('ChoDuyet','DaDuyet') DEFAULT 'ChoDuyet',
            FOREIGN KEY (SoThe) REFERENCES the_thu_vien(SoThe) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // CHI TIẾT MƯỢN TRẢ
        "CREATE TABLE chi_tiet_muon_tra (
            MaCTMT VARCHAR(40) PRIMARY KEY,
            MaPM VARCHAR(50) NOT NULL,
            MaBS VARCHAR(30) NOT NULL,
            MaNV VARCHAR(10),
            NgayHenTra DATE NOT NULL,
            NgayTraThucTe DATE,
            TinhTrangSach ENUM('Tot','HuHong','Mat'),
            TrangThaiDuyet ENUM('ChoDuyet','DaDuyet','DaHuy') DEFAULT 'ChoDuyet',
            TienPhatTreHan DECIMAL(12,2) DEFAULT 0,
            SoLanGiaHan INT DEFAULT 0,
            GhiChuTinhTrang VARCHAR(500),
            PhatHuHong DECIMAL(12,2) DEFAULT 0,
            PhatMatSach DECIMAL(12,2) DEFAULT 0,
            FOREIGN KEY (MaPM) REFERENCES phieu_muon(MaPM) ON DELETE CASCADE,
            FOREIGN KEY (MaBS) REFERENCES ban_sach(MaBS) ON DELETE CASCADE,
            FOREIGN KEY (MaNV) REFERENCES nhan_vien(MaNV) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // PHIẾU GIA HẠN SÁCH
        "CREATE TABLE phieu_gia_han (
            MaPGH VARCHAR(40) PRIMARY KEY,
            MaCTMT VARCHAR(40) NOT NULL UNIQUE,
            NgayYeuCau DATETIME DEFAULT CURRENT_TIMESTAMP,
            TrangThaiDuyet ENUM('ChoDuyet','DaDuyet','TuChoi') DEFAULT 'ChoDuyet',
            MaNV VARCHAR(10),
            NgayDuyet DATETIME,
            LyDoTuChoi VARCHAR(500),
            FOREIGN KEY (MaCTMT) REFERENCES chi_tiet_muon_tra(MaCTMT) ON DELETE CASCADE,
            FOREIGN KEY (MaNV) REFERENCES nhan_vien(MaNV) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // PHIẾU GIA HẠN THẺ
        "CREATE TABLE phieu_gia_han_the (
            MaPGHT VARCHAR(40) PRIMARY KEY,
            SoThe VARCHAR(20) NOT NULL,
            NgayYeuCau DATETIME DEFAULT CURRENT_TIMESTAMP,
            TrangThaiDuyet ENUM('ChoDuyet','DaDuyet','TuChoi') DEFAULT 'ChoDuyet',
            MaNV VARCHAR(10),
            NgayDuyet DATETIME,
            LyDoTuChoi VARCHAR(500),
            FOREIGN KEY (SoThe) REFERENCES the_thu_vien(SoThe) ON DELETE CASCADE,
            FOREIGN KEY (MaNV) REFERENCES nhan_vien(MaNV) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // GIAO DỊCH
        "CREATE TABLE giao_dich (
            MaGD VARCHAR(50) PRIMARY KEY,
            SoThe VARCHAR(20) NOT NULL,
            LoaiGiaoDich ENUM('NopCoc','HoanCoc','DongPhat','GiaHanThe','LamLaiThe') NOT NULL,
            SoTien DECIMAL(12,2) NOT NULL,
            NgayGiaoDich DATETIME DEFAULT CURRENT_TIMESTAMP,
            MaNV VARCHAR(10) NOT NULL,
            PhuongThucTT ENUM('TienMat','ChuyenKhoan') DEFAULT 'TienMat',
            TrangThaiTT ENUM('DaThanhToan','ChoThanhToan') DEFAULT 'DaThanhToan',
            FOREIGN KEY (SoThe) REFERENCES the_thu_vien(SoThe) ON DELETE CASCADE,
            FOREIGN KEY (MaNV) REFERENCES nhan_vien(MaNV) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // QUY ĐỊNH
        "CREATE TABLE quy_dinh (
            MaQD VARCHAR(10) PRIMARY KEY,
            TenQD VARCHAR(150) NOT NULL,
            GiaTri DECIMAL(12,2) NOT NULL,
            MoTa VARCHAR(255),
            DonVi VARCHAR(20),
            NgayCapNhat DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            MaNV VARCHAR(10),
            FOREIGN KEY (MaNV) REFERENCES nhan_vien(MaNV) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // CÀI ĐẶT
        "CREATE TABLE cai_dat (
            MaCaiDat VARCHAR(50) PRIMARY KEY,
            TenCaiDat VARCHAR(100) NOT NULL,
            GiaTri TEXT,
            Nhom VARCHAR(50),
            MoTa VARCHAR(255),
            CapNhatCuoi DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            MaNV VARCHAR(10),
            FOREIGN KEY (MaNV) REFERENCES nhan_vien(MaNV) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // THÔNG BÁO
        "CREATE TABLE thong_bao (
            MaTB VARCHAR(20) PRIMARY KEY,
            MaTK INT NOT NULL,
            TieuDe VARCHAR(255),
            NoiDung TEXT,
            NgayTao DATETIME DEFAULT CURRENT_TIMESTAMP,
            TrangThai ENUM('ChuaXem','DaXem','An') DEFAULT 'ChuaXem',
            FOREIGN KEY (MaTK) REFERENCES tai_khoan(MaTK) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];

    foreach ($tableDefinitions as $sql) {
        $pdo->exec($sql);
        $tableName = preg_match('/CREATE TABLE (\w+)/', $sql, $matches) ? $matches[1] : 'table';
        logMsg("✓ Tạo bảng: $tableName", 'success');
    }
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    logMsg("✅ Tạo 19 bảng thành công", 'success');

    // 2. NHẬP DỮ LIỆU MẪU
    echo "\n" . str_repeat("=", 80) . "\n";
    echo "📚 NHẬP DỮ LIỆU MẪU\n";
    echo str_repeat("=", 80) . "\n\n";

    // 2.1 NHÂN VIÊN - Sửa lỗi: tạo mã thủ công cho lần đầu
    logMsg("--- NHÂN VIÊN ---", 'info');
    $stmtNV = $pdo->prepare("INSERT INTO nhan_vien (MaNV, HoTen, Email, ChucVu, TrangThai) VALUES (?, ?, ?, ?, 'HoatDong')");
    
    // Tạo 3 nhân viên với mã cố định
    $nvData = [
        ['NV01', 'Nguyễn Văn Admin', 'admin@thuvien.edu.vn', 'Admin'],
        ['NV02', 'Trần Thị Thủ Thư', 'thuthu@thuvien.edu.vn', 'ThuThu'],
        ['NV03', 'Lê Văn Sách', 'nvsach@thuvien.edu.vn', 'NhanVienSach']
    ];
    
    $nvCodes = [];
    foreach ($nvData as [$maNV, $hoTen, $email, $chucVu]) {
        $stmtNV->execute([$maNV, $hoTen, $email, $chucVu]);
        $nvCodes[] = $maNV;
        logMsg("✓ $hoTen → $maNV ($chucVu)", 'success');
    }

    // TÀI KHOẢN NHÂN VIÊN
    $stmtTK = $pdo->prepare("INSERT INTO tai_khoan (MaNV, MatKhau, IsFirstLogin, TrangThai) VALUES (?, ?, TRUE, 'HoatDong')");
    foreach ($nvCodes as $maNV) {
        $stmtTK->execute([$maNV, password_hash($maNV, PASSWORD_DEFAULT)]);
    }

    // 2.2 LĨNH VỰC
    logMsg("\n--- LĨNH VỰC ---", 'info');
    $stmtLV = $pdo->prepare("INSERT INTO linh_vuc (MaLV, TenLV) VALUES (?, ?)");
    
    $linhVucData = [
        ['CNTT', 'Công nghệ thông tin'],
        ['VH', 'Văn học'],
        ['TH', 'Toán học'],
        ['KT', 'Kinh tế'],
        ['KH', 'Khoa học tự nhiên'],
        ['LS', 'Lịch sử'],
        ['NN', 'Ngoại ngữ'],
        ['TD', 'Thể dục thể thao']
    ];
    
    foreach ($linhVucData as [$maLV, $tenLV]) {
        $stmtLV->execute([$maLV, $tenLV]);
        logMsg("✓ $tenLV → $maLV", 'success');
    }

    // 2.3 THỂ LOẠI
    logMsg("\n--- THỂ LOẠI ---", 'info');
    $stmtTL = $pdo->prepare("INSERT INTO the_loai (MaTL, TenTL, MaLV) VALUES (?, ?, ?)");
    
    $theLoaiData = [
        ['CNTT-LT', 'Lập trình', 'CNTT'],
        ['CNTT-CSDL', 'Cơ sở dữ liệu', 'CNTT'],
        ['CNTT-MANG', 'Mạng máy tính', 'CNTT'],
        ['CNTT-AI', 'Trí tuệ nhân tạo', 'CNTT'],
        ['VH-TT', 'Tiểu thuyết', 'VH'],
        ['VH-TN', 'Truyện ngắn', 'VH'],
        ['VH-TN1', 'Thiếu nhi', 'VH'],
        ['VH-THO', 'Thơ ca', 'VH'],
        ['TH-TRR', 'Toán rời rạc', 'TH'],
        ['TH-GT', 'Giải tích', 'TH'],
        ['TH-XSTK', 'Xác suất thống kê', 'TH'],
        ['KT-VM', 'Kinh tế vi mô', 'KT'],
        ['KT-VIMO', 'Kinh tế vĩ mô', 'KT'],
        ['KT-QTKD', 'Quản trị kinh doanh', 'KT']
    ];
    
    foreach ($theLoaiData as [$maTL, $tenTL, $maLV]) {
        $stmtTL->execute([$maTL, $tenTL, $maLV]);
        logMsg("✓ $tenTL → $maTL", 'success');
    }

    // 2.4 NHÀ XUẤT BẢN - Sửa lỗi: tạo mã thủ công
    logMsg("\n--- NHÀ XUẤT BẢN ---", 'info');
    $stmtNXB = $pdo->prepare("INSERT INTO nha_xuat_ban (MaNXB, TenNXB, DiaChi, SoDienThoai, Email) VALUES (?, ?, ?, ?, ?)");
    
    $nxbData = [
        ['NXB01', 'NXB Kim Đồng', '55 Quang Trung, Hà Nội', '02438220000', 'kimdong@nxb.com.vn'],
        ['NXB02', 'NXB Trẻ', '161B Lý Chính Thắng, Q.3, TP.HCM', '02839316211', 'info@nxbtre.com.vn'],
        ['NXB03', 'NXB Giáo dục', '81 Trần Hưng Đạo, Hà Nội', '02438220801', 'contact@nxbgd.vn']
    ];
    
    $nxbCodes = [];
    foreach ($nxbData as [$maNXB, $tenNXB, $diaChi, $sdt, $email]) {
        $stmtNXB->execute([$maNXB, $tenNXB, $diaChi, $sdt, $email]);
        $nxbCodes[] = $maNXB;
        logMsg("✓ $tenNXB → $maNXB", 'success');
    }

    // 2.5 QUY ĐỊNH
    logMsg("\n--- QUY ĐỊNH ---", 'info');
    $stmtQD = $pdo->prepare("INSERT INTO quy_dinh (MaQD, TenQD, GiaTri, MoTa, DonVi, MaNV) VALUES (?, ?, ?, ?, ?, ?)");
    
    $quyDinhData = [
        ['HANMUON', 'Số ngày mượn tối đa', 30, 'Số ngày được mượn mỗi lần', 'ngày', $nvCodes[0]],
        ['SOSACH', 'Số sách mượn tối đa', 5, 'Số lượng sách được mượn cùng lúc', 'quyển', $nvCodes[0]],
        ['PHATTRE', 'Phạt trễ hạn', 10, 'Tiền phạt mỗi ngày trễ hạn tính theo % giá sách', '%', $nvCodes[0]],
        ['PHATHH', 'Phạt hư hỏng sách', 50, 'Tiền phạt khi làm hư hỏng sách tính theo % giá sách', '%', $nvCodes[0]],
        ['PHATMAT', 'Phạt mất sách (%)', 150, 'Phạt mất sách tính theo % giá sách', '%', $nvCodes[0]],
        ['TIENCOC', 'Tiền cọc thẻ', 100000, 'Số tiền cọc khi làm thẻ', 'VNĐ', $nvCodes[0]],
        ['HANTHE', 'Thời hạn thẻ', 365, 'Thời hạn thẻ thư viện (ngày)', 'ngày', $nvCodes[0]],
        ['PHIGIAHAN', 'Phí gia hạn thẻ', 20000, 'Phí gia hạn thẻ khi hết hạn', 'VNĐ', $nvCodes[0]],
        ['PHILAMLAI', 'Phí làm lại thẻ', 50000, 'Phí làm lại thẻ khi mất', 'VNĐ', $nvCodes[0]],
        ['SOGIAHAN', 'Số lần gia hạn tối đa', 2, 'Số lần được gia hạn mỗi lần mượn', 'lần', $nvCodes[0]]
    ];
    
    foreach ($quyDinhData as [$maQD, $tenQD, $giaTri, $moTa, $donVi, $maNV]) {
        $stmtQD->execute([$maQD, $tenQD, $giaTri, $moTa, $donVi, $maNV]);
    }
    
    // Lấy giá trị quy định
    $quyDinhValues = [];
    $result = $pdo->query("SELECT TenQD, GiaTri FROM quy_dinh");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $quyDinhValues[$row['TenQD']] = $row['GiaTri'];
    }

    // 2.6 TÁC GIẢ - Sửa lỗi: tạo mã thủ công
    logMsg("\n--- TÁC GIẢ ---", 'info');
    $stmtTG = $pdo->prepare("INSERT INTO tac_gia (MaTG, HoTen, NoiLamViec) VALUES (?, ?, ?)");
    
    $tgData = [
        ['TG001', 'Nguyễn Nhật Ánh', 'Nhà văn Việt Nam'],
        ['TG002', 'Tô Hoài', 'Nhà văn Việt Nam'],
        ['TG003', 'Robert C. Martin', 'Tác giả Mỹ'],
        ['TG004', 'Kenneth H. Rosen', 'Giáo sư Toán học Mỹ'],
        ['TG005', 'Nam Cao', 'Nhà văn Việt Nam']
    ];
    
    $tgCodes = [];
    foreach ($tgData as [$maTG, $hoTen, $noiLamViec]) {
        $stmtTG->execute([$maTG, $hoTen, $noiLamViec]);
        $tgCodes[] = $maTG;
        logMsg("✓ $hoTen → $maTG", 'success');
    }

    // 2.7 ĐẦU SÁCH
    logMsg("\n--- ĐẦU SÁCH ---", 'info');
    $stmtDS = $pdo->prepare("
        INSERT INTO dau_sach 
        (MaDS, TenSach, MaTL, MaNXB, HinhAnh, NamXuatBan, SoTrang, SoSach, GiaSach, NgayNhap, TrangThai)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 'HoatDong')
    ");
    
    $dauSachData = [
        // Sửa: thêm mã thủ công cho đầu sách đầu tiên, các mã sau sẽ được sinh tự động
        ['CNTT-LT-001', 'Clean Code', 'CNTT-LT', $nxbCodes[1], 'Clean-Code-A-Handbook-of-Agile-Software-Craftsmanship.png', 2008, 464, 5, 250000],
        ['CNTT-CSDL-001', 'Database System Concepts', 'CNTT-CSDL', $nxbCodes[2], NULL, 2019, 1344, 4, 350000],
        ['VH-TT-001', 'Dế Mèn Phiêu Lưu Ký', 'VH-TT', $nxbCodes[0], 'de-men-phieu-luu-ky.jpg', 1941, 200, 8, 45000],
        ['VH-TN-001', 'Chí Phèo', 'VH-TN', $nxbCodes[2], NULL, 1941, 120, 10, 35000],
        ['TH-TRR-001', 'Giải tích 1', 'TH-TRR', $nxbCodes[2], NULL, 2022, 320, 6, 120000],
        ['CNTT-LT-002', 'Effective Java', 'CNTT-LT', $nxbCodes[1], NULL, 2018, 416, 3, 280000],
        ['VH-TN1-001', 'Cho Tôi Xin Một Vé Đi Tuổi Thơ', 'VH-TN1', $nxbCodes[1], NULL, 2012, 268, 6, 60000]
    ];
    
    $dsCodes = [];
    foreach ($dauSachData as [$maDS, $tenSach, $maTL, $maNXB, $hinhAnh, $nam, $trang, $sl, $gia]) {
        $stmtDS->execute([$maDS, $tenSach, $maTL, $maNXB, $hinhAnh, $nam, $trang, $sl, $gia]);
        $dsCodes[] = $maDS;
        logMsg("✓ $tenSach → $maDS", 'success');
    }

    // 2.8 BẢN SÁCH
    logMsg("\n--- BẢN SÁCH ---", 'info');
    $stmtBS = $pdo->prepare("INSERT INTO ban_sach (MaBS, MaDS, TinhTrang, TrangThai) VALUES (?, ?, 'Moi', 'CoSan')");
    
    $totalBooks = 0;
    $result = $pdo->query("SELECT MaDS, SoSach FROM dau_sach");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $maDS = $row['MaDS'];
        $soLuong = $row['SoSach'];
        
        $banSachList = $gen->generateBanSachCodes($maDS, $soLuong);
        foreach ($banSachList as $maBS) {
            $stmtBS->execute([$maBS, $maDS]);
            $totalBooks++;
        }
    }
    logMsg("✓ Tổng: $totalBooks bản sách", 'success');

    // 2.9 VIẾT SÁCH
    logMsg("\n--- VIẾT SÁCH ---", 'info');
    $stmtVS = $pdo->prepare("INSERT INTO viet_sach (MaTG, MaDS) VALUES (?, ?)");
    
    $vietSachData = [
        [$tgCodes[0], $dsCodes[6]], // Nguyễn Nhật Ánh
        [$tgCodes[1], $dsCodes[2]], // Tô Hoài
        [$tgCodes[2], $dsCodes[0]], // Robert Martin
        [$tgCodes[3], $dsCodes[4]], // Kenneth Rosen
        [$tgCodes[4], $dsCodes[3]]  // Nam Cao
    ];
    
    foreach ($vietSachData as [$maTG, $maDS]) {
        $stmtVS->execute([$maTG, $maDS]);
    }
    logMsg("✓ 5 quan hệ viết sách đã tạo", 'success');

    // 2.10 ĐỘC GIẢ - Sửa lỗi: tạo mã thủ công
    logMsg("\n--- ĐỘC GIẢ ---", 'info');
    $stmtDG = $pdo->prepare("
        INSERT INTO doc_gia 
        (MaDG, HoTen, NgaySinh, GioiTinh, DiaChi, SoDienThoai, Email, CCCD, NgayDangKy, TrangThaiDuyet, MaNV_Duyet, NgayDuyet) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $currentDate = date('Y-m-d');
    $dgData = [
        ['DG001', 'Nguyễn Văn An', '2000-05-15', 'Nam', '123 Lê Lợi, Hà Nội', '0912345678', 'nguyenvanan@email.com', '001200012345', '2026-01-06', 'DaDuyet', $nvCodes[1], '2026-01-06 09:00:00'],
        ['DG002', 'Trần Thị Bình', '1998-12-20', 'Nu', '456 Nguyễn Trãi, Hà Nội', '0987654321', 'tranthibinh@email.com', '002199887766', '2026-01-11', 'DaDuyet', $nvCodes[1], '2026-01-11 10:30:00'],
        ['DG003', 'Lê Văn Cường', '2002-03-08', 'Nam', 'Hà Nội', '0901234567', 'levancuong@email.com', '003188776655', $currentDate, 'ChoDuyet', null, null],
        ['DG004', 'Ho', '2002-03-10', 'Nam', 'Hà Nội', '0901234568', 'homeon102@email.com', '003188776651', $currentDate, 'ChoDuyet', null, null]
    ];
    
    $dgCodes = [];
    foreach ($dgData as [$maDG, $hoTen, $ngaySinh, $gioiTinh, $diaChi, $sdt, $email, $cccd, $ngayDK, $trangThai, $maNV, $ngayDuyet]) {
        $stmtDG->execute([$maDG, $hoTen, $ngaySinh, $gioiTinh, $diaChi, $sdt, $email, $cccd, $ngayDK, $trangThai, $maNV, $ngayDuyet]);
        $dgCodes[] = $maDG;
        logMsg("✓ $hoTen → $maDG ($trangThai)", 'success');
    }

    // TÀI KHOẢN ĐỘC GIẢ
    $stmtTKDG = $pdo->prepare("INSERT INTO tai_khoan (MaDG, MatKhau, IsFirstLogin, TrangThai) VALUES (?, ?, TRUE, 'HoatDong')");
    $stmtTKDG->execute([$dgCodes[0], password_hash($dgCodes[0], PASSWORD_DEFAULT)]);
    $stmtTKDG->execute([$dgCodes[1], password_hash($dgCodes[1], PASSWORD_DEFAULT)]);

    // 2.11 THẺ THƯ VIỆN
    logMsg("\n--- THẺ THƯ VIỆN ---", 'info');
    $hanThe = (int)$quyDinhValues['Thời hạn thẻ'];   
    $tienCoc = (int)$quyDinhValues['Tiền cọc thẻ'];
    
    $stmtThe = $pdo->prepare("INSERT INTO the_thu_vien (SoThe, MaDG, NgayCap, NgayHetHan, SoTienCoc, TrangThai) VALUES (?, ?, ?, ?, ?, 'HoatDong')");
    
    $theTVData = [
        [$gen->generateSoThe($dgCodes[0], 1), $dgCodes[0], '2026-01-06', date('Y-m-d', strtotime('2026-01-06 +' . $hanThe . ' days')), $tienCoc],
        [$gen->generateSoThe($dgCodes[1], 1), $dgCodes[1], '2026-01-11', date('Y-m-d', strtotime('2026-01-11 +' . $hanThe . ' days')), $tienCoc]
    ];
    
    $theCodes = [];
    foreach ($theTVData as [$soThe, $maDG, $ngayCap, $ngayHetHan, $soTienCoc]) {
        $stmtThe->execute([$soThe, $maDG, $ngayCap, $ngayHetHan, $soTienCoc]);
        $theCodes[] = $soThe;
        logMsg("✓ $soThe (hạn: $ngayHetHan) → " . number_format($soTienCoc) . " VNĐ", 'success');
    }

    // 2.12 GIAO DỊCH
    logMsg("\n--- GIAO DỊCH ---", 'info');
    $stmtGD = $pdo->prepare("
        INSERT INTO giao_dich 
        (MaGD, SoThe, LoaiGiaoDich, SoTien, NgayGiaoDich, MaNV, PhuongThucTT, TrangThaiTT) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    // Giao dịch nộp cọc
    $gdData = [
        [$gen->generateMaGD($theCodes[0], '2026-01-06', 'COC'), $theCodes[0], 'NopCoc', $tienCoc, '2026-01-06 09:15:00', $nvCodes[1], 'TienMat', 'DaThanhToan'],
        [$gen->generateMaGD($theCodes[1], '2026-01-11', 'COC'), $theCodes[1], 'NopCoc', $tienCoc, '2026-01-11 10:45:00', $nvCodes[1], 'TienMat', 'DaThanhToan']
    ];
    
    foreach ($gdData as $gd) {
        $stmtGD->execute($gd);
    }
    logMsg("✓ 2 giao dịch nộp cọc: " . number_format($tienCoc) . " VNĐ", 'success');

    // 2.13 PHIẾU MƯỢN & CHI TIẾT
    logMsg("\n--- PHIẾU MƯỢN & CHI TIẾT ---", 'info');
    $stmtPM = $pdo->prepare("INSERT INTO phieu_muon (MaPM, SoThe, NgayMuon, TrangThaiDuyet) VALUES (?, ?, ?, 'DaDuyet')");
    $stmtCTMT = $pdo->prepare("
        INSERT INTO chi_tiet_muon_tra 
        (MaCTMT, MaPM, MaBS, MaNV, NgayHenTra, NgayTraThucTe, TinhTrangSach, TrangThaiDuyet, TienPhatTreHan, SoLanGiaHan, GhiChuTinhTrang) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    // Lấy 5 bản sách đầu tiên
    $banSachMau = $pdo->query("SELECT MaBS FROM ban_sach LIMIT 5")->fetchAll(PDO::FETCH_COLUMN);
    
    // Phiếu mượn 1
    $pm1 = $gen->generateMaPM($dgCodes[0], '2026-01-10', 1);
    $stmtPM->execute([$pm1, $theCodes[0], '2026-01-10 10:00:00']);
    
    $hanMuon = (int)$quyDinhValues['Số ngày mượn tối đa'];
    $ngayHenTra1 = date('Y-m-d', strtotime('2026-01-10 +' . $hanMuon . ' days'));
    
    $ctmtData1 = [
        [$gen->generateMaCTMT('2026-01-10', 1, $banSachMau[0]), $pm1, $banSachMau[0], $nvCodes[1], $ngayHenTra1, null, null, 'DaDuyet', 0, 0, ''],
        [$gen->generateMaCTMT('2026-01-10', 2, $banSachMau[1]), $pm1, $banSachMau[1], $nvCodes[1], $ngayHenTra1, null, null, 'DaDuyet', 0, 0, '']
    ];
    
    foreach ($ctmtData1 as $ctmt) {
        $stmtCTMT->execute($ctmt);
    }
    
    // Phiếu mượn 2
    $pm2 = $gen->generateMaPM($dgCodes[1], date('Y-m-d'), 1);
    $stmtPM->execute([$pm2, $theCodes[1], date('Y-m-d H:i:s')]);
    
    $ngayHenTra2 = date('Y-m-d', strtotime('+' . $hanMuon . ' days'));
    $ctmt3 = [$gen->generateMaCTMT(date('Y-m-d'), 1, $banSachMau[2]), $pm2, $banSachMau[2], $nvCodes[1], $ngayHenTra2, null, null, 'DaDuyet', 0, 0, ''];
    $stmtCTMT->execute($ctmt3);
    
    // Cập nhật trạng thái bản sách đang mượn
    $pdo->exec("UPDATE ban_sach SET TrangThai='DangMuon' WHERE MaBS IN ('" . implode("','", array_slice($banSachMau, 0, 3)) . "')");
    logMsg("✓ 3 phiếu mượn đã tạo", 'success');

    // 2.14 CÀI ĐẶT
    logMsg("\n--- CÀI ĐẶT ---", 'info');
    $stmtCD = $pdo->prepare("INSERT INTO cai_dat (MaCaiDat, TenCaiDat, GiaTri, Nhom, MoTa, MaNV) VALUES (?, ?, ?, ?, ?, ?)");
    
    $caiDatData = [
        ['thuvien_ten', 'Thư viện Đại học ABC', 'Thư viện Đại học ABC', 'general', 'Tên thư viện', $nvCodes[0]],
        ['thuvien_dia_chi', '123 Nguyễn Văn Cừ, Q5, TP.HCM', '123 Nguyễn Văn Cừ, Q5, TP.HCM', 'general', 'Địa chỉ', $nvCodes[0]],
        ['thuvien_dien_thoai', '02812345678', '02812345678', 'general', 'SĐT', $nvCodes[0]],
        ['thuvien_email', 'library@abc.edu.vn', 'library@abc.edu.vn', 'general', 'Email', $nvCodes[0]],
        ['thuvien_mo_ta', 'Thư viện ĐH ABC phục vụ SV & GV', 'Thư viện ĐH ABC phục vụ SV & GV', 'general', 'Mô tả', $nvCodes[0]],
        ['gio_mo_cua', '07:30', '07:30', 'hours', 'Giờ mở cửa', $nvCodes[0]],
        ['gio_dong_cua', '21:00', '21:00', 'hours', 'Giờ đóng cửa', $nvCodes[0]],
        ['ngay_nghi', '["Thứ 7","Chủ nhật"]', '["Thứ 7","Chủ nhật"]', 'hours', 'Ngày nghỉ', $nvCodes[0]]
    ];
    
    foreach ($caiDatData as $cd) {
        $stmtCD->execute($cd);
    }
    logMsg("✓ 8 cài đặt hệ thống", 'success');

    // 2.15 THÔNG BÁO - Sửa lỗi: tạo mã thủ công
    logMsg("\n--- THÔNG BÁO ---", 'info');
    $adminTK = $pdo->query("SELECT MaTK FROM tai_khoan WHERE MaNV='{$nvCodes[0]}'")->fetchColumn();
    $dg1TK = $pdo->query("SELECT MaTK FROM tai_khoan WHERE MaDG='{$dgCodes[0]}'")->fetchColumn();
    
    $stmtTB = $pdo->prepare("INSERT INTO thong_bao (MaTB, MaTK, TieuDe, NoiDung, NgayTao, TrangThai) VALUES (?, ?, ?, ?, ?, 'ChuaXem')");
    
    $tbData = [
        ['TB001', $adminTK, 'Hệ thống khởi tạo', 'CSDL thư viện đã được khởi tạo.', date('Y-m-d H:i:s')]
    ];
    
    if ($dg1TK) {
        $tbData[] = ['TB002', $dg1TK, 'Nhắc nhở trả sách', "Bạn có sách đến hạn trả vào $ngayHenTra1.", date('Y-m-d H:i:s')];
    }
    
    foreach ($tbData as $tb) {
        $stmtTB->execute($tb);
    }
    logMsg("✓ " . count($tbData) . " thông báo mẫu", 'success');

    // 3. TRƯỜNG HỢP VÍ DỤ THỰC TẾ
    echo "\n" . str_repeat("=", 80) . "\n";
    echo "📌 TRƯỜNG HỢP VÍ DỤ THỰC TẾ\n";
    echo str_repeat("=", 80) . "\n\n";

    // 3.1 THẺ HẾT HẠN & GIA HẠN
    logMsg("--- THẺ HẾT HẠN & GIA HẠN ---", 'info');
    
    // Tạo độc giả có thẻ hết hạn
    $dg5 = 'DG005'; // Mã cố định
    $stmtDG->execute([$dg5, 'Phạm Thị Hết Hạn', '1995-08-25', 'Nu', '789 Lý Thường Kiệt, Hà Nội', '0911112222', 'hethan@email.com', '004199522233', '2025-01-15', 'DaDuyet', $nvCodes[1], '2025-01-15 14:00:00']);
    
    $st3 = $gen->generateSoThe($dg5, 1);
    $ngayCapCu = '2025-01-15';
    $ngayHetHanCu = date('Y-m-d', strtotime($ngayCapCu . " +{$hanThe} days"));
    $stmtThe->execute([$st3, $dg5, $ngayCapCu, $ngayHetHanCu, $tienCoc]);
    
    // Cập nhật thẻ hết hạn
    $pdo->exec("UPDATE the_thu_vien SET TrangThai='HetHan' WHERE SoThe='$st3'");
    logMsg("✓ Thẻ $st3 đã hết hạn ($ngayHetHanCu)", 'warning');
    
    // Tạo tài khoản cho độc giả
    $stmtTKDG->execute([$dg5, password_hash($dg5, PASSWORD_DEFAULT)]);
    
    // Giao dịch gia hạn thẻ
    $phiGiaHan = (int)$quyDinhValues['Phí gia hạn thẻ'];
    $gd3 = $gen->generateMaGD($st3, date('Y-m-d'), 'GHAN');
    $stmtGD->execute([$gd3, $st3, 'GiaHanThe', $phiGiaHan, date('Y-m-d H:i:s'), $nvCodes[1], 'TienMat', 'DaThanhToan']);
    
    // Cập nhật thẻ sau khi gia hạn
    $ngayHetHanMoi = date('Y-m-d', strtotime("+{$hanThe} days"));
    $pdo->exec("UPDATE the_thu_vien SET NgayHetHan='$ngayHetHanMoi', TrangThai='HoatDong' WHERE SoThe='$st3'");
    logMsg("✓ Đã gia hạn thẻ $st3 đến $ngayHetHanMoi (phí: " . number_format($phiGiaHan) . " VNĐ)", 'success');

    // 3.2 THẺ BỊ KHÓA
    logMsg("\n--- THẺ BỊ KHÓA ---", 'info');
    $dg6 = 'DG006'; // Mã cố định
    $stmtDG->execute([$dg6, 'Nguyễn Văn Vi Phạm', '1999-11-30', 'Nam', '321 Trần Phú, Hà Nội', '0988889999', 'vipham@email.com', '005199933344', '2025-11-01', 'DaDuyet', $nvCodes[1], '2025-11-01 11:00:00']);
    
    $st4 = $gen->generateSoThe($dg6, 1);
    $ngayCap4 = '2025-11-01';
    $ngayHetHan4 = date('Y-m-d', strtotime($ngayCap4 . " +{$hanThe} days"));
    $stmtThe->execute([$st4, $dg6, $ngayCap4, $ngayHetHan4, $tienCoc]);
    
    // Khóa thẻ
    $pdo->exec("UPDATE the_thu_vien SET TrangThai='BiKhoa' WHERE SoThe='$st4'");
    logMsg("✓ Thẻ $st4 bị khóa do vi phạm", 'error');

        // 3.3 SÁCH HƯ HỎNG
        logMsg("\n--- SÁCH HƯ HỎNG ---", 'info');
        $banSachHu = $pdo->query("SELECT bs.MaBS, ds.GiaSach FROM ban_sach bs JOIN dau_sach ds ON bs.MaDS = ds.MaDS WHERE bs.TrangThai='CoSan' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        
        if ($banSachHu) {
            $phiPhatHuPhanTram = (int)$quyDinhValues['Phạt hư hỏng sách'];
            $tienPhatHuHong = round(($banSachHu['GiaSach'] * $phiPhatHuPhanTram) / 100, 0);
            
            logMsg("📖 Sách hỏng: {$banSachHu['MaBS']} (Giá: " . number_format($banSachHu['GiaSach']) . " VNĐ)", 'info');
            logMsg("💰 Quy định: {$phiPhatHuPhanTram}% giá sách = " . number_format($tienPhatHuHong) . " VNĐ", 'success');
            
            // Tạo CTMT hư hỏng
            $ctmt4 = $gen->generateMaCTMT('2026-01-12', 3, $banSachHu['MaBS']);
            
            $stmt = $pdo->prepare("
INSERT INTO chi_tiet_muon_tra 
(MaCTMT, MaPM, MaBS, MaNV, NgayHenTra, NgayTraThucTe,
 TinhTrangSach, TrangThaiDuyet,
 TienPhatTreHan, SoLanGiaHan,
 GhiChuTinhTrang, PhatHuHong)
VALUES
(:ctmt,:pm,:bs,:nv,:hen,:tra,:tt,:duyet,:tre,:gh,:ghichu,:phat)
");

$stmt->execute([
 ':ctmt'=>$ctmt4,
 ':pm'=>$pm1,
 ':bs'=>$banSachHu['MaBS'],
 ':nv'=>$nvCodes[1],
 ':hen'=>'2026-01-20',
 ':tra'=>'2026-01-25',
 ':tt'=>'HuHong',
 ':duyet'=>'DaDuyet',
 ':tre'=>0,
 ':gh'=>0,
 ':ghichu'=>'Gáy sách rách 30%',
 ':phat'=>$tienPhatHuHong
]);

            // Cập nhật sách hỏng
            $pdo->exec("UPDATE ban_sach SET TrangThai='BaoTri', TinhTrang='Hong' WHERE MaBS='{$banSachHu['MaBS']}'");
            
            // Giao dịch phạt hư hỏng
            $gd4 = $gen->generateMaGD($theCodes[0], '2026-01-25', 'PHAT');
            $stmtGD->execute([
                $gd4,
                $theCodes[0],
                'DongPhat',
                $tienPhatHuHong,
                '2026-01-25 14:30:00',
                $nvCodes[1],
                'TienMat',
                'DaThanhToan'
            ]);
            
            logMsg("✅ PHẠT HƯ HỎNG: {$banSachHu['MaBS']} → " . number_format($tienPhatHuHong) . " VNĐ ({$phiPhatHuPhanTram}%)", 'success');
        }
    
        // 3.4 SÁCH MẤT
        logMsg("\n--- SÁCH MẤT (150% GIÁ SÁCH) ---", 'info');
        $banSachMat = $pdo->query("SELECT bs.MaBS, ds.GiaSach FROM ban_sach bs JOIN dau_sach ds ON bs.MaDS = ds.MaDS WHERE bs.TrangThai='CoSan' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        
        if ($banSachMat) {
            $phiPhatMatPhanTram = 150; // Quy định mất sách
            $tienPhatMat = round(($banSachMat['GiaSach'] * $phiPhatMatPhanTram) / 100, 0);
            
            $ctmt5 = $gen->generateMaCTMT('2026-01-15', 4, $banSachMat['MaBS']);
            
            // Chuẩn bị câu lệnh riêng cho sách mất
            $stmtCTMT_Mat = $pdo->prepare("
                INSERT INTO chi_tiet_muon_tra 
                (MaCTMT, MaPM, MaBS, MaNV, NgayHenTra, NgayTraThucTe, TinhTrangSach, TrangThaiDuyet, 
                 TienPhatTreHan, SoLanGiaHan, GhiChuTinhTrang, PhatHuHong, PhatMatSach) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmtCTMT_Mat->execute([
                $ctmt5, 
                $pm2, 
                $banSachMat['MaBS'], 
                $nvCodes[1], 
                '2026-01-25', 
                '2026-01-28', 
                'Mat', 
                'DaDuyet', 
                0,      // TienPhatTreHan
                0,      // SoLanGiaHan
                'Sách bị mất', 
                0,      // PhatHuHong
                $tienPhatMat  // PhatMatSach
            ]);
            
            $pdo->exec("UPDATE ban_sach SET TrangThai='Mat' WHERE MaBS='{$banSachMat['MaBS']}'");
            
            $gd5 = $gen->generateMaGD($theCodes[1], '2026-01-28', 'PHAT');
            $stmtGD->execute([
                $gd5,
                $theCodes[1],
                'DongPhat',
                $tienPhatMat,
                '2026-01-28 16:00:00',
                $nvCodes[1],
                'ChuyenKhoan',
                'DaThanhToan'
            ]);
            
            logMsg("✅ PHẠT MẤT: {$banSachMat['MaBS']} → " . number_format($tienPhatMat) . " VNĐ (150%)", 'warning');
        }
    
        // 3.5 TRẢ TRỄ
        logMsg("\n--- TRẢ TRỄ (NGÀY × % GIÁ SÁCH) ---", 'info');
        $banSachTre = $pdo->query("SELECT bs.MaBS, ds.GiaSach FROM ban_sach bs JOIN dau_sach ds ON bs.MaDS = ds.MaDS WHERE bs.TrangThai='CoSan' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        
        if ($banSachTre) {
            $phiPhatTrePhanTram = (int)$quyDinhValues['Phạt trễ hạn'];
            $soNgayTre = 7;
            $tienPhatTre = round(($banSachTre['GiaSach'] * $phiPhatTrePhanTram / 100) * $soNgayTre, 0);
            
            $ctmt6 = $gen->generateMaCTMT('2026-01-20', 5, $banSachTre['MaBS']);
            
            // Chuẩn bị câu lệnh riêng cho trả trễ
            $stmtCTMT_Tre = $pdo->prepare("
                INSERT INTO chi_tiet_muon_tra 
                (MaCTMT, MaPM, MaBS, MaNV, NgayHenTra, NgayTraThucTe, TinhTrangSach, TrangThaiDuyet, 
                 TienPhatTreHan, SoLanGiaHan, GhiChuTinhTrang, PhatHuHong, PhatMatSach) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmtCTMT_Tre->execute([
                $ctmt6, 
                $pm1, 
                $banSachTre['MaBS'], 
                $nvCodes[1], 
                '2026-01-25', 
                '2026-02-01', 
                'Tot', 
                'DaDuyet', 
                $tienPhatTre,  // TienPhatTreHan
                0,             // SoLanGiaHan
                "Trả trễ {$soNgayTre} ngày", 
                0,             // PhatHuHong
                0              // PhatMatSach
            ]);
            
            $gd6 = $gen->generateMaGD($theCodes[0], '2026-02-01', 'PHAT');
            $stmtGD->execute([$gd6, $theCodes[0], 'DongPhat', $tienPhatTre, '2026-02-01 09:30:00', $nvCodes[1], 'TienMat','DaThanhToan']);
            
            logMsg("✅ TRẢ TRỄ: {$banSachTre['MaBS']} → " . number_format($tienPhatTre) . " VNĐ ({$soNgayTre} × {$phiPhatTrePhanTram}%)", 'warning');
        }

    // TỔNG KẾT với PHẠT CHI TIẾT
    echo "\n🎯 TÌNH HUỐNG PHẠT MẪU:\n";
    echo str_repeat("-", 80) . "\n";
    if (isset($banSachHu)) {
        echo "💥 HƯ HỎNG: {$banSachHu['MaBS']} → " . number_format($tienPhatHuHong) . " VNĐ ({$phiPhatHuPhanTram}%)\n";
    }
    if (isset($banSachMat)) {
        echo "💀 MẤT: {$banSachMat['MaBS']} → " . number_format($tienPhatMat) . " VNĐ (150%)\n";
    }
    if (isset($banSachTre)) {
        echo "⏰ TRỄ: {$banSachTre['MaBS']} → " . number_format($tienPhatTre) . " VNĐ ({$soNgayTre} ngày × {$phiPhatTrePhanTram}%)\n";
    }
    
    echo "\n🚀 HỆ THỐNG PHẠT THEO % HOÀN CHỈNH!\n";
    echo str_repeat("=", 80) . "\n";

    // 3.6 PHIẾU GIA HẠN THẺ
    logMsg("\n--- PHIẾU GIA HẠN THẺ ---", 'info');
    $stmtPGHT = $pdo->prepare("
        INSERT INTO phieu_gia_han_the 
        (MaPGHT, SoThe, NgayYeuCau, TrangThaiDuyet, MaNV, NgayDuyet) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $pghtData = [
        [$gen->generateMaPGHT($st3, 1), $st3, date('Y-m-d H:i:s', strtotime('-5 days')), 'DaDuyet', $nvCodes[1], date('Y-m-d H:i:s', strtotime('-4 days'))],
        [$gen->generateMaPGHT($theCodes[0], 1), $theCodes[0], date('Y-m-d H:i:s'), 'ChoDuyet', null, null],
        [$gen->generateMaPGHT($st4, 1), $st4, date('Y-m-d H:i:s', strtotime('-3 days')), 'TuChoi', $nvCodes[1], date('Y-m-d H:i:s', strtotime('-2 days'))]
    ];
    
    foreach ($pghtData as $pght) {
        $stmtPGHT->execute($pght);
    }
    logMsg("✓ 3 phiếu gia hạn thẻ đã tạo", 'success');

    // 3.7 PHIẾU GIA HẠN SÁCH
    logMsg("\n--- PHIẾU GIA HẠN SÁCH ---", 'info');
    $stmtPGH = $pdo->prepare("
        INSERT INTO phieu_gia_han 
        (MaPGH, MaCTMT, NgayYeuCau, TrangThaiDuyet, MaNV, NgayDuyet, LyDoTuChoi) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $pghData = [
        [$gen->generateMaPGH($ctmt4, 1), $ctmt4, date('Y-m-d H:i:s'), 'ChoDuyet', null, null, null],
        [$gen->generateMaPGH($ctmt3[0], 1), $ctmt3[0], date('Y-m-d H:i:s', strtotime('-1 day')), 'TuChoi', $nvCodes[1], date('Y-m-d H:i:s'), 'Hết lượt gia hạn']
    ];
    
    foreach ($pghData as $pgh) {
        $stmtPGH->execute($pgh);
    }
    logMsg("✓ 2 phiếu gia hạn sách đã tạo", 'success');

    // 4. TỔNG KẾT
    echo "\n" . str_repeat("=", 80) . "\n";
    echo "✅ KHỞI TẠO HOÀN TẤT!\n";
    echo str_repeat("=", 80) . "\n\n";
    
    echo "📊 THỐNG KÊ DỮ LIỆU:\n";
    echo str_repeat("-", 80) . "\n";
    
    $statsQueries = [
        'Nhân viên' => "SELECT COUNT(*) FROM nhan_vien",
        'Độc giả' => "SELECT COUNT(*) FROM doc_gia",
        'Lĩnh vực' => "SELECT COUNT(*) FROM linh_vuc",
        'Thể loại' => "SELECT COUNT(*) FROM the_loai",
        'Đầu sách' => "SELECT COUNT(*) FROM dau_sach",
        'Bản sách' => "SELECT COUNT(*) FROM ban_sach",
        'Thẻ TV' => "SELECT COUNT(*) FROM the_thu_vien",
        'Phiếu mượn' => "SELECT COUNT(*) FROM phieu_muon",
        'Giao dịch' => "SELECT COUNT(*) FROM giao_dich",
        'Phiếu GHT' => "SELECT COUNT(*) FROM phieu_gia_han_the"
    ];
    
    foreach ($statsQueries as $label => $query) {
        $value = $pdo->query($query)->fetchColumn();
        echo sprintf("• %-15s: %s\n", $label, $value);
    }
    
    echo "\n🔑 TÀI KHOẢN MẪU:\n";
    echo str_repeat("-", 80) . "\n";
    echo "• Admin: {$nvCodes[0]} / {$nvCodes[0]}\n";
    echo "• Thủ thư: {$nvCodes[1]} / {$nvCodes[1]}\n";
    echo "• Độc giả 1: {$dgCodes[0]} / {$dgCodes[0]}\n";
    echo "• Độc giả 2: {$dgCodes[1]} / {$dgCodes[1]}\n";
    
    echo "\n⚙️ QUY ĐỊNH ÁP DỤNG:\n";
    echo str_repeat("-", 80) . "\n";
    echo "• Hạn mượn: " . (int)$quyDinhValues['Số ngày mượn tối đa'] . " ngày\n";
    echo "• Số sách tối đa: " . (int)$quyDinhValues['Số sách mượn tối đa'] . " quyển\n";
    echo "• Tiền cọc: " . number_format((int)$quyDinhValues['Tiền cọc thẻ']) . " VNĐ\n";
    echo "• Phí gia hạn: " . number_format((int)$quyDinhValues['Phí gia hạn thẻ']) . " VNĐ\n";
    
    echo "\n🎯 TÌNH HUỐNG MẪU:\n";
    echo str_repeat("-", 80) . "\n";
    echo "1. Thẻ hết hạn: $st3 (đã gia hạn)\n";
    echo "2. Thẻ bị khóa: $st4 (vi phạm)\n";
    if (isset($banSachHu)) {
        echo "3. Sách hư hỏng: {$banSachHu['MaBS']}\n";
    }
    if (isset($banSachTre)) {
        echo "4. Trả sách trễ: {$banSachTre['MaBS']}\n";
    }
    echo "5. Phiếu GHT chờ: {$pghtData[1][0]}\n";
    echo "6. Phiếu GHS chờ: {$pghData[0][0]}\n";
    
    echo "\n🕒 THỜI GIAN: " . date('d/m/Y H:i:s') . "\n";
    echo "🚀 Hệ thống đã sẵn sàng sử dụng!\n";
    echo str_repeat("=", 80) . "\n";

} catch (Exception $e) {
    echo "\n❌ LỖI: " . $e->getMessage() . "\n";
    echo "Chi tiết: " . $e->getTraceAsString() . "\n";
}