<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

// 1. Xử lý Thêm nhân viên mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_nhan_vien'])) {
    $ma_nv = trim($_POST['ma_nv']);
    $ho_ten = trim($_POST['ho_ten']);
    $gioi_tinh = $_POST['gioi_tinh'];
    $ngay_sinh = $_POST['ngay_sinh'];
    $email = trim($_POST['email']);
    $so_dien_thoai = trim($_POST['so_dien_thoai']);
    $dia_chi = trim($_POST['dia_chi']);
    $luong_co_ban = $_POST['luong_co_ban'] ?: 0;
    $phong_ban_id = $_POST['phong_ban_id'] ?: NULL;
    $chuc_vu_id = $_POST['chuc_vu_id'] ?: NULL;
    $ten_dang_nhap = trim($_POST['ten_dang_nhap']);
    $mat_khau = trim($_POST['mat_khau']); 
    $vai_tro = $_POST['vai_tro'];

    if (!empty($ma_nv) && !empty($ho_ten) && !empty($ten_dang_nhap) && !empty($mat_khau)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO nhan_vien (ma_nv, ho_ten, gioi_tinh, ngay_sinh, email, so_dien_thoai, dia_chi, luong_co_ban, phong_ban_id, chuc_vu_id, ten_dang_nhap, mat_khau, vai_tro, trang_thai) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$ma_nv, $ho_ten, $gioi_tinh, $ngay_sinh, $email, $so_dien_thoai, $dia_chi, $luong_co_ban, $phong_ban_id, $chuc_vu_id, $ten_dang_nhap, $mat_khau, $vai_tro]);
            $success = "Thêm nhân viên mới thành công!";
        } catch (PDOException $e) {
            $error = "Lỗi: Mã nhân viên hoặc Tên đăng nhập đã tồn tại!";
        }
    } else {
        $error = "Vui lòng nhập đầy đủ các thông tin bắt buộc (Mã NV, Họ tên, Username, Mật khẩu)!";
    }
}

// 1.5. Xử lý Sửa thông tin nhân viên
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_nhan_vien'])) {
    $id = $_POST['id'];
    $ho_ten = trim($_POST['ho_ten']);
    $gioi_tinh = $_POST['gioi_tinh'];
    $ngay_sinh = $_POST['ngay_sinh'];
    $email = trim($_POST['email']);
    $so_dien_thoai = trim($_POST['so_dien_thoai']);
    $dia_chi = trim($_POST['dia_chi']);
    $luong_co_ban = $_POST['luong_co_ban'] ?: 0;
    $phong_ban_id = $_POST['phong_ban_id'] ?: NULL;
    $chuc_vu_id = $_POST['chuc_vu_id'] ?: NULL;
    $vai_tro = $_POST['vai_tro'];
    $mat_khau_moi = trim($_POST['mat_khau_moi']);

    if (!empty($ho_ten)) {
        try {
            if (!empty($mat_khau_moi)) {
                // Nếu admin có nhập mật khẩu mới thì cập nhật luôn mật khẩu
                $stmt = $pdo->prepare("UPDATE nhan_vien SET ho_ten = ?, gioi_tinh = ?, ngay_sinh = ?, email = ?, so_dien_thoai = ?, dia_chi = ?, luong_co_ban = ?, phong_ban_id = ?, chuc_vu_id = ?, vai_tro = ?, mat_khau = ? WHERE id = ?");
                $stmt->execute([$ho_ten, $gioi_tinh, $ngay_sinh, $email, $so_dien_thoai, $dia_chi, $luong_co_ban, $phong_ban_id, $chuc_vu_id, $vai_tro, $mat_khau_moi, $id]);
            } else {
                // Nếu để trống mật khẩu mới thì giữ nguyên mật khẩu cũ
                $stmt = $pdo->prepare("UPDATE nhan_vien SET ho_ten = ?, gioi_tinh = ?, ngay_sinh = ?, email = ?, so_dien_thoai = ?, dia_chi = ?, luong_co_ban = ?, phong_ban_id = ?, chuc_vu_id = ?, vai_tro = ? WHERE id = ?");
                $stmt->execute([$ho_ten, $gioi_tinh, $ngay_sinh, $email, $so_dien_thoai, $dia_chi, $luong_co_ban, $phong_ban_id, $chuc_vu_id, $vai_tro, $id]);
            }
            $success = "Cập nhật thông tin nhân viên thành công!";
        } catch (PDOException $e) {
            $error = "Lỗi khi cập nhật thông tin nhân viên!";
        }
    } else {
        $error = "Họ tên nhân viên không được để trống!";
    }
}

// 2. Xử lý Xóa / Khóa nhân viên (Chuyển trạng thái trang_thai = 0)
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("UPDATE nhan_vien SET trang_thai = 0 WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: nhan_su.php");
    exit;
}

// 3. Tìm kiếm và Lọc nhân viên
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$pb_filter = isset($_GET['phong_ban_id']) ? $_GET['phong_ban_id'] : '';

$query = "SELECT nv.*, pb.ten_pb, cv.ten_cv 
          FROM nhan_vien nv 
          LEFT JOIN phong_ban pb ON nv.phong_ban_id = pb.id 
          LEFT JOIN chuc_vu cv ON nv.chuc_vu_id = cv.id 
          WHERE nv.trang_thai = 1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (nv.ho_ten LIKE ? OR nv.ma_nv LIKE ? OR nv.email LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

if (!empty($pb_filter)) {
    $query .= " AND nv.phong_ban_id = ?";
    $params[] = $pb_filter;
}

$query .= " ORDER BY nv.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$danh_sach_nv = $stmt->fetchAll();

// Lấy danh sách phòng ban và chức vụ để hiển thị trong form thêm, sửa và bộ lọc
$phong_bans = $pdo->query("SELECT * FROM phong_ban")->fetchAll();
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
                <li class="nav-item"><a class="nav-link active" href="nhan_su.php">Nhân sự</a></li>
                <li class="nav-item"><a class="nav-link" href="phong_ban.php">Phòng ban & Chức vụ</a></li>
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
        <div class="col-md-6">
            <h2>Quản Lý Hồ Sơ Nhân Sự</h2>
            <p class="text-muted">Danh sách tài khoản, thông tin liên hệ và phân quyền nhân viên.</p>
        </div>
        <div class="col-md-6 text-end">
            <!-- Nút bật Modal Thêm Nhân Viên -->
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addNhanVienModal">
                <i class="fas fa-user-plus me-1"></i> Thêm Nhân Viên Mới
            </button>
        </div>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <!-- Thanh Tìm kiếm và Lọc -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <input type="text" name="keyword" class="form-control" placeholder="Tìm theo tên, mã NV hoặc email..." value="<?= htmlspecialchars($keyword) ?>">
                </div>
                <div class="col-md-4">
                    <select name="phong_ban_id" class="form-select">
                        <option value="">-- Tất cả phòng ban --</option>
                        <?php foreach($phong_bans as $pb): ?>
                            <option value="<?= $pb['id'] ?>" <?= ($pb_filter == $pb['id']) ? 'selected' : '' ?>><?= htmlspecialchars($pb['ten_pb']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Tìm Kiếm & Lọc</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bảng danh sách nhân viên -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>STT</th>
                            <th>Mã NV</th>
                            <th>Họ Tên</th>
                            <th>Phòng Ban / Chức Vụ</th>
                            <th>Liên Hệ</th>
                            <th>Lương Cơ Bản</th>
                            <th>Vai Trò</th>
                            <th>Hành Động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($danh_sach_nv) > 0): ?>
                            <?php foreach($danh_sach_nv as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><b><?= htmlspecialchars($row['ma_nv']) ?></b></td>
                                <td>
                                    <?= htmlspecialchars($row['ho_ten']) ?><br>
                                    <small class="text-muted"><?= ($row['gioi_tinh'] == 1) ? 'Nam' : 'Nữ' ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($row['ten_pb'] ?? 'Chưa phân bổ') ?></span><br>
                                    <small class="text-primary fw-bold"><?= htmlspecialchars($row['ten_cv'] ?? 'Nhân viên') ?></small>
                                </td>
                                <td>
                                    <small><i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($row['email'] ?? 'N/A') ?></small><br>
                                    <small><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($row['so_dien_thoai'] ?? 'N/A') ?></small>
                                </td>
                                <td class="text-success fw-bold"><?= number_format($row['luong_co_ban'], 0, ',', '.') ?> đ</td>
                                <td>
                                    <span class="badge bg-<?= ($row['vai_tro'] == 'admin') ? 'danger' : 'info' ?>"><?= strtoupper($row['vai_tro']) ?></span>
                                </td>
                                <td>
                                    <!-- Nút Sửa mở Modal tương ứng với ID nhân viên -->
                                    <button type="button" class="btn btn-warning btn-sm text-dark mb-1" data-bs-toggle="modal" data-bs-target="#editNhanVienModal<?= $row['id'] ?>">
                                        <i class="fas fa-edit"></i> Sửa
                                    </button>
                                    <!-- Nút Xóa -->
                                    <a href="nhan_su.php?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm mb-1" onclick="return confirm('Bạn có chắc muốn cho nhân viên này nghỉ việc (xóa khỏi hệ thống)?')"><i class="fas fa-user-slash"></i> Xóa</a>
                                </td>
                            </tr>

                            <!-- Modal Sửa Thông Tin Nhân Viên -->
                            <div class="modal fade" id="editNhanVienModal<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <input type="hidden" name="edit_nhan_vien" value="1">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <div class="modal-header bg-warning text-dark">
                                                <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Sửa Thông Tin Nhân Viên: <?= htmlspecialchars($row['ho_ten']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body text-start">
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Mã nhân viên</label>
                                                        <input type="text" class="form-control" value="<?= htmlspecialchars($row['ma_nv']) ?>" disabled>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Họ tên nhân viên</label>
                                                        <input type="text" name="ho_ten" class="form-control" required value="<?= htmlspecialchars($row['ho_ten']) ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label">Giới tính</label>
                                                        <select name="gioi_tinh" class="form-select">
                                                            <option value="1" <?= ($row['gioi_tinh'] == 1) ? 'selected' : '' ?>>Nam</option>
                                                            <option value="0" <?= ($row['gioi_tinh'] == 0) ? 'selected' : '' ?>>Nữ</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label">Ngày sinh</label>
                                                        <input type="date" name="ngay_sinh" class="form-control" value="<?= $row['ngay_sinh'] ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label">Số điện thoại</label>
                                                        <input type="text" name="so_dien_thoai" class="form-control" value="<?= htmlspecialchars($row['so_dien_thoai']) ?>">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Email</label>
                                                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($row['email']) ?>">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Địa chỉ nơi ở</label>
                                                        <input type="text" name="dia_chi" class="form-control" value="<?= htmlspecialchars($row['dia_chi']) ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label">Phòng ban</label>
                                                        <select name="phong_ban_id" class="form-select">
                                                            <option value="">-- Chọn phòng ban --</option>
                                                            <?php foreach($phong_bans as $pb): ?>
                                                                <option value="<?= $pb['id'] ?>" <?= ($row['phong_ban_id'] == $pb['id']) ? 'selected' : '' ?>><?= htmlspecialchars($pb['ten_pb']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label">Chức vụ</label>
                                                        <select name="chuc_vu_id" class="form-select">
                                                            <option value="">-- Chọn chức vụ --</option>
                                                            <?php foreach($chuc_vus as $cv): ?>
                                                                <option value="<?= $cv['id'] ?>" <?= ($row['chuc_vu_id'] == $cv['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cv['ten_cv']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label">Lương cơ bản (VNĐ)</label>
                                                        <input type="number" step="1000" name="luong_co_ban" class="form-control" value="<?= $row['luong_co_ban'] ?>">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Tên đăng nhập (Username)</label>
                                                        <input type="text" class="form-control" value="<?= htmlspecialchars($row['ten_dang_nhap']) ?>" disabled>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Mật khẩu mới (Bỏ trống nếu không đổi)</label>
                                                        <input type="text" name="mat_khau_moi" class="form-control" placeholder="Nhập nếu muốn reset mật khẩu">
                                                    </div>
                                                    <div class="col-md-12 mb-3">
                                                        <label class="form-label">Phân quyền vai trò</label>
                                                        <select name="vai_tro" class="form-select">
                                                            <option value="nhan_vien" <?= ($row['vai_tro'] == 'nhan_vien') ? 'selected' : '' ?>>Nhân viên</option>
                                                            <option value="admin" <?= ($row['vai_tro'] == 'admin') ? 'selected' : '' ?>>Quản trị viên (Admin)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                                                <button type="submit" class="btn btn-warning">Lưu Thay Đổi</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Không tìm thấy nhân viên nào phù hợp.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Thêm Nhân Viên Mới -->
<div class="modal fade" id="addNhanVienModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="add_nhan_vien" value="1">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Thêm Hồ Sơ Nhân Viên Mới</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mã nhân viên (*)</label>
                            <input type="text" name="ma_nv" class="form-control" required placeholder="VD: NV003">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Họ tên nhân viên (*)</label>
                            <input type="text" name="ho_ten" class="form-control" required placeholder="Nguyễn Văn A">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Giới tính</label>
                            <select name="gioi_tinh" class="form-select">
                                <option value="1">Nam</option>
                                <option value="0">Nữ</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Ngày sinh</label>
                            <input type="date" name="ngay_sinh" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Số điện thoại</label>
                            <input type="text" name="so_dien_thoai" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Địa chỉ nơi ở</label>
                            <input type="text" name="dia_chi" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Phòng ban</label>
                            <select name="phong_ban_id" class="form-select">
                                <option value="">-- Chọn phòng ban --</option>
                                <?php foreach($phong_bans as $pb): ?>
                                    <option value="<?= $pb['id'] ?>"><?= htmlspecialchars($pb['ten_pb']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Chức vụ</label>
                            <select name="chuc_vu_id" class="form-select">
                                <option value="">-- Chọn chức vụ --</option>
                                <?php foreach($chuc_vus as $cv): ?>
                                    <option value="<?= $cv['id'] ?>"><?= htmlspecialchars($cv['ten_cv']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Lương cơ bản (VNĐ)</label>
                            <input type="number" step="1000" name="luong_co_ban" class="form-control" value="7000000">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tên đăng nhập (*)</label>
                            <input type="text" name="ten_dang_nhap" class="form-control" required placeholder="username">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Mật khẩu (*)</label>
                            <input type="text" name="mat_khau" class="form-control" required value="123456" placeholder="Mật khẩu đơn giản">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Phân quyền vai trò</label>
                            <select name="vai_tro" class="form-select">
                                <option value="nhan_vien">Nhân viên</option>
                                <option value="admin">Quản trị viên (Admin)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary">Lưu Nhân Viên</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>