<?php
session_start();

// Nếu chưa đăng nhập, chuyển hướng về trang login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Nếu đã đăng nhập rồi, phân quyền dựa vào vai trò
if ($_SESSION['vai_tro'] == 'admin') {
    header("Location: admin/dashboard.php");
} else {
    header("Location: employee/dashboard.php");
}
exit;
?>