<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$admin_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Xử lý Duyệt hoặc Từ chối đơn
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $don_id = $_POST['don_id'];
    $action = $_POST['action']; // 'duyet' hoặc 'tu_choi'
    $phan_hoi = trim($_POST['phan_hoi']);

    if (!empty($don_id)) {
        if ($action == 'duyet') {
            $stmt = $pdo->prepare("UPDATE don_xin_nghi SET trang_thai = 'da_duyet', nguoi_duyet_id = ?, phan_hoi = ?, ngay_duyet = NOW() WHERE id = ?");
            $stmt->execute([$admin_id, $phan_hoi, $don_id]);
            $success = "Đã phê duyệt đơn xin nghỉ thành công!";
        } elseif ($action == 'tu_choi') {
            $stmt = $pdo->prepare("UPDATE don_xin_nghi SET trang_thai = 'tu_choi', nguoi_duyet_id = ?, phan_hoi = ?, ngay_duyet = NOW() WHERE id = ?");
            $stmt->execute([$admin_id, $phan_hoi, $don_id]);
            $success = "Đã từ chối đơn xin nghỉ!";
        }
    } else {
        $error = "Không tìm thấy mã đơn cần xử lý!";
    }
}

// Lấy danh sách toàn bộ đơn xin nghỉ của nhân viên (ưu tiên đơn 'cho_duyet' lên đầu)
$query = "SELECT d.*, nv.ma_nv, nv.ho_ten, pb.ten_pb, 
          (SELECT ho_ten FROM nhan_vien WHERE id = d.nguoi_duyet_id) as ten_nguoi_duyet 
          FROM don_xin_nghi d 
          JOIN nhan_vien nv ON d.nhan_vien_id = nv.id 
          LEFT JOIN phong_ban pb ON nv.phong_ban_id = pb.id 
          ORDER BY FIELD(d.trang_thai, 'cho_duyet', 'da_duyet', 'tu_choi'), d.ngay_tao DESC";
$danh_sach_don = $pdo->query($query)->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<!-- Thanh điều hướng Admin -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><i class="fas fa-user-shield me-2"></i>Cổng Quản Trị (Admin)</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Tổng quan</a></li>
                <li class="nav-item"><a class="nav-link" href="nhan_su.php">Nhân sự</a></li>
                <li class="nav-item"><a class="nav-link" href="phong_ban.php">Phòng ban & Chức vụ</a></li>
                <li class="nav-item"><a class="nav-link" href="cham_cong.php">Chấm công</a></li>
                <li class="nav-item"><a class="nav-link active" href="duyet_nghi.php">Duyệt nghỉ phép</a></li>
            </ul>
            <span class="navbar-text text-light me-3">
                Xin chào Admin, <b><?= htmlspecialchars($_SESSION['ho_ten']) ?></b>
            </span>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Đăng xuất</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row mb-3">
        <div class="col-md-12">
            <h2>Xét Duyệt Đơn Xin Nghỉ Phép</h2>
            <p class="text-muted">Quản lý và phản hồi các đề xuất nghỉ phép của nhân viên toàn công ty.</p>
        </div>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <!-- Bảng danh sách đơn xin nghỉ -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <h4 class="card-title mb-3">Danh Sách Tất Cả Đơn Đề Xuất</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>STT</th>
                            <th>Nhân Viên Gửi</th>
                            <th>Loại Nghỉ & Thời Gian</th>
                            <th>Lý Do Xin Nghỉ</th>
                            <th>Trạng Thái / Phản Hồi</th>
                            <th>Hành Động Xét Duyệt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($danh_sach_don) > 0): ?>
                            <?php foreach($danh_sach_don as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <b><?= htmlspecialchars($row['ho_ten']) ?></b> (<?= htmlspecialchars($row['ma_nv']) ?>)<br>
                                    <small class="text-muted">PB: <?= htmlspecialchars($row['ten_pb'] ?? 'Chưa rõ') ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark mb-1"><?= htmlspecialchars($row['loai_nghi']) ?></span><br>
                                    <small>Từ: <b><?= date('d/m/Y', strtotime($row['ngay_bat_dau'])) ?></b></small><br>
                                    <small>Đến: <b><?= date('d/m/Y', strtotime($row['ngay_ket_thuc'])) ?></b></small>
                                </td>
                                <td><?= htmlspecialchars($row['ly_do']) ?></td>
                                <td>
                                    <?php 
                                        $status_color = 'warning';
                                        $status_text = 'Chờ duyệt';
                                        if($row['trang_thai'] == 'da_duyet') {
                                            $status_color = 'success';
                                            $status_text = 'Đã duyệt';
                                        } elseif($row['trang_thai'] == 'tu_choi') {
                                            $status_color = 'danger';
                                            $status_text = 'Bị từ chối';
                                        }
                                    ?>
                                    <span class="badge bg-<?= $status_color ?> mb-1"><?= $status_text ?></span>
                                    <?php if(!empty($row['phan_hoi'])): ?>
                                        <br><small class="text-muted"><b>Phản hồi:</b> <?= htmlspecialchars($row['phan_hoi']) ?></small>
                                    <?php endif; ?>
                                    <?php if(!empty($row['ten_nguoi_duyet'])): ?>
                                        <br><small class="text-success"><b>Bởi:</b> <?= htmlspecialchars($row['ten_nguoi_duyet']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($row['trang_thai'] == 'cho_duyet'): ?>
                                        <!-- Form duyệt nhanh hoặc từ chối trực tiếp -->
                                        <form method="POST" class="d-flex flex-column gap-2">
                                            <input type="hidden" name="don_id" value="<?= $row['id'] ?>">
                                            <input type="text" name="phan_hoi" class="form-control form-control-sm" placeholder="Nhập lời nhắn/phản hồi...">
                                            <div class="d-flex gap-1">
                                                <button type="submit" name="action" value="duyet" class="btn btn-success btn-sm w-50"><i class="fas fa-check"></i> Duyệt</button>
                                                <button type="submit" name="action" value="tu_choi" class="btn btn-danger btn-sm w-50" onclick="return confirm('Bạn có chắc muốn từ chối đơn này?')"><i class="fas fa-times"></i> Từ chối</button>
                                            </div>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Đã xử lý xong</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Chưa có đơn xin nghỉ phép nào trong hệ thống.</td>
                                </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>