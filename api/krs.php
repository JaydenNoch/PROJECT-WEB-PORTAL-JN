<?php
session_start();
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/functions.php';

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesi berakhir, silakan login kembali.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// --- GET: MENGAMBIL DATA KRS ---
if ($method === 'GET') {
    $id_mhs = $_SESSION['user_id'];
    $semester = $_GET['semester'] ?? 1;

    try {
        $query = "SELECT k.*, mk.nama_mk, mk.kode_mk, mk.sks, d.nama_dosen 
                  FROM krs k
                  JOIN matakuliah mk ON k.id_mk = mk.id_mk
                  JOIN dosen d ON k.id_dosen = d.id_dosen
                  WHERE k.id_mhs = ? AND k.semester_ambil = ?";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$id_mhs, $semester]);
        $data = $stmt->fetchAll();

        echo json_encode(['status' => 'success', 'data' => $data]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// --- POST: SIMPAN KRS BARU ---
if ($method === 'POST') {
    $id_mhs   = $_SESSION['user_id'];
    $id_mk    = $_POST['id_mk'] ?? '';
    $id_dosen = $_POST['id_dosen'] ?? '';
    $semester = $_POST['semester_aktif'] ?? '';

    // Validasi input
    if (empty($id_mk) || empty($id_dosen)) {
        echo json_encode(['status' => 'error', 'message' => 'Pilih Mata Kuliah dan Dosen!']);
        exit;
    }

    try {
        // 1. Cek apakah sudah pernah mengambil MK ini di semester yang sama
        $cek = $pdo->prepare("SELECT id_krs FROM krs WHERE id_mhs = ? AND id_mk = ? AND semester_ambil = ?");
        $cek->execute([$id_mhs, $id_mk, $semester]);
        if ($cek->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Mata kuliah ini sudah ada di KRS Anda.']);
            exit;
        }

        // 2. Cek Total SKS (Misal batas maksimal 24 SKS)
        $stmtSks = $pdo->prepare("SELECT SUM(mk.sks) as total_sks 
                                  FROM krs k 
                                  JOIN matakuliah mk ON k.id_mk = mk.id_mk 
                                  WHERE k.id_mhs = ? AND k.semester_ambil = ?");
        $stmtSks->execute([$id_mhs, $semester]);
        $currentSks = $stmtSks->fetch()['total_sks'] ?? 0;
        
        $stmtMk = $pdo->prepare("SELECT sks FROM matakuliah WHERE id_mk = ?");
        $stmtMk->execute([$id_mk]);
        $newSks = $stmtMk->fetch()['sks'];

        if (($currentSks + $newSks) > 24) {
            echo json_encode(['status' => 'error', 'message' => 'Batas maksimal 24 SKS terlampaui!']);
            exit;
        }

        // 3. Insert ke database
        $sql = "INSERT INTO krs (id_mhs, id_mk, id_dosen, semester_ambil, status_krs) 
                VALUES (?, ?, ?, ?, 'Disetujui')";
        $stmtInsert = $pdo->prepare($sql);
        $stmtInsert->execute([$id_mhs, $id_mk, $id_dosen, $semester]);

        echo json_encode(['status' => 'success', 'message' => 'Mata kuliah berhasil ditambahkan ke KRS.']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan KRS: ' . $e->getMessage()]);
    }
}

// --- DELETE: BATAL AMBIL MK (Optional) ---
if ($method === 'DELETE') {
    parse_str(file_get_contents("php://input"), $_DELETE);
    $id_krs = $_DELETE['id_krs'] ?? '';

    try {
        $stmt = $pdo->prepare("DELETE FROM krs WHERE id_krs = ? AND id_mhs = ?");
        $stmt->execute([$id_krs, $_SESSION['user_id']]);
        echo json_encode(['status' => 'success', 'message' => 'Mata kuliah berhasil dihapus dari KRS.']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>