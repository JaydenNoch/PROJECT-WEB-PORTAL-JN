<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

// Proteksi halaman: Hanya dosen
proteksiDosen();

$id_dosen = $_SESSION['user_id'];
$filter_mk = $_GET['id_mk'] ?? '';

// 1. Ambil daftar MK yang diampu untuk dropdown filter
$stmt_mk = $pdo->prepare("
    SELECT mk.id_mk, mk.nama_mk, mk.kode_mk 
    FROM matakuliah mk
    JOIN mk_dosen md ON mk.id_mk = md.id_mk
    WHERE md.id_dosen = ?
");
$stmt_mk->execute([$id_dosen]);
$list_mk = $stmt_mk->fetchAll();

// 2. Query utama untuk list mahasiswa
$sql = "SELECT m.nim, m.nama_lengkap, m.asal, m.semester_sekarang, mk.nama_mk, mk.kode_mk
        FROM krs k
        JOIN mahasiswa m ON k.id_mhs = m.id_mhs
        JOIN matakuliah mk ON k.id_mk = mk.id_mk
        WHERE k.id_dosen = ?";

$params = [$id_dosen];

if ($filter_mk) {
    $sql .= " AND k.id_mk = ?";
    $params[] = $filter_mk;
}

$sql .= " ORDER BY mk.kode_mk ASC, m.nim ASC";

$stmt_mhs = $pdo->prepare($sql);
$stmt_mhs->execute($params);
$mahasiswa = $stmt_mhs->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-people-fill me-2 text-primary"></i>Daftar Mahasiswa Peserta Matakuliah</h5>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm d-none d-md-block">
        <i class="bi bi-printer me-2"></i>Cetak Daftar
    </button>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-center">
            <div class="col-md-auto">
                <label class="small fw-bold text-muted">Filter Mata Kuliah:</label>
            </div>
            <div class="col-md-4">
                <select name="id_mk" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Mata Kuliah</option>
                    <?php foreach ($list_mk as $mk): ?>
                        <option value="<?= $mk['id_mk'] ?>" <?= ($filter_mk == $mk['id_mk']) ? 'selected' : '' ?>>
                            <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if($filter_mk): ?>
            <div class="col-md-auto">
                <a href="mahasiswa_list.php" class="btn btn-link btn-sm text-decoration-none text-danger">Reset</a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">No</th>
                        <th>NIM</th>
                        <th>Nama Lengkap</th>
                        <th>Mata Kuliah</th>
                        <th class="text-center">Smt</th>
                        <th>Asal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($mahasiswa) > 0): ?>
                        <?php $no = 1; foreach ($mahasiswa as $m): ?>
                        <tr>
                            <td class="ps-4 text-muted"><?= $no++ ?></td>
                            <td><span class="badge bg-light text-primary border"><?= $m['nim'] ?></span></td>
                            <td class="fw-bold"><?= h($m['nama_lengkap']) ?></td>
                            <td>
                                <small class="d-block text-muted"><?= $m['kode_mk'] ?></small>
                                <span><?= $m['nama_mk'] ?></span>
                            </td>
                            <td class="text-center"><?= $m['semester_sekarang'] ?></td>
                            <td><?= h($m['asal']) ?: '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-person-exclamation fs-1 text-muted d-block mb-2"></i>
                                <span class="text-muted">Tidak ada mahasiswa yang terdaftar di kelas Anda.</span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    #sidebar, .navbar, .card-body form, .btn-outline-secondary { display: none !important; }
    main { width: 100%; margin: 0; padding: 0; }
    .card { border: none !important; shadow: none !important; }
}
</style>

<?php include '../includes/footer.php'; ?>