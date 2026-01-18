<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 

require_once '../config/database.php';

$id_mk = $_GET['id_mk'] ?? '';
$pertemuan = $_GET['pertemuan'] ?? '';

if (!$id_mk || !$pertemuan) {
    echo json_encode([
        "status" => "error",
        "message" => "Parameter id_mk atau pertemuan tidak ditemukan"
    ]);
    exit;
}

try {
    $stmt_materi = $pdo->prepare("SELECT id_materi FROM materi WHERE id_mk = ? AND pertemuan_ke = ?");
    $stmt_materi->execute([$id_mk, $pertemuan]);
    $id_materi = $stmt_materi->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT m.nim, m.nama_lengkap, p.status
        FROM presensi p
        JOIN mahasiswa m ON p.id_mhs = m.id_mhs
        WHERE p.id_materi = ?
    ");
    $stmt->execute([$id_materi]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "mata_kuliah_id" => $id_mk,
        "pertemuan_ke" => $pertemuan,
        "data_presensi" => $result
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}