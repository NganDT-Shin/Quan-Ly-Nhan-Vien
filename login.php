<?php
require_once 'config/database.php';
session_start();

// Nếu đã đăng nhập rồi thì đưa thẳng về index.php
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['ten_dang_nhap']);
    $password = trim($_POST['mat_khau']);

    if (!empty($username) && !empty($password)) {
        // Truy vấn lấy thông tin nhân viên theo tên đăng nhập
        $stmt = $pdo->prepare("SELECT * FROM nhan_vien WHERE ten_dang_nhap = ? AND trang_thai = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // So sánh mật khẩu trực tiếp (Simple pass không mã hóa)
        if ($user && $password === $user['mat_khau']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['ho_ten'] = $user['ho_ten'];
            $_SESSION['vai_tro'] = $user['vai_tro'];

            // Chuyển hướng theo phân quyền
            if ($user['vai_tro'] == 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: employee/dashboard.php");
            }
            exit;
        } else {
            $error = "Tên đăng nhập hoặc mật khẩu không chính xác!";
        }
    } else {
        $error = "Vui lòng nhập đầy đủ thông tin!";
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm border-0 mt-5">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4 fw-bold text-primary">Đăng Nhập Hệ Thống</h3>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger py-2"><?= $error ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Tên đăng nhập</label>
                            <input type="text" name="ten_dang_nhap" class="form-control" required placeholder="Nhập username...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mật khẩu</label>
                            <input type="password" name="mat_khau" class="form-control" required placeholder="Nhập mật khẩu...">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2">Đăng Nhập</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>