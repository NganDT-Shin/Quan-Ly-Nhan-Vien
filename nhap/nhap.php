<?php
// employee dashboard 
require_once '../config/database.php';
session_start();

// Kiểm tra quyền nhân viên
if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'nhan_vien') {
    header("Location: ../login.php");
    exit;
}

$nv_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$message = '';
$msg_type = 'info';

// Xử lý khi nhân viên bấm nút Check-in hoặc Check-out
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'check_in') {
        // Kiểm tra xem hôm nay đã check-in chưa
        $stmt = $pdo->prepare("SELECT id FROM cham_cong WHERE nhan_vien_id = ? AND ngay_cham = ?");
        $stmt->execute([$nv_id, $today]);
        if (!$stmt->fetch()) {
            $gio_hien_tai = date('H:i:s');
            // Quy định: Trước hoặc đúng 08:30:00 là đúng giờ, sau đó là đi muộn
            $trang_thai = ($gio_hien_tai <= '08:30:00') ? 'dung_gio' : 'di_muon';

            $insert = $pdo->prepare("INSERT INTO cham_cong (nhan_vien_id, ngay_cham, gio_vao, trang_thai) VALUES (?, ?, ?, ?)");
            $insert->execute([$nv_id, $today, $gio_hien_tai, $trang_thai]);
            $message = "Check-in thành công lúc $gio_hien_tai!";
            $msg_type = 'success';
        } else {
            $message = "Hôm nay bạn đã check-in rồi!";
            $msg_type = 'warning';
        }
    } elseif ($action == 'check_out') {
        $gio_hien_tai = date('H:i:s');
        $update = $pdo->prepare("UPDATE cham_cong SET gio_ra = ? WHERE nhan_vien_id = ? AND ngay_cham = ?");
        $update->execute([$gio_hien_tai, $nv_id, $today]);
        $message = "Check-out thành công lúc $gio_hien_tai! Hẹn gặp lại bạn.";
        $msg_type = 'success';
    }
}

// Lấy thông tin chấm công hôm nay để hiển thị trạng thái nút bấm
$stmt = $pdo->prepare("SELECT * FROM cham_cong WHERE nhan_vien_id = ? AND ngay_cham = ?");
$stmt->execute([$nv_id, $today]);
$cham_cong_hom_nay = $stmt->fetch();
?>

<?php include '../includes/header.php'; ?>

<!-- Thanh điều hướng đơn giản dành riêng cho nhân viên -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Cổng Nhân Viên</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">Chấm công</a></li>
                <li class="nav-item"><a class="nav-link" href="cham_cong.php">Lịch sử công</a></li>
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
    <div class="row">
        <div class="col-md-12 mb-3">
            <h2>Bảng Điều Khiển Nhân Viên</h2>
            <p class="text-muted">Quản lý chấm công, ngày nghỉ và xem thông tin lương thưởng cá nhân.</p>
            <hr>
        </div>
    </div>

    <?php if($message): ?>
        <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show" role="alert">
            <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Khối Chấm công nhanh -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 text-center d-flex flex-column justify-content-center">
                    <h4 class="card-title text-primary mb-3"><i class="fas fa-clock me-2"></i>Chấm Công Hôm Nay</h4>
                    <p class="text-muted mb-4">Hôm nay: <b><?= date('d/m/Y') ?></b></p>

                    <form method="POST">
                        <?php if(!$cham_cong_hom_nay): ?>
                            <input type="hidden" name="action" value="check_in">
                            <button type="submit" class="btn btn-success btn-lg px-5 py-3 shadow">
                                <i class="fas fa-sign-in-alt me-2"></i> CHECK-IN VÀO LÀM
                            </button>
                            <p class="text-muted small mt-2">Quy định: Check-in sau 08:30 sẽ tính là đi muộn.</p>
                        <?php elseif($cham_cong_hom_nay && empty($cham_cong_hom_nay['gio_ra'])): ?>
                            <div class="mb-3">
                                <p class="mb-1">Đã vào làm lúc: <b class="text-success"><?= $cham_cong_hom_nay['gio_vao'] ?></b></p>
                                <p class="mb-3">Trạng thái: <span class="badge bg-<?= ($cham_cong_hom_nay['trang_thai'] == 'dung_gio') ? 'success' : 'warning' ?>"><?= ucfirst($cham_cong_hom_nay['trang_thai']) ?></span></p>
                            </div>
                            <input type="hidden" name="action" value="check_out">
                            <button type="submit" class="btn btn-danger btn-lg px-5 py-3 shadow">
                                <i class="fas fa-sign-out-alt me-2"></i> CHECK-OUT TAN LÀM
                            </button>
                        <?php else: ?>
                            <div class="alert alert-secondary mb-0">
                                <h5 class="mb-1"><i class="fas fa-check-circle text-success me-2"></i>Đã hoàn thành chấm công</h5>
                                <p class="mb-1 small">Giờ vào: <b><?= $cham_cong_hom_nay['gio_vao'] ?></b> | Giờ ra: <b><?= $cham_cong_hom_nay['gio_ra'] ?></b></p>
                                <p class="mb-0 small text-muted">Hẹn gặp lại bạn vào ngày mai!</p>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <!-- Khối Quick Links / Tóm tắt -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h4 class="card-title text-secondary mb-3"><i class="fas fa-info-circle me-2"></i>Truy Cập Nhanh</h4>
                    <p class="text-muted">Bạn có thể thực hiện nhanh các tác vụ sau:</p>
                    <div class="list-group">
                        <a href="nghi_phep.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-file-alt text-warning me-2"></i> Tạo đơn xin nghỉ phép mới</span>
                            <i class="fas fa-chevron-right small"></i>
                        </a>
                        <a href="cham_cong.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-calendar-check text-info me-2"></i> Xem lịch sử điểm danh tháng này</span>
                            <i class="fas fa-chevron-right small"></i>
                        </a>
                        <a href="luong.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-money-bill-wave text-success me-2"></i> Xem bảng lương chi tiết</span>
                            <i class="fas fa-chevron-right small"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>