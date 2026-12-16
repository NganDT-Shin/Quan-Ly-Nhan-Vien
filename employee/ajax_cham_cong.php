<?php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] != 'nhan_vien') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$nv_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$action = $_POST['action'] ?? '';

if ($action == 'check_in') {
    $stmt = $pdo->prepare("SELECT id FROM cham_cong WHERE nhan_vien_id = ? AND ngay_cham = ?");
    $stmt->execute([$nv_id, $today]);
    if (!$stmt->fetch()) {
        $gio_hien_tai = date('H:i:s');
        $trang_thai = ($gio_hien_tai <= '08:30:00') ? 'dung_gio' : 'di_muon';

        $insert = $pdo->prepare("INSERT INTO cham_cong (nhan_vien_id, ngay_cham, gio_vao, trang_thai) VALUES (?, ?, ?, ?)");
        $insert->execute([$nv_id, $today, $gio_hien_tai, $trang_thai]);
        
        echo json_encode(['status' => 'success', 'message' => "Check-in thành công lúc $gio_hien_tai!", 'time' => $gio_hien_tai, 'type' => $trang_thai]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Hôm nay bạn đã check-in rồi!']);
    }
} elseif ($action == 'check_out') {
    $gio_hien_tai = date('H:i:s');
    
    // Kiểm tra nếu về trước 17:00:00 thì đổi trạng thái thành 've_som'
    // (Giữ lại trạng thái 'di_muon' nếu buổi sáng đi muộn)
    $stmt_check = $pdo->prepare("SELECT trang_thai FROM cham_cong WHERE nhan_vien_id = ? AND ngay_cham = ?");
    $stmt_check->execute([$nv_id, $today]);
    $current_record = $stmt_check->fetch();
    
    $trang_thai = $current_record['trang_thai'] ?? 'dung_gio';
    if ($gio_hien_tai < '17:00:00' && $trang_thai != 'di_muon') {
        $trang_thai = 've_som';
    }

    $update = $pdo->prepare("UPDATE cham_cong SET gio_ra = ?, trang_thai = ? WHERE nhan_vien_id = ? AND ngay_cham = ?");
    $update->execute([$gio_hien_tai, $trang_thai, $nv_id, $today]);
    
    echo json_encode(['status' => 'success', 'message' => "Check-out thành công lúc $gio_hien_tai!", 'time' => $gio_hien_tai]);
}
?>