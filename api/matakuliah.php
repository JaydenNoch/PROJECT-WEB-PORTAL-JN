<?php
session_start();
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

// Proteksi: User harus login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak. Silakan login.']);
    exit;
}

switch ($method) {
    // --- READ: Mengambil daftar Mata Kuliah ---
    case 'GET':
        try {
            if (isset($_GET['role']) && $_GET['role'] === 'dosen_plotting') {
                // Digunakan Dosen: Menampilkan MK yang kuota dosennya belum penuh (< 2)
                $query = "SELECT mk.*, 
                          (SELECT COUNT(*) FROM mk_dosen WHERE id_mk = mk.id_mk) as jml_pengampu,
                          (SELECT GROUP_CONCAT(d.nama_dosen SEPARATOR ', ') 
                           FROM mk_dosen md 
                           JOIN dosen d ON md.id_dosen = d.id_dosen 
                           WHERE md.id_mk = mk.id_mk) as nama_dosen_pengampu
                          FROM matakuliah mk 
                          HAVING jml_pengampu < 2";
                $stmt = $pdo->query($query);
            } elseif (isset($_GET['id_dosen'])) {
                // Digunakan Dosen: Melihat MK apa saja yang SUDAH ia ambil
                $query = "SELECT mk.* FROM matakuliah mk 
                          JOIN mk_dosen md ON mk.id_mk = md.id_mk 
                          WHERE md.id_dosen = ?";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$_GET['id_dosen']]);
            } else {
                // Digunakan Mahasiswa: Menampilkan MK yang SUDAH ada dosennya (siap kontrak)
                $query = "SELECT mk.*, d.nama_dosen, d.id_dosen as id_dosen_pengampu
                          FROM matakuliah mk
                          JOIN mk_dosen md ON mk.id_mk = md.id_mk
                          JOIN dosen d ON md.id_dosen = d.id_dosen";
                $stmt = $pdo->query($query);
            }
            
            $result = $stmt->fetchAll();
            echo json_encode(['status' => 'success', 'data' => $result]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // --- POST: Dosen Klaim/Plotting Mata Kuliah ---
    case 'POST':
        // Hanya role dosen yang bisa melakukan plotting
        if ($_SESSION['role'] !== 'dosen') {
            echo json_encode(['status' => 'error', 'message' => 'Hanya dosen yang bisa mengambil mata kuliah.']);
            exit;
        }

        $id_mk = $_POST['id_mk'] ?? '';
        $id_dosen = $_SESSION['user_id'];

        try {
            // 1. Cek apakah dosen sudah mengambil MK ini sebelumnya
            $cekDiri = $pdo->prepare("SELECT * FROM mk_dosen WHERE id_mk = ? AND id_dosen = ?");
            $cekDiri->execute([$id_mk, $id_dosen]);
            if ($cekDiri->rowCount() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Anda sudah mengampu mata kuliah ini.']);
                exit;
            }

            // 2. Cek Kuota (Maksimal 2 Dosen per MK)
            $cekKuota = $pdo->prepare("SELECT COUNT(*) as total FROM mk_dosen WHERE id_mk = ?");
            $cekKuota->execute([$id_mk]);
            $kuota = $cekKuota->fetch();

            if ($kuota['total'] >= 2) {
                echo json_encode(['status' => 'error', 'message' => 'Kuota pengampu untuk MK ini sudah penuh (Maks 2 Dosen).']);
                exit;
            }

            // 3. Simpan Plotting
            $sql = "INSERT INTO mk_dosen (id_mk, id_dosen) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_mk, $id_dosen]);

            echo json_encode(['status' => 'success', 'message' => 'Berhasil mendaftarkan diri sebagai pengampu.']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // --- DELETE: Dosen Batal Mengampu (Opsional) ---
    case 'DELETE':
        parse_str(file_get_contents("php://input"), $_DELETE);
        $id_mk = $_DELETE['id_mk'] ?? '';
        $id_dosen = $_SESSION['user_id'];

        try {
            $stmt = $pdo->prepare("DELETE FROM mk_dosen WHERE id_mk = ? AND id_dosen = ?");
            $stmt->execute([$id_mk, $id_dosen]);
            echo json_encode(['status' => 'success', 'message' => 'Batal mengampu mata kuliah berhasil.']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;
}