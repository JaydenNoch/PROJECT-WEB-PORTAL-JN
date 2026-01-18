<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

proteksiMHS();
$id_mhs = $_SESSION['user_id'];

// 1. Ambil Data Mahasiswa
$stmt_mhs = $pdo->prepare("SELECT * FROM mahasiswa WHERE id_mhs = ?");
$stmt_mhs->execute([$id_mhs]);
$mhs = $stmt_mhs->fetch();

// 2. Ambil Daftar MK
$stmt_krs = $pdo->prepare("
    SELECT mk.kode_mk, mk.nama_mk, mk.sks, d.nama_dosen
    FROM krs k
    JOIN matakuliah mk ON k.id_mk = mk.id_mk
    JOIN dosen d ON k.id_dosen = d.id_dosen
    WHERE k.id_mhs = ? 
");
$stmt_krs->execute([$id_mhs]);
$data_krs = $stmt_krs->fetchAll();

include '../includes/header.php';
?>

<div class="mb-4">
    <div class="alert alert-info border-0 shadow-sm d-flex justify-content-between align-items-center">
        <span><i class="bi bi-info-circle me-2"></i>Klik tombol di samping untuk membuka format laporan siap cetak.</span>
        <a href="cetak_sekarang.php" target="_blank" class="btn btn-primary btn-sm">
            <i class="bi bi-printer me-2"></i>Cetak Sekarang
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <div class="card-body">
        <div class="row align-items-center mb-4 border-bottom pb-3">
            <div class="col-2 text-center">
                <i class="bi bi-mortarboard-fill text-primary" style="font-size: 3rem;"></i>
            </div>
            <div class="col-8 text-center">
                <h4 class="fw-bold mb-0">UNIVERSITAS AHMAD DAHLAN</h4>
                <p class="mb-0 text-uppercase">Kartu Peserta Ujian Akhir Semester (UAS)</p>
            </div>
            <div class="col-2 text-end">
                <div class="border p-2 text-center small fw-bold" style="height: 100px; width: 80px; display: inline-block; line-height: 80px;">3 x 4</div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <table class="table table-borderless table-sm small">
                    <tr><td width="80">NAMA</td><td>: <strong><?= h($mhs['nama_lengkap']) ?></strong></td></tr>
                    <tr><td>NIM</td><td>: <?= $mhs['nim'] ?></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-borderless table-sm small">
                    <tr><td width="80">SEMESTER</td><td>: <?= $mhs['semester_sekarang'] ?></td></tr>
                    <tr><td>PRODI</td><td>: <?= h($mhs['asal']) ?></td></tr>
                </table>
            </div>
        </div>

        <table class="table table-bordered text-center small">
            <thead class="bg-light">
                <tr>
                    <th>NO</th>
                    <th>KODE</th>
                    <th>MATA KULIAH</th>
                    <th>SKS</th>
                    <th>DOSEN</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($data_krs as $row): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $row['kode_mk'] ?></td>
                    <td class="text-start"><?= $row['nama_mk'] ?></td>
                    <td><?= $row['sks'] ?></td>
                    <td class="text-start"><?= $row['nama_dosen'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>