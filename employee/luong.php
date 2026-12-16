<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'nhan_vien') {
    header("Location: ../login.php");
    exit;
}

$nv_id = $_SESSION['user_id'];

// Lấy tháng và năm lọc (mặc định tháng hiện tại)
$thang = isset($_GET['thang']) ? $_GET['thang'] : date('m');
$nam = isset($_GET['nam']) ? $_GET['nam'] : date('Y');

// 1. Lấy thông tin lương cơ bản và phụ cấp chức vụ của nhân viên
$stmt_nv = $pdo->prepare("SELECT nv.*, cv.ten_cv, cv.phu_cap, pb.ten_pb 
    FROM nhan_vien nv 
    LEFT JOIN chuc_vu cv ON nv.chuc_vu_id = cv.id 
    LEFT JOIN phong_ban pb ON nv.phong_ban_id = pb.id 
    WHERE nv.id = ?");
$stmt_nv->execute([$nv_id]);
$nhan_vien = $stmt_nv->fetch();

$luong_co_ban = $nhan_vien['luong_co_ban'] ?? 0;
$phu_cap = $nhan_vien['phu_cap'] ?? 0;

// 2. Thống kê chấm công (số ngày đi làm và số lần đi muộn) trong tháng
$stmt_cc = $pdo->prepare("SELECT 
    SUM(CASE WHEN trang_thai != 'nghi_phep' THEN 1 ELSE 0 END) as ngay_lam,
    SUM(CASE WHEN trang_thai = 'di_muon' THEN 1 ELSE 0 END) as so_lan_muon
    FROM cham_cong 
    WHERE nhan_vien_id = ? AND MONTH(ngay_cham) = ? AND YEAR(ngay_cham) = ?");
$stmt_cc->execute([$nv_id, $thang, $nam]);
$cong = $stmt_cc->fetch();

$ngay_lam_thuc_te = $cong['ngay_lam'] ?? 0;
$so_lan_muon = $cong['so_lan_muon'] ?? 0;

// 3. Thống kê số ngày nghỉ phép được duyệt trong tháng
$stmt_nghi = $pdo->prepare("SELECT SUM(DATEDIFF(ngay_ket_thuc, ngay_bat_dau) + 1) as so_ngay_nghi 
    FROM don_xin_nghi 
    WHERE nhan_vien_id = ? AND trang_thai = 'da_duyet' 
    AND MONTH(ngay_bat_dau) = ? AND YEAR(ngay_bat_dau) = ?");
$stmt_nghi->execute([$nv_id, $thang, $nam]);
$nghi = $stmt_nghi->fetch();
$ngay_nghi_phep = $nghi['so_ngay_nghi'] ?? 0;

// 4. Tính toán theo công thức đề xuất
$tong_ngay_cong = $ngay_lam_thuc_te + $ngay_nghi_phep;
$tien_phat = $so_lan_muon * 50000; // Phạt 50.000 VNĐ / lần đi muộn[cite: 1]

// Công thức: (Lương cơ bản / 26) * Tổng ngày công + Phụ cấp chức vụ - Tiền phạt[cite: 1]
$luong_theo_cong = ($luong_co_ban / 26) * $tong_ngay_cong;
$luong_thuc_linh = $luong_theo_cong + $phu_cap - $tien_phat;
if ($luong_thuc_linh < 0) $luong_thuc_linh = 0;
?>

<?php include '../includes/header.php'; ?>

<!-- Thanh điều hướng nhân viên -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Cổng Nhân Viên</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Chấm công</a></li>
                <li class="nav-item"><a class="nav-link" href="cham_cong.php">Lịch sử công</a></li>
                <li class="nav-item"><a class="nav-link" href="nghi_phep.php">Đơn xin nghỉ</a></li>
                <li class="nav-item"><a class="nav-link active" href="luong.php">Phiếu lương</a></li>
            </ul>
            <span class="navbar-text text-light me-3">
                Xin chào, <b><?= htmlspecialchars($_SESSION['ho_ten']) ?></b>
            </span>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Đăng xuất</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row mb-3">
        <div class="col-md-6">
            <h2>Phiếu Lương Cá Nhân</h2>
            <p class="text-muted">Xem bảng chi tiết thu nhập, phụ cấp và khấu trừ hàng tháng.</p>
        </div>
        <!-- Form lọc tháng/năm xem lương -->
        <div class="col-md-6">
            <form method="GET" class="row g-2 justify-content-end">
                <div class="col-auto">
                    <select name="thang" class="form-select">
                        <?php for($i = 1; $i <= 12; $i++): ?>
                            <option value="<?= $i ?>" <?= ($thang == $i) ? 'selected' : '' ?>>Tháng <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <select name="nam" class="form-select">
                        <?php for($y = date('Y') - 1; $y <= date('Y'); $y++): ?>
                            <option value="<?= $y ?>" <?= ($nam == $y) ? 'selected' : '' ?>>Năm <?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i> Xem Lương</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <h3 class="text-primary fw-bold">PHIẾU LƯƠNG THÁNG <?= $thang ?> / <?= $nam ?></h3>
                <p class="text-muted mb-0">Họ tên nhân viên: <b><?= htmlspecialchars($nhan_vien['ho_ten']) ?></b> (Mã NV: <?= htmlspecialchars($nhan_vien['ma_nv']) ?>)</p>
                <p class="text-muted">Phòng ban: <?= htmlspecialchars($nhan_vien['ten_pb'] ?? 'Chưa phân bổ') ?> | Chức vụ: <?= htmlspecialchars($nhan_vien['ten_cv'] ?? 'Nhân viên') ?></p>
            </div>
            <hr>

            <div class="row">
                <div class="col-md-6">
                    <h5 class="text-secondary mb-3"><i class="fasinfo-circle me-1"></i> Thông Số Chấm Công & Cơ Bản</h5>
                    <ul class="list-group mb-3">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Lương cơ bản (gốc chuẩn 26 ngày):</span>
                            <b><?= number_format($luong_co_ban, 0, ',', '.') ?> VNĐ</b>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Số ngày đi làm thực tế:</span>
                            <span class="badge bg-success rounded-pill"><?= $ngay_lam_thuc_te ?> ngày</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Số ngày nghỉ phép được duyệt:</span>
                            <span class="badge bg-info rounded-pill"><?= $ngay_nghi_phep ?> ngày</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><b>Tổng ngày công tính lương:</b></span>
                            <b class="text-primary"><?= $tong_ngay_cong ?> ngày</b>
                        </li>
                    </ul>
                </div>

                <div class="col-md-6">
                    <h5 class="text-secondary mb-3"><i class="fas fa-calculator me-1"></i> Khoản Phụ Cấp & Khấu Trừ</h5>
                    <ul class="list-group mb-3">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Phụ cấp chức vụ:</span>
                            <b class="text-success">+ <?= number_format($phu_cap, 0, ',', '.') ?> VNĐ</b>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Số lần đi muộn (Phạt 50.000đ/lần):</span>
                            <span class="badge bg-warning text-dark rounded-pill"><?= $so_lan_muon ?> lần</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Tổng tiền phạt đi muộn:</span>
                            <b class="text-danger">- <?= number_format($tien_phat, 0, ',', '.') ?> VNĐ</b>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="card bg-light border-0 mt-3">
                <div class="card-body text-center py-3">
                    <h4 class="text-uppercase text-muted mb-1 font-monospace">Lương Thực Lĩnh Thực Tế</h4>
                    <h2 class="text-success fw-bold display-6 mb-0"><?= number_format($luong_thuc_linh, 0, ',', '.') ?> VNĐ</h2>
                    <small class="text-muted">Công thức: (Lương cơ bản / 26) &times; Tổng ngày công + Phụ cấp - Tiền phạt</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>