<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST'); 

require_once '../config/database.php';

$id_mhs    = $_POST['id_mhs'] ?? '';
$id_materi = $_POST['id_materi'] ?? '';
$status    = $_POST['status'] ?? 'Hadir'; 

if (!$id_mhs || !$id_materi) {
    echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
    exit;
}

try {
    $check = $pdo->prepare("SELECT id_presensi FROM presensi WHERE id_mhs = ? AND id_materi = ?");
    $check->execute([$id_mhs, $id_materi]);
    
    if ($check->rowCount() > 0) {
        echo json_encode(["status" => "error", "message" => "Anda sudah melakukan absensi"]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO presensi (id_mhs, id_materi, status, waktu_absen) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$id_mhs, $id_materi, $status]);
        
        echo json_encode(["status" => "success", "message" => "Absensi berhasil dicatat!"]);
    }
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}