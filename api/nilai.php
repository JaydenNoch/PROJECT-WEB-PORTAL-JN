<?php
session_start();
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/functions.php';

// Proteksi: Harus Login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    // --- READ: Mengambil Nilai (Untuk KHS & Transkrip) ---
    case 'GET':
        $id_mhs = $_GET['id_mhs'] ?? ($_SESSION['role'] == 'mahasiswa' ? $_SESSION['user_id'] : '');
        $semester = $_GET['semester'] ?? null;

        if (empty($id_mhs)) {
            echo json_encode(['status' => 'error', 'message' => 'ID Mahasiswa diperlukan']);
            exit;
        }

        try {
            // Query Dasar
            $sql = "SELECT k.id_krs, mk.kode_mk, mk.nama_mk, mk.sks, k.semester_ambil, 
                           k.nilai_angka, k.nilai_huruf, k.bobot, d.nama_dosen
                    FROM krs k
                    JOIN matakuliah mk ON k.id_mk = mk.id_mk
                    JOIN dosen d ON k.id_dosen = d.id_dosen
                    WHERE k.id_mhs = ?";
            
            $params = [$id_mhs];

            // Jika meminta per semester (KHS)
            if ($semester) {
                $sql .= " AND k.semester_ambil = ?";
                $params[] = $semester;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $nilai = $stmt->fetchAll();

            // Hitung IPK menggunakan fungsi di functions.php
            $ipk = hitungIPK($pdo, $id_mhs);

            echo json_encode([
                'status' => 'success',
                'data' => $nilai,
                'ipk_kumulatif' => $ipk
            ]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // --- UPDATE: Dosen Input/Update Nilai ---
    case 'POST':
        // Pastikan hanya dosen yang bisa input nilai
        if ($_SESSION['role'] !== 'dosen') {
            echo json_encode(['status' => 'error', 'message' => 'Hanya dosen yang dapat menginput nilai']);
            exit;
        }

        $id_krs      = $_POST['id_krs'] ?? '';
        $nilai_angka = $_POST['nilai_angka'] ?? 0;

        if (empty($id_krs)) {
            echo json_encode(['status' => 'error', 'message' => 'ID KRS tidak ditemukan']);
            exit;
        }

        // Ambil Konversi (Huruf & Bobot) dari functions.php
        $konversi = konversiNilai($nilai_angka);
        $huruf = $konversi['huruf'];
        $bobot = $konversi['bobot'];

        try {
            // Pastikan dosen ini memang pengampu MK di KRS tersebut (Keamanan)
            $cek = $pdo->prepare("SELECT id_krs FROM krs WHERE id_krs = ? AND id_dosen = ?");
            $cek->execute([$id_krs, $_SESSION['user_id']]);
            
            if ($cek->rowCount() === 0) {
                echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki akses memberikan nilai pada mahasiswa ini']);
                exit;
            }

            $sql = "UPDATE krs SET nilai_angka = ?, nilai_huruf = ?, bobot = ? WHERE id_krs = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nilai_angka, $huruf, $bobot, $id_krs]);

            echo json_encode(['status' => 'success', 'message' => 'Nilai berhasil diperbarui']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        break;
}