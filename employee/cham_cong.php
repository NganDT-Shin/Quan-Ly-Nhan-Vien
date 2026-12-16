<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'nhan_vien') {
    header("Location: ../login.php");
    exit;
}

$nv_id = $_SESSION['user_id'];

// Lấy tháng và năm lọc (mặc định là tháng và năm hiện tại)
$thang = isset($_GET['thang']) ? $_GET['thang'] : date('m');
$nam = isset($_GET['nam']) ? $_GET['nam'] : date('Y');

// Truy vấn lịch sử chấm công của nhân viên theo tháng/năm
$stmt = $pdo->prepare("SELECT * FROM cham_cong 
    WHERE nhan_vien_id = ? AND MONTH(ngay_cham) = ? AND YEAR(ngay_cham) = ? 
    ORDER BY ngay_cham DESC");
$stmt->execute([$nv_id, $thang, $nam]);
$lich_su_cong = $stmt->fetchAll();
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
                <li class="nav-item"><a class="nav-link active" href="cham_cong.php">Lịch sử công</a></li>
                <li class="nav-item"><a class="nav-link" href="nghi_phep.php">Đơn xin nghỉ</a></li>
                <li class="nav-item"><a class="nav-link" href="luong.php">Phiếu lương</a></li>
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
            <h2>Lịch Sử Chấm Công Cá Nhân</h2>
            <p class="text-muted">Theo dõi chi tiết ngày giờ check-in/check-out hàng tháng.</p>
        </div>
        <!-- Form Lọc theo tháng/năm -->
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
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i> Lọc</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>STT</th>
                            <th>Ngày Chấm</th>
                            <th>Giờ Vào</th>
                            <th>Giờ Ra</th>
                            <th>Trạng Thái</th>
                            <th>Ghi Chú</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($lich_su_cong) > 0): ?>
                            <?php foreach($lich_su_cong as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= date('d/m/Y', strtotime($row['ngay_cham'])) ?></td>
                                <td><span class="text-success fw-bold"><?= $row['gio_vao'] ?? '--:--:--' ?></span></td>
                                <td><span class="text-danger fw-bold"><?= $row['gio_ra'] ?? '--:--:--' ?></span></td>
                                <td>
                                    <?php 
                                        $badge_color = 'secondary';
                                        if($row['trang_thai'] == 'dung_gio') $badge_color = 'success';
                                        elseif($row['trang_thai'] == 'di_muon') $badge_color = 'warning';
                                        elseif($row['trang_thai'] == 've_som') $badge_color = 'info';
                                        elseif($row['trang_thai'] == 'nghi_phep') $badge_color = 'primary';
                                    ?>
                                    <span class="badge bg-<?= $badge_color ?>"><?= ucfirst(str_replace('_', ' ', $row['trang_thai'])) ?></span>
                                </td>
                                <td><?= htmlspecialchars($row['ghi_chu'] ?? '') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Không có dữ liệu chấm công cho tháng <?= $thang ?>/<?= $nam ?>.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>