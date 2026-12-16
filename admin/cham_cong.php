<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

$ngay_chon = isset($_GET['ngay_cham']) ? $_GET['ngay_cham'] : date('Y-m-d');
$pb_filter = isset($_GET['phong_ban_id']) ? $_GET['phong_ban_id'] : '';

// 1. Xử lý Admin chấm công bù hoặc cập nhật giờ cho nhân viên
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'cham_cong_bu') {
    $nhan_vien_id = $_POST['nhan_vien_id'];
    $ngay_cham = $_POST['ngay_cham'];
    $gio_vao = !empty($_POST['gio_vao']) ? $_POST['gio_vao'] : null;
    $gio_ra = !empty($_POST['gio_ra']) ? $_POST['gio_ra'] : null;
    $trang_thai = $_POST['trang_thai'];
    $ghi_chu = trim($_POST['ghi_chu']);

    if (!empty($nhan_vien_id) && !empty($ngay_cham)) {
        try {
            // Kiểm tra xem nhân viên đã có bản ghi chấm công trong ngày này chưa
            $check = $pdo->prepare("SELECT id FROM cham_cong WHERE nhan_vien_id = ? AND ngay_cham = ?");
            $check->execute([$nhan_vien_id, $ngay_cham]);
            $exists = $check->fetch();

            if ($exists) {
                // Update nếu đã tồn tại
                $stmt = $pdo->prepare("UPDATE cham_cong SET gio_vao = ?, gio_ra = ?, trang_thai = ?, ghi_chu = ? WHERE nhan_vien_id = ? AND ngay_cham = ?");
                $stmt->execute([$gio_vao, $gio_ra, $trang_thai, $ghi_chu, $nhan_vien_id, $ngay_cham]);
                $success = "Đã cập nhật lại giờ chấm công thành công!";
            } else {
                // Insert nếu chưa có
                $stmt = $pdo->prepare("INSERT INTO cham_cong (nhan_vien_id, ngay_cham, gio_vao, gio_ra, trang_thai, ghi_chu) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nhan_vien_id, $ngay_cham, $gio_vao, $gio_ra, $trang_thai, $ghi_chu]);
                $success = "Đã thực hiện chấm công bù thành công cho nhân viên!";
            }
        } catch (PDOException $e) {
            $error = "Lỗi khi lưu dữ liệu chấm công: " . $e->getMessage();
        }
    } else {
        $error = "Vui lòng chọn nhân viên và ngày chấm công!";
    }
}

// 2. Lấy danh sách chấm công toàn công ty theo ngày và phòng ban lọc
$query = "SELECT cc.*, nv.ma_nv, nv.ho_ten, pb.ten_pb 
          FROM nhan_vien nv 
          LEFT JOIN phong_ban pb ON nv.phong_ban_id = pb.id 
          LEFT JOIN cham_cong cc ON nv.id = cc.nhan_vien_id AND cc.ngay_cham = ? 
          WHERE nv.trang_thai = 1";
$params = [$ngay_chon];

if (!empty($pb_filter)) {
    $query .= " AND nv.phong_ban_id = ?";
    $params[] = $pb_filter;
}

$query .= " ORDER BY nv.id ASC, pb.ten_pb ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$danh_sach_cham_cong = $stmt->fetchAll();

// Lấy danh sách nhân viên và phòng ban để hiển thị trong Modal chấm công bù
$all_nhan_vien = $pdo->query("SELECT id, ma_nv, ho_ten FROM nhan_vien WHERE trang_thai = 1 ORDER BY ho_ten ASC")->fetchAll();
$phong_bans = $pdo->query("SELECT * FROM phong_ban")->fetchAll();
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
                <li class="nav-item"><a class="nav-link active" href="cham_cong.php">Chấm công</a></li>
                <li class="nav-item"><a class="nav-link" href="duyet_nghi.php">Duyệt nghỉ phép</a></li>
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
        <div class="col-md-6">
            <h2>Quản Lý Chấm Công Toàn Công Ty</h2>
            <p class="text-muted">Theo dõi điểm danh hàng ngày, xử lý chấm bù hoặc chỉnh sửa giờ công.</p>
        </div>
        <div class="col-md-6 text-end">
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#chamCongBuModal">
                <i class="fas fa-edit me-1"></i> Chấm Công Bù / Sửa Giờ
            </button>
        </div>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <!-- Bộ lọc Ngày và Phòng ban -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Chọn Ngày Theo Dõi</label>
                    <input type="date" name="ngay_cham" class="form-control" value="<?= htmlspecialchars($ngay_chon) ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-bold">Lọc Theo Phòng Ban</label>
                    <select name="phong_ban_id" class="form-select">
                        <option value="">-- Tất cả phòng ban --</option>
                        <?php foreach($phong_bans as $pb): ?>
                            <option value="<?= $pb['id'] ?>" <?= ($pb_filter == $pb['id']) ? 'selected' : '' ?>><?= htmlspecialchars($pb['ten_pb']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Xem Dữ Liệu</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bảng danh sách chấm công toàn công ty trong ngày -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <h4 class="card-title mb-3">Bảng Chấm Công Ngày: <span class="text-primary"><?= date('d/m/Y', strtotime($ngay_chon)) ?></span></h4>
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>STT</th>
                            <th>Mã NV</th>
                            <th>Họ Tên</th>
                            <th>Phòng Ban</th>
                            <th>Giờ Vào</th>
                            <th>Giờ Ra</th>
                            <th>Trạng Thái</th>
                            <th>Ghi Chú</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($danh_sach_cham_cong) > 0): ?>
                            <?php foreach($danh_sach_cham_cong as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><b><?= htmlspecialchars($row['ma_nv']) ?></b></td>
                                <td><?= htmlspecialchars($row['ho_ten']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($row['ten_pb'] ?? 'Chưa phân bổ') ?></span></td>
                                <td><span class="text-success fw-bold"><?= $row['gio_vao'] ?? '--:--:--' ?></span></td>
                                <td><span class="text-danger fw-bold"><?= $row['gio_ra'] ?? '--:--:--' ?></span></td>
                                <td>
                                    <?php if(!empty($row['trang_thai'])): ?>
                                        <?php 
                                            $badge_color = 'secondary';
                                            if($row['trang_thai'] == 'dung_gio') $badge_color = 'success';
                                            elseif($row['trang_thai'] == 'di_muon') $badge_color = 'warning';
                                            elseif($row['trang_thai'] == 've_som') $badge_color = 'info';
                                            elseif($row['trang_thai'] == 'nghi_phep') $badge_color = 'primary';
                                        ?>
                                        <span class="badge bg-<?= $badge_color ?>"><?= ucfirst(str_replace('_', ' ', $row['trang_thai'])) ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Chưa điểm danh</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['ghi_chu'] ?? '') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Không có dữ liệu nhân viên nào.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chấm công bù / Sửa giờ -->
<div class="modal fade" id="chamCongBuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="cham_cong_bu">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Chấm Công Bù / Sửa Giờ Cho Nhân Viên</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Chọn nhân viên (*)</label>
                        <select name="nhan_vien_id" class="form-select" required>
                            <option value="">-- Chọn nhân viên --</option>
                            <?php foreach($all_nhan_vien as $nv): ?>
                                <option value="<?= $nv['id'] ?>"><?= htmlspecialchars($nv['ma_nv']) ?> - <?= htmlspecialchars($nv['ho_ten']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ngày chấm công (*)</label>
                        <input type="date" name="ngay_cham" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Giờ vào (Check-in)</label>
                            <input type="time" step="1" name="gio_vao" class="form-control" value="08:00:00">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Giờ ra (Check-out)</label>
                            <input type="time" step="1" name="gio_ra" class="form-control" value="17:00:00">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Trạng thái công</label>
                        <select name="trang_thai" class="form-select">
                            <option value="dung_gio">Đúng giờ</option>
                            <option value="di_muon">Đi muộn</option>
                            <option value="ve_som">Về sớm</option>
                            <option value="nghi_phep">Nghỉ phép</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ghi chú (Lý do sửa/chấm bù)</label>
                        <input type="text" name="ghi_chu" class="form-control" placeholder="VD: Quên check-in do lỗi mạng...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-success">Lưu Chấm Công</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>