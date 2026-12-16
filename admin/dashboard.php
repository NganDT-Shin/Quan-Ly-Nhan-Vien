<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$today = date('Y-m-d');

// 1. Thống kê nhanh các số liệu
$total_nv = $pdo->query("SELECT COUNT(*) FROM nhan_vien WHERE trang_thai = 1")->fetchColumn();
$total_pb = $pdo->query("SELECT COUNT(*) FROM phong_ban")->fetchColumn();

$total_di_lam = $pdo->prepare("SELECT COUNT(*) FROM cham_cong WHERE ngay_cham = ? AND trang_thai != 'nghi_phep'");
$total_di_lam->execute([$today]);
$count_di_lam = $total_di_lam->fetchColumn();

$total_cho_duyet = $pdo->query("SELECT COUNT(*) FROM don_xin_nghi WHERE trang_thai = 'cho_duyet'")->fetchColumn();

// 2. Thống kê tỷ lệ nhân sự theo phòng ban cho biểu đồ
$query_pb_stats = "SELECT pb.ten_pb, COUNT(nv.id) as so_luong 
                   FROM phong_ban pb 
                   LEFT JOIN nhan_vien nv ON pb.id = nv.phong_ban_id AND nv.trang_thai = 1 
                   GROUP BY pb.id";
$pb_stats = $pdo->query($query_pb_stats)->fetchAll();

// Chuẩn bị dữ liệu cho Chart.js
$labels = [];
$data = [];
foreach($pb_stats as $stat) {
    $labels[] = $stat['ten_pb'];
    $data[] = $stat['so_luong'];
}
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
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">Tổng quan</a></li>
                <li class="nav-item"><a class="nav-link" href="nhan_su.php">Nhân sự</a></li>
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
    <div class="row mb-4">
        <div class="col-md-12">
            <h2>Bảng Điều Khiển Quản Trị Viên</h2>
            <p class="text-muted">Tổng quan hệ thống, số liệu nhân sự và hoạt động công ty trong ngày.</p>
            <hr>
        </div>
    </div>

    <!-- Thẻ thống kê nhanh (Cards) -->
    <div class="row text-white mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary shadow-sm border-0 h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase font-monospace mb-1">Tổng Nhân Viên</h6>
                        <h2 class="display-5 fw-bold mb-0"><?= $total_nv ?></h2>
                    </div>
                    <i class="fas fa-users fa-3x opacity-50"></i>
                </div>
                <div class="card-footer bg-transparent border-0 text-white-50 small">
                    <a href="nhan_su.php" class="text-white text-decoration-none">Quản lý nhân sự &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card bg-success shadow-sm border-0 h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase font-monospace mb-1">Đã Đi Làm Hôm Nay</h6>
                        <h2 class="display-5 fw-bold mb-0"><?= $count_di_lam ?></h2>
                    </div>
                    <i class="fas fa-user-check fa-3x opacity-50"></i>
                </div>
                <div class="card-footer bg-transparent border-0 text-white-50 small">
                    <a href="cham_cong.php" class="text-white text-decoration-none">Xem bảng công &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card bg-info shadow-sm border-0 h-100 text-dark">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase font-monospace mb-1">Số Phòng Ban</h6>
                        <h2 class="display-5 fw-bold mb-0"><?= $total_pb ?></h2>
                    </div>
                    <i class="fas fa-building fa-3x opacity-50"></i>
                </div>
                <div class="card-footer bg-transparent border-0 text-dark small">
                    <a href="phong_ban.php" class="text-dark text-decoration-none">Xem danh mục &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card bg-warning shadow-sm border-0 h-100 text-dark">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase font-monospace mb-1">Đơn Chờ Duyệt</h6>
                        <h2 class="display-5 fw-bold mb-0"><?= $total_cho_duyet ?></h2>
                    </div>
                    <i class="fas fa-file-invoice fa-3x opacity-50"></i>
                </div>
                <div class="card-footer bg-transparent border-0 text-dark small">
                    <a href="duyet_nghi.php" class="text-dark text-decoration-none">Phê duyệt đơn &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Khối biểu đồ tỷ lệ nhân sự theo phòng ban chiếm trọn khung ngang -->
    <div class="row">
        <div class="col-md-12 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h4 class="card-title text-primary mb-4"><i class="fas fa-chart-pie me-2"></i>Tỷ Lệ Nhân Sự Theo Phòng Ban</h4>
                    <div class="row align-items-center">
                        <!-- Cột hiển thị biểu đồ tròn -->
                        <div class="col-md-5 text-center">
                            <div style="max-width: 320px; margin: 0 auto;">
                                <canvas id="departmentChart"></canvas>
                            </div>
                        </div>
                        <!-- Cột hiển thị chú thích chi tiết bên cạnh -->
                        <div class="col-md-7">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Phòng Ban</th>
                                            <th class="text-center">Số Lượng Nhân Viên</th>
                                            <th class="text-end">Tỷ Lệ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $colors = ['#0d6efd', '#198754', '#ffc107', '#0dcaf0', '#dc3546', '#6f42c1', '#fd7e14'];
                                        foreach($pb_stats as $index => $stat): 
                                            $percent = ($total_nv > 0) ? round(($stat['so_luong'] / $total_nv) * 100, 1) : 0;
                                            $color = $colors[$index % count($colors)];
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="d-inline-block rounded-circle me-2" style="width: 12px; height: 12px; background-color: <?= $color ?>;"></span>
                                                <strong><?= htmlspecialchars($stat['ten_pb']) ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-secondary"><?= $stat['so_luong'] ?> nhân viên</span>
                                            </td>
                                            <td class="text-end fw-bold text-muted"><?= $percent ?>%</td>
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
    </div>
</div>

<!-- Thêm thư viện Chart.js để vẽ biểu đồ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('departmentChart').getContext('2d');
    const departmentChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                data: <?= json_encode($data) ?>,
                backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#0dcaf0', '#dc3546', '#6f42c1', '#fd7e14'],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false // Ẩn chú thích mặc định của thư viện vì đã làm bảng chú thích chi tiết bên cạnh
                }
            }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>