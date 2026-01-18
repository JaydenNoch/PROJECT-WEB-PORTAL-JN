<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

// Proteksi: Hanya Mahasiswa
proteksiMHS();

$id_mhs = $_SESSION['user_id'];

// 1. Ambil pilihan semester dari URL (default ke semester terbaru mahasiswa)
$stmt_smt = $pdo->prepare("SELECT MAX(semester_ambil) FROM krs WHERE id_mhs = ?");
$stmt_smt->execute([$id_mhs]);
$max_smt = $stmt_smt->fetchColumn();

// Jika di database ada semester 0, maka max_smt akan 0. 
// Kita pastikan selected_smt bisa menangkap angka 0 tersebut.
$selected_smt = isset($_GET['semester']) ? $_GET['semester'] : $max_smt;

// 2. Ambil data nilai untuk semester yang dipilih
$stmt_khs = $pdo->prepare("
    SELECT mk.kode_mk, mk.nama_mk, mk.sks, k.nilai_angka, k.nilai_huruf, k.bobot
    FROM krs k
    JOIN matakuliah mk ON k.id_mk = mk.id_mk
    WHERE k.id_mhs = ? AND k.semester_ambil = ?
");
$stmt_khs->execute([$id_mhs, $selected_smt]);
$data_khs = $stmt_khs->fetchAll();

// 3. Hitung IPS (Indeks Prestasi Semester)
$total_bobot_sks = 0;
$total_sks = 0;
foreach ($data_khs as $row) {
    if ($row['nilai_huruf'] !== null) {
        $total_bobot_sks += ($row['bobot'] * $row['sks']);
        $total_sks += $row['sks'];
    }
}
$ips = ($total_sks > 0) ? number_format($total_bobot_sks / $total_sks, 2) : "0.00";

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-mortarboard-fill me-2 text-primary"></i>Kartu Hasil Studi (KHS)</h4>
    <form method="GET" class="d-flex gap-2">
        <select name="semester" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php for($i=1; $i<=$max_smt; $i++): ?>
                <option value="<?= $i ?>" <?= ($selected_smt == $i) ? 'selected' : '' ?>>Semester <?= $i ?></option>
            <?php endfor; ?>
        </select>
    </form>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body d-flex justify-content-between align-items-center px-4">
                <div>
                    <p class="mb-0 opacity-75 small">Indeks Prestasi Semester (IPS)</p>
                    <h1 class="fw-bold mb-0"><?= $ips ?></h1>
                </div>
                <div class="text-end">
                    <p class="mb-0 opacity-75 small">Total SKS Diambil</p>
                    <h3 class="fw-bold mb-0"><?= $total_sks ?> SKS</h3>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">No</th>
                        <th>Kode</th>
                        <th>Mata Kuliah</th>
                        <th class="text-center">SKS</th>
                        <th class="text-center">Nilai Angka</th>
                        <th class="text-center">Nilai Huruf</th>
                        <th class="text-center">Bobot</th>
                        <th class="text-center">Poin (SKS x B)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($data_khs) > 0): ?>
                        <?php $no=1; foreach ($data_khs as $row): ?>
                        <tr>
                            <td class="ps-4"><?= $no++ ?></td>
                            <td><span class="badge bg-light text-dark border"><?= $row['kode_mk'] ?></span></td>
                            <td class="fw-medium"><?= h($row['nama_mk']) ?></td>
                            <td class="text-center"><?= $row['sks'] ?></td>
                            <td class="text-center"><?= $row['nilai_angka'] ?? '-' ?></td>
                            <td class="text-center">
                                <span class="fw-bold <?= ($row['nilai_huruf'] == 'E' || $row['nilai_huruf'] == 'D') ? 'text-danger' : 'text-dark' ?>">
                                    <?= $row['nilai_huruf'] ?? '-' ?>
                                </span>
                            </td>
                            <td class="text-center"><?= number_format($row['bobot'], 1) ?></td>
                            <td class="text-center fw-bold">
                                <?= number_format($row['bobot'] * $row['sks'], 1) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">Data nilai untuk semester ini tidak ditemukan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-4 text-end d-print-none">
    <button onclick="window.print()" class="btn btn-outline-secondary">
        <i class="bi bi-printer me-2"></i>Cetak KHS
    </button>
</div>

<style>
@media print {
    #sidebar, .navbar, .d-print-none, form { display: none !important; }
    main { width: 100%; margin: 0; padding: 0; }
    .card { border: 1px solid #dee2e6 !important; box-shadow: none !important; }
}
</style>

<?php include '../includes/footer.php'; ?>