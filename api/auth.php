<?php
session_start();
header("Content-Type: application/json");
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = $_POST['identifier'] ?? ''; 
    $password   = $_POST['password'] ?? '';
    $role       = $_POST['role'] ?? ''; 

    if (empty($identifier) || empty($password) || empty($role)) {
        echo json_encode(['status' => 'error', 'message' => 'Semua field wajib diisi!']);
        exit;
    }

    try {
        if ($role === 'mahasiswa') {
            $stmt = $pdo->prepare("SELECT * FROM mahasiswa WHERE nim = ?");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM dosen WHERE nidn = ?");
        }

        $stmt->execute([$identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['is_logged_in'] = true;
            $_SESSION['role'] = $role;
            
            if ($role === 'mahasiswa') {
                $_SESSION['user_id'] = $user['id_mhs'];
                $_SESSION['nama']    = $user['nama_lengkap'];
                $_SESSION['id_num']  = $user['nim'];
                $redirect = 'mahasiswa/dashboardMHS.php';
            } else {
                $_SESSION['user_id'] = $user['id_dosen'];
                $_SESSION['nama']    = $user['nama_dosen'];
                $_SESSION['id_num']  = $user['nidn'];
                $redirect = 'dosen/dashboardDosen.php';
            }

            echo json_encode([
                'status' => 'success', 
                'message' => 'Login berhasil!',
                'redirect' => $redirect
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'NIM/NIDN atau Password salah!']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan sistem.']);
    }
}