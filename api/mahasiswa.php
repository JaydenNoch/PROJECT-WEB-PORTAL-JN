<?php
session_start();
header("Content-Type: application/json");
require_once '../config/database.php';

// Mendapatkan metode request (GET, POST, PUT, DELETE)
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    // --- READ: Mengambil data mahasiswa ---
    case 'GET':
        try {
            if (isset($_GET['id'])) {
                // Ambil 1 mahasiswa detail
                $stmt = $pdo->prepare("SELECT id_mhs, nim, nama_lengkap, asal, tgl_lahir, semester_sekarang, foto FROM mahasiswa WHERE id_mhs = ?");
                $stmt->execute([$_GET['id']]);
                $result = $stmt->fetch();
            } else {
                // Ambil semua mahasiswa
                $stmt = $pdo->query("SELECT id_mhs, nim, nama_lengkap, asal, semester_sekarang FROM mahasiswa ORDER BY nim ASC");
                $result = $stmt->fetchAll();
            }
            echo json_encode(['status' => 'success', 'data' => $result]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // --- CREATE: Registrasi Mahasiswa Baru ---
    case 'POST':
        $nim      = $_POST['nim'] ?? '';
        $nama     = $_POST['nama_lengkap'] ?? '';
        $asal     = $_POST['asal'] ?? '';
        $tgl_lahir= $_POST['tgl_lahir'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($nim) || empty($nama) || empty($password)) {
            echo json_encode(['status' => 'error', 'message' => 'Data wajib (NIM, Nama, Password) tidak boleh kosong!']);
            exit;
        }

        try {
            // Cek apakah NIM sudah terdaftar
            $cek = $pdo->prepare("SELECT id_mhs FROM mahasiswa WHERE nim = ?");
            $cek->execute([$nim]);
            if ($cek->rowCount() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'NIM sudah terdaftar!']);
                exit;
            }

            // Hashing password untuk keamanan
            $hash = password_hash($password, PASSWORD_BCRYPT);

            $sql = "INSERT INTO mahasiswa (nim, nama_lengkap, asal, tgl_lahir, password) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nim, $nama, $asal, $tgl_lahir, $hash]);

            echo json_encode(['status' => 'success', 'message' => 'Mahasiswa berhasil didaftarkan.']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // --- UPDATE: Memperbarui data mahasiswa ---
    case 'PUT':
        // Karena PHP native tidak menangkap $_POST pada PUT, kita ambil dari input stream
        parse_str(file_get_contents("php://input"), $_PUT);
        
        $id_mhs   = $_PUT['id_mhs'] ?? '';
        $nama     = $_PUT['nama_lengkap'] ?? '';
        $asal     = $_PUT['asal'] ?? '';
        $tgl_lahir= $_PUT['tgl_lahir'] ?? '';

        try {
            $sql = "UPDATE mahasiswa SET nama_lengkap = ?, asal = ?, tgl_lahir = ? WHERE id_mhs = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama, $asal, $tgl_lahir, $id_mhs]);

            echo json_encode(['status' => 'success', 'message' => 'Profil berhasil diperbarui.']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // --- DELETE: Menghapus data mahasiswa ---
    case 'DELETE':
        parse_str(file_get_contents("php://input"), $_DELETE);
        $id_mhs = $_DELETE['id_mhs'] ?? '';

        try {
            $stmt = $pdo->prepare("DELETE FROM mahasiswa WHERE id_mhs = ?");
            $stmt->execute([$id_mhs]);
            echo json_encode(['status' => 'success', 'message' => 'Data mahasiswa berhasil dihapus.']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Metode HTTP tidak didukung.']);
        break;
}
?>