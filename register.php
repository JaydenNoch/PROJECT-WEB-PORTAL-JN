<?php
require_once 'config/database.php';
require_once 'config/functions.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role     = $_POST['role'];
    $nama     = $_POST['nama'];
    $email    = $_POST['email']; // Baru
    $tgl_lahir = $_POST['tgl_lahir']; // Baru
    $id_num   = $_POST['id_num']; 
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Keamanan standar
    $asal     = $_POST['asal'] ?? ''; 

    try {
        if ($role === 'mahasiswa') {
            $check = $pdo->prepare("SELECT id_mhs FROM mahasiswa WHERE nim = ? OR email = ?");
            $check->execute([$id_num, $email]);
            
            if ($check->rowCount() > 0) {
                $message = showAlert("NIM atau Email sudah terdaftar!", "danger");
            } else {
                // Menambahkan email dan tgl_lahir ke query
                $stmt = $pdo->prepare("INSERT INTO mahasiswa (nim, nama_lengkap, email, tgl_lahir, password, asal, semester_sekarang) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$id_num, $nama, $email, $tgl_lahir, $password, $asal]);
                $message = showAlert("Registrasi Mahasiswa Berhasil!", "success");
            }
        } else {
            $check = $pdo->prepare("SELECT id_dosen FROM dosen WHERE nidn = ? OR email = ?");
            $check->execute([$id_num, $email]);

            if ($check->rowCount() > 0) {
                $message = showAlert("NIDN atau Email sudah terdaftar!", "danger");
            } else {
                // Menambahkan email dan tgl_lahir ke query
                $stmt = $pdo->prepare("INSERT INTO dosen (nidn, nama_dosen, email, tgl_lahir, password) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$id_num, $nama, $email, $tgl_lahir, $password]);
                $message = showAlert("Registrasi Dosen Berhasil!", "success");
            }
        }
    } catch (PDOException $e) {
        $message = showAlert("Database Error: " . $e->getMessage(), "danger");
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Portal Akademik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f0f2f5; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .register-card { width: 100%; max-width: 550px; border: none; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .cursor-pointer { cursor: pointer; }
    </style>
</head>
<body>

<div class="card register-card">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <i class="bi bi-person-plus-fill text-primary display-4"></i>
            <h3 class="fw-bold mt-2">Daftar Akun</h3>
        </div>

        <?= $message ?>

        <form method="POST" action="">
            <div class="mb-4">
                <label class="form-label small fw-bold text-uppercase">Saya mendaftar sebagai:</label>
                <div class="d-flex gap-3">
                    <div class="form-check flex-fill p-3 border rounded text-center">
                        <input class="form-check-input d-none" type="radio" name="role" id="roleMhs" value="mahasiswa" checked>
                        <label class="form-check-label w-100 cursor-pointer" for="roleMhs">
                            <i class="bi bi-mortarboard d-block fs-3 mb-1"></i> Mahasiswa
                        </label>
                    </div>
                    <div class="form-check flex-fill p-3 border rounded text-center">
                        <input class="form-check-input d-none" type="radio" name="role" id="roleDosen" value="dosen">
                        <label class="form-check-label w-100 cursor-pointer" for="roleDosen">
                            <i class="bi bi-briefcase d-block fs-3 mb-1"></i> Dosen
                        </label>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label small fw-bold">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label small fw-bold">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@gmail.com" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label id="labelId" class="form-label small fw-bold">NIM</label>
                    <input type="text" name="id_num" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label small fw-bold">Tanggal Lahir</label>
                    <input type="date" name="tgl_lahir" class="form-control" required>
                </div>
            </div>

            <div id="prodiGroup" class="mb-3">
                <label class="form-label small fw-bold">Program Studi</label>
                <input type="text" name="asal" class="form-control" placeholder="Contoh: Teknik Informatika">
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold">Password</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">Daftar Sekarang</button>
            
            <div class="text-center mt-4">
                <p class="small text-muted">Sudah punya akun? <a href="index.php" class="text-decoration-none">Login</a></p>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    function updateUI(element) {
        $('.form-check').removeClass('bg-primary text-white border-primary');
        
        $(element).parent().addClass('bg-primary text-white border-primary');

        if ($(element).val() === 'dosen') {
            $('#labelId').text('NIDN');
            $('#prodiGroup').hide();
        } else {
            $('#labelId').text('NIM');
            $('#prodiGroup').show();
        }
    }

    $('input[name="role"]').change(function() {
        updateUI(this);
    });

    updateUI($('input[name="role"]:checked'));
});
</script>
</body>
</html>