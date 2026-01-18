<?php
session_start();
header("Content-Type: application/json");
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    // --- READ: Mengambil Riwayat Presensi ---
    case 'GET':
        $id_krs = $_GET['id_krs'] ?? '';
        
        if (empty($id_krs)) {
            echo json_encode(['status' => 'error', 'message' => 'ID KRS diperlukan']);
            exit;
        }

        try {
            // Mengambil semua riwayat kehadiran untuk satu mata kuliah tertentu
            $stmt = $pdo->prepare("SELECT * FROM presensi WHERE id_krs = ? ORDER BY pertemuan_ke ASC");
            $stmt->execute([$id_krs]);
            $data = $stmt->fetchAll();

            echo json_encode(['status' => 'success', 'data' => $data]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // --- CREATE: Input Presensi (Oleh Dosen atau Mahasiswa) ---
    case 'POST':
        $id_krs       = $_POST['id_krs'] ?? '';
        $pertemuan_ke = $_POST['pertemuan_ke'] ?? '';
        $status       = $_POST['status'] ?? 'Hadir'; // Hadir, Izin, Sakit, Alpa
        $tgl          = date('Y-m-d');

        if (empty($id_krs) || empty($pertemuan_ke)) {
            echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap']);
            exit;
        }

        try {
            // 1. Cek apakah sudah absen untuk pertemuan ini
            $cek = $pdo->prepare("SELECT id_presensi FROM presensi WHERE id_krs = ? AND pertemuan_ke = ?");
            $cek->execute([$id_krs, $pertemuan_ke]);
            
            if ($cek->rowCount() > 0) {
                // Jika sudah ada, maka lakukan UPDATE (Dosen mengedit absen)
                if ($_SESSION['role'] === 'dosen') {
                    $upd = $pdo->prepare("UPDATE presensi SET status = ?, tgl_presensi = ? WHERE id_krs = ? AND pertemuan_ke = ?");
                    $upd->execute([$status, $tgl, $id_krs, $pertemuan_ke]);
                    echo json_encode(['status' => 'success', 'message' => 'Presensi berhasil diperbarui']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Anda sudah melakukan presensi pada pertemuan ini']);
                }
                exit;
            }

            // 2. Insert Presensi Baru
            $sql = "INSERT INTO presensi (id_krs, pertemuan_ke, tgl_presensi, status) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_krs, $pertemuan_ke, $tgl, $status]);

            echo json_encode(['status' => 'success', 'message' => 'Presensi berhasil dicatat']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // --- DELETE: Hapus Data Absen (Dosen Only) ---
    case 'DELETE':
        if ($_SESSION['role'] !== 'dosen') {
            echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
            exit;
        }

        parse_str(file_get_contents("php://input"), $_DELETE);
        $id_presensi = $_DELETE['id_presensi'] ?? '';

        try {
            $stmt = $pdo->prepare("DELETE FROM presensi WHERE id_presensi = ?");
            $stmt->execute([$id_presensi]);
            echo json_encode(['status' => 'success', 'message' => 'Data presensi dihapus']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;
}