<?php
require_once '../config/database.php';
session_start();

// Kiểm tra quyền nhân viên
if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'nhan_vien') {
    header("Location: ../login.php");
    exit;
}

$nv_id = $_SESSION['user_id'];
$today = date('Y-m-d');
// $message = '';
// $msg_type = 'info';

// // Xử lý khi nhân viên bấm nút Check-in hoặc Check-out
// if ($_SERVER['REQUEST_METHOD'] == 'POST') {
//     $action = $_POST['action'] ?? '';

//     if ($action == 'check_in') {
//         // Kiểm tra xem hôm nay đã check-in chưa
//         $stmt = $pdo->prepare("SELECT id FROM cham_cong WHERE nhan_vien_id = ? AND ngay_cham = ?");
//         $stmt->execute([$nv_id, $today]);
//         if (!$stmt->fetch()) {
//             $gio_hien_tai = date('H:i:s');
//             // Quy định: Trước hoặc đúng 08:30:00 là đúng giờ, sau đó là đi muộn
//             $trang_thai = ($gio_hien_tai <= '08:30:00') ? 'dung_gio' : 'di_muon';

//             $insert = $pdo->prepare("INSERT INTO cham_cong (nhan_vien_id, ngay_cham, gio_vao, trang_thai) VALUES (?, ?, ?, ?)");
//             $insert->execute([$nv_id, $today, $gio_hien_tai, $trang_thai]);
//             $message = "Check-in thành công lúc $gio_hien_tai!";
//             $msg_type = 'success';
//         } else {
//             $message = "Hôm nay bạn đã check-in rồi!";
//             $msg_type = 'warning';
//         }
//     } elseif ($action == 'check_out') {
//         $gio_hien_tai = date('H:i:s');
//         $update = $pdo->prepare("UPDATE cham_cong SET gio_ra = ? WHERE nhan_vien_id = ? AND ngay_cham = ?");
//         $update->execute([$gio_hien_tai, $nv_id, $today]);
//         $message = "Check-out thành công lúc $gio_hien_tai! Hẹn gặp lại bạn.";
//         $msg_type = 'success';
//     }
// }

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

    <!-- <?php if($message): ?>
        <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show" role="alert">
            <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?> -->

    <!-- Bố cục lưới 2 cột cân đối -->
    <div class="row">
        <!-- Cột 1: Chấm công nhanh dùng AJAX -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 text-center d-flex flex-column justify-content-center">
                    <h4 class="card-title text-primary mb-3"><i class="fas fa-clock me-2"></i>Chấm Công Nhanh</h4>
                    <p class="text-muted mb-4">Hôm nay: <b><?= date('d/m/Y') ?></b></p>

                    <!-- Vùng trạng thái chấm công -->
                    <div id="cham-cong-container">
                        <?php if(!$cham_cong_hom_nay): ?>
                            <button type="button" id="btn-checkin" class="btn btn-success btn-lg px-4 py-3 shadow w-100 mb-2">
                                <i class="fas fa-sign-in-alt me-2"></i> CHECK-IN VÀO LÀM
                            </button>
                            <small class="text-muted">Quy định: Check-in sau 08:30 tính là đi muộn.</small>
                        <?php elseif($cham_cong_hom_nay && empty($cham_cong_hom_nay['gio_ra'])): ?>
                            <div class="alert alert-light border mb-3">
                                <p class="mb-1">Đã vào làm lúc: <b class="text-success"><?= $cham_cong_hom_nay['gio_vao'] ?></b></p>
                            </div>
                            <button type="button" id="btn-checkout" class="btn btn-danger btn-lg px-4 py-3 shadow w-100">
                                <i class="fas fa-sign-out-alt me-2"></i> CHECK-OUT TAN LÀM
                            </button>
                        <?php else: ?>
                            <div class="alert alert-secondary mb-0 py-3">
                                <h6 class="mb-1 text-success fw-bold"><i class="fas fa-check-circle me-1"></i>Đã hoàn thành chấm công</h6>
                                <p class="mb-0 small">Giờ vào: <b><?= $cham_cong_hom_nay['gio_vao'] ?></b> | Giờ ra: <b><?= $cham_cong_hom_nay['gio_ra'] ?></b></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Vùng hiển thị thông báo AJAX -->
                    <div id="ajax-message" class="mt-3"></div>
                </div>
            </div>
        </div>

        <!-- Cột 2: Truy cập nhanh các tính năng -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h4 class="card-title text-secondary mb-3"><i class="fas fa-compass me-2"></i>Truy Cập Nhanh</h4>
                    <p class="text-muted mb-4">Bạn có thể thực hiện nhanh các tác vụ sau:</p>
                    <div class="list-group list-group-flush">
                        <a href="nghi_phep.php" class="list-group-item list-group-item-action py-3 d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-file-alt text-warning me-2"></i> Tạo đơn xin nghỉ phép mới</span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </a>
                        <a href="cham_cong.php" class="list-group-item list-group-item-action py-3 d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-calendar-alt text-info me-2"></i> Xem lịch sử điểm danh tháng này</span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </a>
                        <a href="luong.php" class="list-group-item list-group-item-action py-3 d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-wallet text-success me-2"></i> Xem bảng lương chi tiết</span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

        <!-- Đoạn mã JavaScript xử lý AJAX (Fetch API) -->
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            function sendAjax(actionType) {
                let formData = new FormData();
                formData.append('action', actionType);

                fetch('ajax_cham_cong.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    let msgBox = document.getElementById('ajax-message');
                    if (data.status === 'success') {
                        msgBox.innerHTML = `<div class="alert alert-success py-2">${data.message}</div>`;
                        // Tải lại trang sau 1.5 giây để cập nhật lại giao diện nút bấm
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        msgBox.innerHTML = `<div class="alert alert-danger py-2">${data.message}</div>`;
                    }
                })
                .catch(error => {
                    console.error('Lỗi:', error);
                });
            }

            // Bắt sự kiện nút Check-in
            let btnCheckin = document.getElementById('btn-checkin');
            if (btnCheckin) {
                btnCheckin.addEventListener('click', function() {
                    sendAjax('check_in');
                });
            }

            // Bắt sự kiện nút Check-out
            let btnCheckout = document.getElementById('btn-checkout');
            if (btnCheckout) {
                btnCheckout.addEventListener('click', function() {
                    sendAjax('check_out');
                });
            }
        });
        </script>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>