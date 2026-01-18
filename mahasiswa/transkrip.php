<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

// Proteksi: Hanya Mahasiswa
proteksiMHS();

$id_mhs = $_SESSION['user_id'];

// 1. Ambil Data Mahasiswa
$stmt_mhs = $pdo->prepare("SELECT nim, nama_lengkap, asal FROM mahasiswa WHERE id_mhs = ?");
$stmt_mhs->execute([$id_mhs]);
$mhs = $stmt_mhs->fetch();

// 2. Ambil Seluruh Nilai dari Semua Semester
$stmt_transkrip = $pdo->prepare("
    SELECT mk.kode_mk, mk.nama_mk, mk.sks, k.semester_ambil, k.nilai_huruf, k.bobot
    FROM krs k
    JOIN matakuliah mk ON k.id_mk = mk.id_mk
    WHERE k.id_mhs = ? AND k.nilai_huruf IS NOT NULL
    ORDER BY k.semester_ambil ASC, mk.kode_mk ASC
");
$stmt_transkrip->execute([$id_mhs]);
$data_transkrip = $stmt_transkrip->fetchAll();

// 3. Hitung Statistik Kumulatif
$total_sks = 0;
$total_poin = 0;
foreach ($data_transkrip as $row) {
    $total_sks += $row['sks'];
    $total_poin += ($row['bobot'] * $row['sks']);
}
$ipk = ($total_sks > 0) ? number_format($total_poin / $total_sks, 2) : "0.00";

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <h4 class="fw-bold mb-0"><i class="bi bi-file-earmark-bar-graph-fill me-2 text-primary"></i>Transkrip Nilai Kumulatif</h4>
    <button onclick="window.print()" class="btn btn-outline-secondary">
        <i class="bi bi-printer me-2"></i>Cetak Transkrip
    </button>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row align-items-center mb-4 border-bottom pb-3">
            <div class="col-md-8">
                <h5 class="fw-bold text-uppercase mb-1"><?= h($mhs['nama_lengkap']) ?></h5>
                <p class="text-muted mb-0">NIM: <?= $mhs['nim'] ?> | Program Studi: <?= h($mhs['asal']) ?></p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <div class="p-2 border rounded bg-light">
                    <small class="d-block text-muted text-uppercase" style="font-size: 0.7rem;">IPK Kumulatif</small>
                    <h3 class="fw-bold mb-0 text-primary"><?= $ipk ?></h3>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light text-center small">
                    <tr>
                        <th width="50">NO</th>
                        <th width="120">KODE</th>
                        <th>MATA KULIAH</th>
                        <th width="60">SKS</th>
                        <th width="60">SMT</th>
                        <th width="80">NILAI</th>
                        <th width="80">BOBOT</th>
                        <th width="100">POIN</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php if (count($data_transkrip) > 0): ?>
                        <?php $no=1; foreach ($data_transkrip as $row): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="text-center"><?= $row['kode_mk'] ?></td>
                            <td><?= h($row['nama_mk']) ?></td>
                            <td class="text-center"><?= $row['sks'] ?></td>
                            <td class="text-center"><?= $row['semester_ambil'] ?></td>
                            <td class="text-center fw-bold"><?= $row['nilai_huruf'] ?></td>
                            <td class="text-center"><?= number_format($row['bobot'], 1) ?></td>
                            <td class="text-center"><?= number_format($row['bobot'] * $row['sks'], 1) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold">
                            <td colspan="3" class="text-end">TOTAL KUMULATIF</td>
                            <td class="text-center"><?= $total_sks ?></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="text-center"><?= number_format($total_poin, 1) ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted fst-italic">Belum ada data nilai yang dipublikasi.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <table class="table table-sm table-borderless x-small">
                    <tr><td width="150">Total SKS Diperoleh</td><td>: <?= $total_sks ?> SKS</td></tr>
                    <tr><td>Total Poin (N x K)</td><td>: <?= number_format($total_poin, 1) ?></td></tr>
                    <tr><td>Predikat Kelulusan</td><td>: 
                        <?php 
                            if($ipk >= 3.51) echo "Dengan Pujian (Cum Laude)";
                            elseif($ipk >= 3.01) echo "Sangat Memuaskan";
                            elseif($ipk >= 2.76) echo "Memuaskan";
                            else echo "-";
                        ?>
                    </td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
.x-small { font-size: 0.85rem; }
@media print {
    #sidebar, .navbar, .d-print-none, .breadcrumb { display: none !important; }
    main { width: 100%; margin: 0; padding: 0; }
    .card { border: none !important; }
    .table th { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
}
</style>

<?php include '../includes/footer.php'; ?>