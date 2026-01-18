<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

proteksiDosen();

$id_dosen = $_SESSION['user_id'];

$stmt_mk = $pdo->prepare("SELECT COUNT(*) FROM mk_dosen WHERE id_dosen = ?");
$stmt_mk->execute([$id_dosen]);
$total_mk = $stmt_mk->fetchColumn();

$stmt_mhs = $pdo->prepare("SELECT COUNT(DISTINCT id_mhs) FROM krs WHERE id_dosen = ?");
$stmt_mhs->execute([$id_dosen]);
$total_mhs = $stmt_mhs->fetchColumn();

$stmt_list = $pdo->prepare("
    SELECT mk.kode_mk, mk.nama_mk, mk.sks, 
    (SELECT COUNT(*) FROM krs WHERE id_mk = mk.id_mk AND id_dosen = ?) as jml_mhs
    FROM matakuliah mk
    JOIN mk_dosen md ON mk.id_mk = md.id_mk
    WHERE md.id_dosen = ?
");
$stmt_list->execute([$id_dosen, $id_dosen]);
$list_mk = $stmt_list->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-2" style="font-size: 0.8rem; opacity: 0.8;">Mata Kuliah Diampu</h6>
                        <h2 class="fw-bold mb-0"><?= $total_mk ?></h2>
                    </div>
                    <div class="icon-shape bg-white text-primary rounded-circle p-3">
                        <i class="bi bi-journal-bookmark-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm bg-success text-white">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-2" style="font-size: 0.8rem; opacity: 0.8;">Total Mahasiswa</h6>
                        <h2 class="fw-bold mb-0"><?= $total_mhs ?></h2>
                    </div>
                    <div class="icon-shape bg-white text-success rounded-circle p-3">
                        <i class="bi bi-people-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm bg-warning text-dark">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-2" style="font-size: 0.8rem; opacity: 0.8;">Tanggal Hari Ini</h6>
                        <h5 class="fw-bold mb-0"><?= tgl_indo(date('Y-m-d')) ?></h5>
                    </div>
                    <div class="icon-shape bg-white text-warning rounded-circle p-3">
                        <i class="bi bi-calendar-event fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-2">
    <div class="col-12 col-xl-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-primary">Daftar Mata Kuliah Semester Ini</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Kode MK</th>
                                <th>Nama Mata Kuliah</th>
                                <th class="text-center">SKS</th>
                                <th class="text-center">Jumlah Mhs</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($list_mk) > 0): ?>
                                <?php foreach ($list_mk as $mk): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?= $mk['kode_mk'] ?></span></td>
                                    <td class="fw-medium"><?= $mk['nama_mk'] ?></td>
                                    <td class="text-center"><?= $mk['sks'] ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-info text-dark"><?= $mk['jml_mhs'] ?> Orang</span>
                                    </td>
                                    <td class="text-center">
                                        <a href="mahasiswa_list.php?kode=<?= $mk['kode_mk'] ?>" class="btn btn-sm btn-outline-primary">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada mata kuliah yang diambil.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-center p-4">
                <img src="../assets/img/default.jpg" class="rounded-circle mb-3 border p-1" width="100" height="100" style="object-fit: cover;">
                <h5 class="fw-bold mb-1"><?= $_SESSION['nama'] ?></h5>
                <p class="text-muted small mb-3">NIDN: <?= $_SESSION['id_num'] ?></p>
                <a href="profil_dosen.php" class="btn btn-sm btn-primary w-100">Edit Profil</a>
            </div>
        </div>
        
        <div class="alert alert-info border-0 shadow-sm">
            <h6 class="fw-bold"><i class="bi bi-info-circle me-2"></i>Informasi Dosen</h6>
            <p class="small mb-0">Jangan lupa untuk melakukan presensi setiap selesai pertemuan perkuliahan. Batas input nilai akhir adalah 2 minggu setelah UAS selesai.</p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>