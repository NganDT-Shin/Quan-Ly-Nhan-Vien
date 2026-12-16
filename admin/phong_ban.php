<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

// 1. Xử lý Thêm phòng ban mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_phong_ban'])) {
    $ma_pb = trim($_POST['ma_pb']);
    $ten_pb = trim($_POST['ten_pb']);
    $sdt = trim($_POST['so_dien_thoai']);
    $mo_ta = trim($_POST['mo_ta']);

    if (!empty($ma_pb) && !empty($ten_pb)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO phong_ban (ma_pb, ten_pb, so_dien_thoai, mo_ta) VALUES (?, ?, ?, ?)");
            $stmt->execute([$ma_pb, $ten_pb, $sdt, $mo_ta]);
            $success = "Thêm phòng ban thành công!";
        } catch (PDOException $e) {
            $error = "Lỗi: Mã phòng ban đã tồn tại hoặc dữ liệu không hợp lệ!";
        }
    } else {
        $error = "Vui lòng nhập đầy đủ Mã và Tên phòng ban!";
    }
}

// 2. Xử lý Cập nhật (Sửa) phòng ban
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_phong_ban'])) {
    $id = intval($_POST['id']);
    $ma_pb = trim($_POST['ma_pb']);
    $ten_pb = trim($_POST['ten_pb']);
    $sdt = trim($_POST['so_dien_thoai']);
    $mo_ta = trim($_POST['mo_ta']);

    if (!empty($id) && !empty($ma_pb) && !empty($ten_pb)) {
        try {
            $stmt = $pdo->prepare("UPDATE phong_ban SET ma_pb = ?, ten_pb = ?, so_dien_thoai = ?, mo_ta = ? WHERE id = ?");
            $stmt->execute([$ma_pb, $ten_pb, $sdt, $mo_ta, $id]);
            $success = "Cập nhật thông tin phòng ban thành công!";
        } catch (PDOException $e) {
            $error = "Lỗi: Mã phòng ban đã trùng với phòng ban khác!";
        }
    } else {
        $error = "Vui lòng điền đầy đủ Mã và Tên phòng ban!";
    }
}

// 3. Xử lý Xóa phòng ban
if (isset($_GET['delete_pb'])) {
    $id = $_GET['delete_pb'];
    $stmt = $pdo->prepare("DELETE FROM phong_ban WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: phong_ban.php");
    exit;
}

// Lấy danh sách phòng ban kèm đếm số nhân viên thực tế[cite: 4]
$query_pb = "SELECT pb.*, COUNT(nv.id) as so_nv 
             FROM phong_ban pb 
             LEFT JOIN nhan_vien nv ON pb.id = nv.phong_ban_id AND nv.trang_thai = 1 
             GROUP BY pb.id";
$phong_bans = $pdo->query($query_pb)->fetchAll();

// Lấy danh sách chức vụ để hiển thị bên dưới tham khảo[cite: 4]
$chuc_vus = $pdo->query("SELECT * FROM chuc_vu")->fetchAll();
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
                <li class="nav-item"><a class="nav-link active" href="phong_ban.php">Phòng ban & Chức vụ</a></li>
                <li class="nav-item"><a class="nav-link" href="cham_cong.php">Chấm công</a></li>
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
        <div class="col-md-12">
            <h2>Quản Lý Danh Mục Phòng Ban & Chức Vụ</h2>
            <p class="text-muted">Thêm mới, theo dõi quy mô nhân sự từng phòng ban và danh mục chức vụ công ty.</p>
        </div>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <div class="row">
        <!-- Form Thêm Phòng Ban -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h4 class="card-title text-primary mb-3"><i class="fas fa-plus-circle me-1"></i> Thêm Phòng Ban</h4>
                    <form method="POST">
                        <input type="hidden" name="add_phong_ban" value="1">
                        <div class="mb-3">
                            <label class="form-label">Mã phòng ban</label>
                            <input type="text" name="ma_pb" class="form-control" required placeholder="VD: PB_IT">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tên phòng ban</label>
                            <input type="text" name="ten_pb" class="form-control" required placeholder="VD: Công nghệ thông tin">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Hotline phòng ban</label>
                            <input type="text" name="so_dien_thoai" class="form-control" placeholder="VD: 0243111222">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Chức năng nhiệm vụ</label>
                            <textarea name="mo_ta" class="form-control" rows="3" placeholder="Mô tả công việc..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-1"></i> Lưu Phòng Ban</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Bảng danh sách Phòng Ban & Đếm số nhân viên -->
        <div class="col-md-8 mb-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h4 class="card-title mb-3"><i class="fas fa-building me-1"></i> Danh Sách Phòng Ban</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>STT</th>
                                    <th>Mã PB</th>
                                    <th>Tên Phòng Ban</th>
                                    <th>Hotline</th>
                                    <th>Số NV</th>
                                    <th width="150">Hành Động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($phong_bans) > 0): ?>
                                    <?php foreach($phong_bans as $index => $row): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><b><?= htmlspecialchars($row['ma_pb']) ?></b></td>
                                        <td><?= htmlspecialchars($row['ten_pb']) ?></td>
                                        <td><?= htmlspecialchars($row['so_dien_thoai'] ?? 'N/A') ?></td>
                                        <td><span class="badge bg-info text-dark"><?= $row['so_nv'] ?> nhân viên</span></td>
                                        <td>
                                            <!-- Nút Sửa (Mở Modal) -->
                                            <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>">
                                                <i class="fas fa-edit"></i> Sửa
                                            </button>

                                            <!-- Nút Xóa -->
                                            <a href="phong_ban.php?delete_pb=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa phòng ban này sẽ làm nhân viên thuộc phòng ban thành trống. Bạn có chắc chắn?')"><i class="fas fa-trash"></i> Xóa</a>

                                            <!-- Modal Chỉnh Sửa Phòng Ban -->
                                            <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form method="POST">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title"><i class="fas fa-edit me-1"></i> Cập Nhật Phòng Ban</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <input type="hidden" name="edit_phong_ban" value="1">
                                                                <input type="hidden" name="id" value="<?= $row['id'] ?>">

                                                                <div class="mb-3 text-start">
                                                                    <label class="form-label fw-bold">Mã phòng ban</label>
                                                                    <input type="text" name="ma_pb" class="form-control" value="<?= htmlspecialchars($row['ma_pb']) ?>" required>
                                                                </div>
                                                                <div class="mb-3 text-start">
                                                                    <label class="form-label fw-bold">Tên phòng ban</label>
                                                                    <input type="text" name="ten_pb" class="form-control" value="<?= htmlspecialchars($row['ten_pb']) ?>" required>
                                                                </div>
                                                                <div class="mb-3 text-start">
                                                                    <label class="form-label fw-bold">Hotline phòng ban</label>
                                                                    <input type="text" name="so_dien_thoai" class="form-control" value="<?= htmlspecialchars($row['so_dien_thoai'] ?? '') ?>">
                                                                </div>
                                                                <div class="mb-3 text-start">
                                                                    <label class="form-label fw-bold">Chức năng nhiệm vụ</label>
                                                                    <textarea name="mo_ta" class="form-control" rows="3"><?= htmlspecialchars($row['mo_ta'] ?? '') ?></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                                                <button type="submit" class="btn btn-warning"><i class="fas fa-save me-1"></i> Cập Nhật</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- Kết thúc Modal -->
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">Chưa có phòng ban nào.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Bảng danh mục Chức Vụ tham khảo -->
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h4 class="card-title mb-3"><i class="fas fa-id-badge me-1"></i> Danh Mục Chức Vụ & Phụ Cấp</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-secondary">
                                <tr>
                                    <th>STT</th>
                                    <th>Mã CV</th>
                                    <th>Tên Chức Vụ</th>
                                    <th>Phụ Cấp Theo Chức Vụ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($chuc_vus as $index => $cv): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><b><?= htmlspecialchars($cv['ma_cv']) ?></b></td>
                                    <td><?= htmlspecialchars($cv['ten_cv']) ?></td>
                                    <td class="text-success fw-bold">+ <?= number_format($cv['phu_cap'], 0, ',', '.') ?> VNĐ</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>