<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'nhan_vien') {
    header("Location: ../login.php");
    exit;
}

$nv_id = $_SESSION['user_id'];
$error = '';
$success = '';

// 1. Xử lý Thêm đơn xin nghỉ mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    $loai_nghi = trim($_POST['loai_nghi']);
    $ngay_bat_dau = trim($_POST['ngay_bat_dau']);
    $ngay_ket_thuc = trim($_POST['ngay_ket_thuc']);
    $ly_do = trim($_POST['ly_do']);

    if (!empty($loai_nghi) && !empty($ngay_bat_dau) && !empty($ngay_ket_thuc) && !empty($ly_do)) {
        if ($ngay_bat_dau <= $ngay_ket_thuc) {
            $stmt = $pdo->prepare("INSERT INTO don_xin_nghi (nhan_vien_id, loai_nghi, ngay_bat_dau, ngay_ket_thuc, ly_do, trang_thai) VALUES (?, ?, ?, ?, ?, 'cho_duyet')");
            $stmt->execute([$nv_id, $loai_nghi, $ngay_bat_dau, $ngay_ket_thuc, $ly_do]);
            $success = "Gửi đơn xin nghỉ thành công, đang chờ quản lý phê duyệt!";
        } else {
            $error = "Ngày bắt đầu không được lớn hơn ngày kết thúc!";
        }
    } else {
        $error = "Vui lòng điền đầy đủ thông tin đơn xin nghỉ!";
    }
}

// 2. Xử lý Xóa đơn (chỉ được xóa khi đơn đang ở trạng thái 'cho_duyet')
if (isset($_GET['delete'])) {
    $don_id = $_GET['delete'];
    $check = $pdo->prepare("SELECT id FROM don_xin_nghi WHERE id = ? AND nhan_vien_id = ? AND trang_thai = 'cho_duyet'");
    $check->execute([$don_id, $nv_id]);
    if ($check->fetch()) {
        $del = $pdo->prepare("DELETE FROM don_xin_nghi WHERE id = ?");
        $del->execute([$don_id]);
        $success = "Đã xóa đơn xin nghỉ thành công!";
    } else {
        $error = "Không thể xóa đơn đã được duyệt hoặc từ chối!";
    }
}

// Lấy danh sách đơn xin nghỉ của nhân viên này
$stmt = $pdo->prepare("SELECT * FROM don_xin_nghi WHERE nhan_vien_id = ? ORDER BY ngay_tao DESC");
$stmt->execute([$nv_id]);
$danh_sach_don = $stmt->fetchAll();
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
                <li class="nav-item"><a class="nav-link active" href="nghi_phep.php">Đơn xin nghỉ</a></li>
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
        <div class="col-md-12">
            <h2>Quản Lý Đơn Xin Nghỉ Phép</h2>
            <p class="text-muted">Gửi đề xuất nghỉ phép và theo dõi trạng thái phê duyệt từ quản lý.</p>
        </div>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <div class="row">
        <!-- Form Tạo đơn mới -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h4 class="card-title text-primary mb-3">Tạo Đơn Nghỉ Mới</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label class="form-label">Loại nghỉ</label>
                            <select name="loai_nghi" class="form-select" required>
                                <option value="Nghỉ phép năm">Nghỉ phép năm</option>
                                <option value="Nghỉ ốm">Nghỉ ốm</option>
                                <option value="Việc riêng">Việc riêng</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Từ ngày</label>
                            <input type="date" name="ngay_bat_dau" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Đến hết ngày</label>
                            <input type="date" name="ngay_ket_thuc" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Lý do xin nghỉ</label>
                            <textarea name="ly_do" class="form-control" rows="3" required placeholder="Nhập lý do chi tiết..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-paper-plane me-1"></i> Gửi Đơn</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Bảng danh sách đơn đã gửi -->
        <div class="col-md-8 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h4 class="card-title mb-3">Danh Sách Đơn Đã Gửi</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>STT</th>
                                    <th>Loại Nghỉ</th>
                                    <th>Thời Gian</th>
                                    <th>Lý Do / Phản Hồi</th>
                                    <th>Trạng Thái</th>
                                    <th>Hành Động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($danh_sach_don) > 0): ?>
                                    <?php foreach($danh_sach_don as $index => $row): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><b><?= htmlspecialchars($row['loai_nghi']) ?></b></td>
                                        <td>
                                            <small><?= date('d/m/Y', strtotime($row['ngay_bat_dau'])) ?></small> <br>
                                            <small class="text-muted">đến</small> <br>
                                            <small><?= date('d/m/Y', strtotime($row['ngay_ket_thuc'])) ?></small>
                                        </td>
                                        <td>
                                            <b>Lý do:</b> <?= htmlspecialchars($row['ly_do']) ?>
                                            <?php if(!empty($row['phan_hoi'])): ?>
                                                <br><span class="text-danger small"><b>Admin phản hồi:</b> <?= htmlspecialchars($row['phan_hoi']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                                // Huy hiệu màu theo yêu cầu tài liệu: Vàng: Chờ duyệt, Xanh: Đã duyệt, Đỏ: Bị từ chối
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
                                            <span class="badge bg-<?= $status_color ?>"><?= $status_text ?></span>
                                        </td>
                                        <td>
                                            <?php if($row['trang_thai'] == 'cho_duyet'): ?>
                                                <a href="nghi_phep.php?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Bạn có chắc muốn hủy/xóa đơn này?')"><i class="fas fa-trash"></i> Hủy</a>
                                            <?php else: ?>
                                                <span class="text-muted small">Không thể sửa/xóa</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Bạn chưa gửi đơn xin nghỉ phép nào.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>