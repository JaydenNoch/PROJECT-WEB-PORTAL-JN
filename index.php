<?php
require_once 'config/database.php';
session_start();

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'dosen') {
        header("Location: dosen/dashboardDosen.php");
    } else {
        header("Location: mahasiswa/dashboardMHS.php");
    }
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password']; 

    $stmt = $pdo->prepare("SELECT id_dosen as id, nama_dosen as nama, nidn as id_num, password, 'dosen' as role FROM dosen WHERE nidn = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        $stmt = $pdo->prepare("SELECT id_mhs as id, nama_lengkap as nama, nim as id_num, password, 'mahasiswa' as role FROM mahasiswa WHERE nim = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
    }

        if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['id_num']  = $user['id_num'];
        $_SESSION['role']    = $user['role'];

        if ($user['role'] === 'dosen') {
            header("Location: dosen/dashboardDosen.php");
        } else {
            header("Location: mahasiswa/dashboardMHS.php");
        }
        exit;
    } else {
        $error = "NIM/NIDN atau Password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Portal JN Akademik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #ECFAE5; 
            min-height: 100vh;
            align-items: center;
            color: #2d3436;
        }

        .main-container {
            width: 100%;
            max-width: 1100px;
            margin: auto;
            padding: 20px;
        }

        .brand-section h1 {
            font-weight: 700;
            color: #1a3c15;
            font-size: 2.8rem;
            line-height: 1.2;
        }

        .brand-section p {
            color: #4a6344;
            font-size: 1.1rem;
        }

        .badge-custom {
            background-color: #B0DB9C;
            color: #1a3c15;
            letter-spacing: 1px;
        }

        .login-card {
            border: none;
            border-radius: 25px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            background: #DDF6D2; 
            overflow: hidden;
        }

        .card-header-custom {
            background: transparent;
            padding: 40px 30px 10px 30px;
            border: none;
            text-align: center;
        }

        .icon-box {
            width: 70px;
            height: 70px;
            background: #CAE8BD; 
            color: #1a3c15;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.2rem;
            box-shadow: 0 8px 15px rgba(0,0,0,0.03);
        }

        .form-label {
            color: #1a3c15;
            margin-bottom: 8px;
        }

        .form-control {
            padding: 14px 18px;
            border-radius: 12px;
            border: 2px solid transparent;
            background-color: #ffffff;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(176, 219, 156, 0.4);
            border-color: #B0DB9C;
            background-color: #ffffff;
        }

        .input-group-text {
            border-radius: 12px;
            border: none;
            background-color: #ffffff;
            color: #B0DB9C;
            padding-left: 20px;
        }

        .btn-login {
            padding: 14px;
            font-weight: 700;
            border-radius: 12px;
            background-color: #B0DB9C; 
            border: none;
            color: #1a3c15;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            margin-top: 10px;
        }

        .btn-login:hover {
            background-color: #CAE8BD; 
            color: #1a3c15;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(176, 219, 156, 0.3);
        }

        .text-accent {
            color: #1a3c15;
        }

        @media (max-width: 991.98px) {
            body {
                align-items: flex-start; /* Agar tidak terlalu ke tengah vertikal di HP */
                padding-top: 30px;
            }
            .brand-section {
                height: 100vh; /* Membuat bagian ini setinggi layar HP */
                display: flex;
                flex-direction: column;
                justify-content: center; /* Tulisan pas di tengah vertikal */
                align-items: center;
                text-align: center;
                padding: 20px;
            }
            .brand-section h1 {
                font-size: 2.2rem; /* Ukuran lebih pas untuk HP */
                font-weight: 700;
                color: #1a3c15;
            }
            .brand-section p {
                font-size: 0.95rem;
                margin-bottom: 10px;
            }
            .login-card {
                margin-top: 10px;
                border-radius: 20px; /* Sedikit lebih kotak agar rapi */
            }
            .card-header-custom {
                padding: 25px 20px 5px 20px; /* Padding dikurangi */
            }
            .icon-box {
                width: 55px;
                height: 55px;
                font-size: 1.8rem;
                margin-bottom: 15px;
            }
            .login-wrapper {
                min-height: 100vh; 
                display: flex;
                align-items: center;
                padding: 20px;
            }

            .login-card {
                width: 100%;
                border-radius: 25px;
                background: #DDF6D2;
                box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            }

            /* Panah kecil penunjuk scroll */
            .scroll-hint {
                position: absolute;
                bottom: 20px;
                animation: bounce 2s infinite;
                color: #4a6344;
                font-size: 1.2rem;
            }
        }

        /* Animasi Panah */
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-10px);}
            60% {transform: translateY(-5px);}
        }

        /* Styling elemen pendukung lainnya tetap sama */
        .badge-custom { background-color: #B0DB9C; color: #1a3c15; }
        .icon-box { width: 60px; height: 60px; background: #CAE8BD; color: #1a3c15; border-radius: 18px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; font-size: 2rem; }
        .form-control { padding: 12px; border-radius: 10px; border: none; }
        .btn-login { padding: 12px; font-weight: 700; border-radius: 10px; background-color: #B0DB9C; border: none; color: #1a3c15; width: 100%; }

        /* Khusus layar sangat kecil */
        @media (max-width: 575.98px) {
            .main-container {
                padding: 10px;
            }
            .login-card {
                padding: 5px !important;
            }
            .btn-login {
                padding: 12px;
            }
        }
    </style>
</head>
<body>

<div class="container main-container">
    <div class="row align-items-center">
        <div class="col-lg-7 col-md-12 brand-section">
            <div class="pe-lg-5">
                <span class="badge badge-custom mb-3 px-3 py-2 rounded-pill fw-bold text-uppercase">Portal JN Akademik</span>
                <h1>Selamat Datang di <br>Portal JN Akademik</h1>
                <p class="mt-3">Sistem Informasi Akademik Terpadu untuk memudahkan Civitas Akademika dalam mengelola data perkuliahan secara efisien.</p>
            </div>
        </div>

        <div class="col-lg-5 col-md-12">
            <div class="card login-card p-2">
                <div class="card-header-custom">
                    <div class="icon-box">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <h4 class="fw-bold text-accent">Login System</h4>
                    <p class="text-muted small">Gunakan NIDN/NIM dan Password Anda</p>
                </div>
                
                <div class="card-body px-4 pb-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center py-3" role="alert" style="border-radius: 12px;">
                            <i class="bi bi-exclamation-octagon-fill me-2"></i>
                            <div class="small fw-bold"><?= $error ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['status']) && $_GET['status'] == 'logged_out'): ?>
                        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center py-3" role="alert" style="border-radius: 12px; background-color: #CAE8BD; color: #1a3c15;">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <div class="small fw-bold">Berhasil keluar dari sistem.</div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">NIM / NIDN</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" name="username" class="form-control border-start-0" placeholder="Masukkan ID Anda" required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label small fw-bold">PASSWORD</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" class="form-control border-start-0" placeholder="••••••••" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 btn-login shadow-sm mb-4">
                            Masuk Sekarang <i class="bi bi-box-arrow-in-right ms-2"></i>
                        </button>

                        <div class="text-center pt-3 border-top" style="border-color: #CAE8BD !important;">
                            <p class="small text-muted mb-0">Belum memiliki akses? <br> 
                                <a href="register.php" class="fw-bold text-decoration-none" style="color: #1a3c15;">Buat Akun Disini</a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
            <p class="text-center mt-4 text-muted small">&copy; 2026 JN Akademik System. All rights reserved.</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>