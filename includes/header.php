<?php
// Pastikan auth_check.php sudah di-include di file utama yang memanggil header ini
// agar variabel session tersedia.
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Akademik - <?= $_SESSION['role'] == 'dosen' ? 'Dosen' : 'Mahasiswa' ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #ECFAE5; /* Background Utama */
        }

        /* Sidebar Styling */
        .sidebar { 
            min-height: 100vh; 
            background-color: #DDF6D2; /* Card/Section Color */
            transition: all 0.3s; 
            border-right: 1px solid #CAE8BD;
        }

        .nav-link { 
            color: #4a6344; 
            margin-bottom: 8px; 
            font-weight: 500;
            padding: 12px 15px;
            transition: all 0.2s;
        }

        .nav-link i {
            color: #1a3c15;
            font-size: 1.1rem;
        }

        .nav-link:hover { 
            color: #1a3c15; 
            background-color: #CAE8BD; 
            border-radius: 12px; 
            transform: translateX(5px);
        }

        .nav-link.active { 
            color: #1a3c15 !important; 
            background-color: #B0DB9C !important; 
            border-radius: 12px; 
            font-weight: 700;
        }

        .navbar-brand-custom { 
            font-weight: 800; 
            letter-spacing: 1.5px; 
            color: #1a3c15 !important;
        }

        /* Navbar Mobile */
        .navbar-mobile {
            background-color: #B0DB9C !important;
            border-bottom: 1px solid #CAE8BD;
        }

        /* Main Content */
        main { 
            background: #ECFAE5; 
            min-height: 100vh; 
        }

        .welcome-card {
            background: #DDF6D2;
            border: none;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
            border-left: 6px solid #B0DB9C;
        }

        .badge-date {
            background-color: #ffffff;
            color: #1a3c15;
            border: 1px solid #CAE8BD;
            border-radius: 10px;
            font-weight: 600;
        }

        hr.sidebar-divider {
            border-top: 1px solid #CAE8BD;
            opacity: 1;
        }

        .text-logout {
            color: #d63031 !important;
        }

        .text-logout:hover {
            background-color: #ffeaea !important;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-mobile sticky-top shadow-sm d-md-none">
    <div class="container-fluid">
        <a class="navbar-brand navbar-brand-custom" href="#">JN PORTAL</a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar">
            <span class="bi bi-list text-dark fs-1"></span>
        </button>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block sidebar collapse p-3">
            <div class="position-sticky">
                <div class="text-center mb-4 d-none d-md-block">
                    <h5 class="navbar-brand-custom mt-3">JN PORTAL</h5>
                    <hr class="sidebar-divider">
                </div>

                <div class="mb-3 px-2">
                    <small class="text-uppercase fw-bold text-muted small" style="letter-spacing: 1px;">Menu Utama</small>
                </div>

                <?php 
                if ($_SESSION['role'] == 'dosen') {
                    include 'sidebar_dosen.php';
                } else {
                    include 'sidebar_mhs.php';
                }
                ?>
                
                <hr class="sidebar-divider">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link text-logout" href="javascript:void(0)" onclick="confirmLogout()">
                            <i class="bi bi-box-arrow-left me-2 text-danger"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="welcome-card d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1" style="color: #1a3c15;">Selamat Datang, <?= $_SESSION['nama'] ?>! 👋</h4>
                    <p class="text-muted mb-0 fw-medium">
                        <span class="badge" style="background-color: #CAE8BD; color: #1a3c15;"><?= strtoupper($_SESSION['role']) ?></span> 
                        <span class="ms-2">ID: <?= $_SESSION['id_num'] ?></span>
                    </p>
                </div>
                <div class="d-none d-md-block">
                    <span class="badge badge-date p-2">
                        <i class="bi bi-calendar3 me-2 text-success"></i> <?= date('d M Y') ?>
                    </span>
                </div>
            </div>
