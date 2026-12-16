-- 1. Tạo cơ sở dữ liệu
CREATE DATABASE IF NOT EXISTS ql_nhan_vien CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ql_nhan_vien;

-- 2. Bảng phòng_ban (Danh mục phòng ban)[cite: 1]
CREATE TABLE phong_ban (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ma_pb VARCHAR(20) UNIQUE NOT NULL,
    ten_pb VARCHAR(100) NOT NULL,
    so_dien_thoai VARCHAR(15) NULL,
    mo_ta TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Bảng chuc_vu (Danh mục chức vụ)[cite: 1]
CREATE TABLE chuc_vu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ma_cv VARCHAR(20) UNIQUE NOT NULL,
    ten_cv VARCHAR(100) NOT NULL,
    phu_cap DECIMAL(12,2) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Bảng nhan_vien (Hồ sơ nhân viên kiêm Tài khoản đăng nhập)[cite: 1]
CREATE TABLE nhan_vien (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ma_nv VARCHAR(20) UNIQUE NOT NULL,
    ho_ten VARCHAR(100) NOT NULL,
    gioi_tinh TINYINT(1) DEFAULT 1, -- 1: Nam, 0: Nữ
    ngay_sinh DATE NULL,
    email VARCHAR(100) NULL,
    so_dien_thoai VARCHAR(15) NULL,
    dia_chi VARCHAR(255) NULL,
    luong_co_ban DECIMAL(18,2) DEFAULT 0,
    phong_ban_id INT NULL,
    chuc_vu_id INT NULL,
    ten_dang_nhap VARCHAR(50) UNIQUE NOT NULL,
    mat_khau VARCHAR(255) NOT NULL,
    vai_tro ENUM('admin', 'nhan_vien') DEFAULT 'nhan_vien',
    trang_thai TINYINT DEFAULT 1, -- 1: Đang làm, 0: Đã nghỉ việc
    FOREIGN KEY (phong_ban_id) REFERENCES phong_ban(id) ON DELETE SET NULL,
    FOREIGN KEY (chuc_vu_id) REFERENCES chuc_vu(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Bảng cham_cong (Nhật ký điểm danh hàng ngày)[cite: 1]
CREATE TABLE cham_cong (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nhan_vien_id INT NOT NULL,
    ngay_cham DATE NOT NULL,
    gio_vao TIME NULL,
    gio_ra TIME NULL,
    trang_thai ENUM('dung_gio', 'di_muon', 've_som', 'nghi_phep') DEFAULT 'dung_gio',
    ghi_chu VARCHAR(255) NULL,
    UNIQUE KEY unique_nhanvien_ngay (nhan_vien_id, ngay_cham),
    FOREIGN KEY (nhan_vien_id) REFERENCES nhan_vien(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Bảng don_xin_nghi (Nghiệp vụ Đề xuất & Phê duyệt nghỉ việc)[cite: 1]
CREATE TABLE don_xin_nghi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nhan_vien_id INT NOT NULL,
    loai_nghi VARCHAR(50) NOT NULL, -- Nghỉ phép năm, Nghỉ ốm, Việc riêng,...
    ngay_bat_dau DATE NOT NULL,
    ngay_ket_thuc DATE NOT NULL,
    ly_do TEXT NOT NULL,
    trang_thai ENUM('cho_duyet', 'da_duyet', 'tu_choi') DEFAULT 'cho_duyet',
    nguoi_duyet_id INT NULL,
    phan_hoi VARCHAR(255) NULL,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ngay_duyet DATETIME NULL,
    FOREIGN KEY (nhan_vien_id) REFERENCES nhan_vien(id) ON DELETE CASCADE,
    FOREIGN KEY (nguoi_duyet_id) REFERENCES nhan_vien(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================================
-- DỮ LIỆU MẪU (SEED DATA) ĐỂ TEST ĐĂNG NHẬP VÀ GIAO DIỆN
-- ==========================================================

-- Thêm Phòng ban mẫu
INSERT INTO phong_ban (ma_pb, ten_pb, so_dien_thoai, mo_ta) VALUES
('PB_IT', 'Phòng Công nghệ thông tin', '0243111222', 'Phát triển và quản trị hệ thống'),
('PB_KT', 'Phòng Kế toán', '0243333444', 'Quản lý tài chính và lương thưởng');

-- Thêm Chức vụ mẫu
INSERT INTO chuc_vu (ma_cv, ten_cv, phu_cap) VALUES
('TP', 'Trưởng Phòng', 2000000.00),
('NV', 'Nhân Viên', 500000.00);

-- Thêm tài khoản Admin mẫu (Mật khẩu mặc định là: 123456)
INSERT INTO nhan_vien (ma_nv, ho_ten, gioi_tinh, email, luong_co_ban, phong_ban_id, chuc_vu_id, ten_dang_nhap, mat_khau, vai_tro, trang_thai) VALUES
('NV001', 'Quản Trị Viên', 1, 'admin@company.com', 10000000.00, 1, 1, 'admin', '123456', 'admin', 1),
('NV002', 'Nguyễn Văn Nhân Viên', 1, 'nhanvien@company.com', 7000000.00, 1, 2, 'nhanvien', '123456', 'nhan_vien', 1);