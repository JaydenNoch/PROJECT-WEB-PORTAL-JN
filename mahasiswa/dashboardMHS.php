<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

// Proteksi: Hanya Mahasiswa
proteksiMHS();

$id_mhs = $_SESSION['user_id'];

// 1. Ambil Data Mahasiswa (Semester, Asal, dll)
$stmt_mhs = $pdo->prepare("SELECT * FROM mahasiswa WHERE id_mhs = ?");
$stmt_mhs->execute([$id_mhs]);
$mhs = $stmt_mhs->fetch();

// 2. Hitung IPK menggunakan fungsi dari functions.php
$ipk = hitungIPK($pdo, $id_mhs);

// 3. Hitung Total SKS yang sudah diambil (yang ada nilainya)
$stmt_sks = $pdo->prepare("
    SELECT SUM(mk.sks) as total_sks 
    FROM krs k 
    JOIN matakuliah mk ON k.id_mk = mk.id_mk 
    WHERE k.id_mhs = ? AND k.nilai_huruf IS NOT NULL
");
$stmt_sks->execute([$id_mhs]);
$total_sks = $stmt_sks->fetch()['total_sks'] ?? 0;

// 4. Ambil Daftar Mata Kuliah Semester Berjalan
$stmt_krs = $pdo->prepare("
    SELECT mk.kode_mk, mk.nama_mk, mk.sks, d.nama_dosen, k.nilai_huruf
    FROM krs k
    JOIN matakuliah mk ON k.id_mk = mk.id_mk
    JOIN dosen d ON k.id_dosen = d.id_dosen
    WHERE k.id_mhs = ? 
    ORDER BY mk.semester_mk DESC
");
$stmt_krs->execute([$id_mhs]);
$krs_aktif = $stmt_krs->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="card-body p-0">
                <div class="d-flex align-items-center">
                    <div class="bg-primary p-4 text-white">
                        <i class="bi bi-mortarboard fs-1"></i>
                    </div>
                    <div class="p-3">
                        <h6 class="text-muted small text-uppercase mb-1">IPK Kumulatif</h6>
                        <h2 class="fw-bold mb-0"><?= $ipk ?></h2>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="card-body p-0">
                <div class="d-flex align-items-center">
                    <div class="bg-success p-4 text-white">
                        <i class="bi bi-journal-check fs-1"></i>
                    </div>
                    <div class="p-3">
                        <h6 class="text-muted small text-uppercase mb-1">Total SKS Lulus</h6>
                        <h2 class="fw-bold mb-0"><?= $total_sks ?></h2>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="card-body p-0">
                <div class="d-flex align-items-center">
                    <div class="bg-info p-4 text-white">
                        <i class="bi bi-calendar3 fs-1"></i>
                    </div>
                    <div class="p-3">
                        <h6 class="text-muted small text-uppercase mb-1">Semester Aktif</h6>
                        <h2 class="fw-bold mb-0"><?= $mhs['semester_sekarang'] ?></h2>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-primary">Mata Kuliah Semester Ini</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Kode</th>
                                <th>Mata Kuliah</th>
                                <th>Dosen</th>
                                <th class="text-center">SKS</th>
                                <th class="text-center">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($krs_aktif) > 0): ?>
                                <?php foreach ($krs_aktif as $row): ?>
                                <tr>
                                    <td class="ps-4"><span class="badge bg-light text-dark border"><?= $row['kode_mk'] ?></span></td>
                                    <td class="fw-medium"><?= h($row['nama_mk']) ?></td>
                                    <td><small class="text-muted"><?= h($row['nama_dosen']) ?></small></td>
                                    <td class="text-center"><?= $row['sks'] ?></td>
                                    <td class="text-center">
                                        <span class="fw-bold <?= $row['nilai_huruf'] == 'E' ? 'text-danger' : 'text-success' ?>">
                                            <?= $row['nilai_huruf'] ?? '<span class="text-muted small">-</span>' ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        Anda belum mengambil KRS semester ini.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white text-center py-3">
                <a href="krs_pilih.php" class="btn btn-sm btn-outline-primary">Kelola KRS</a>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Informasi Akademik</h6>
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0 text-warning">
                        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                    </div>
                    <div class="ms-3">
                        <p class="small mb-0">Batas akhir pengisian KRS adalah <strong>30 Januari 2026</strong>. Pastikan Anda sudah berkonsultasi dengan Dosen Wali.</p>
                    </div>
                </div>
                <hr>
                <div class="d-grid gap-2">
                    <a href="khs.php" class="btn btn-light btn-sm text-start border">
                        <i class="bi bi-file-text me-2"></i> Lihat Hasil Studi (KHS)
                    </a>
                    <a href="cetak_kartu.php" class="btn btn-light btn-sm text-start border">
                        <i class="bi bi-printer me-2"></i> Cetak Kartu Ujian
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>