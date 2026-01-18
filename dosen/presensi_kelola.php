<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

proteksiDosen();
$id_dosen = $_SESSION['user_id'];

// 1. Ambil daftar MK
$stmt_mk = $pdo->prepare("
    SELECT mk.id_mk, mk.nama_mk, mk.kode_mk 
    FROM matakuliah mk
    JOIN mk_dosen md ON mk.id_mk = md.id_mk
    WHERE md.id_dosen = ?
");
$stmt_mk->execute([$id_dosen]);
$list_mk = $stmt_mk->fetchAll();

$selected_mk = $_GET['id_mk'] ?? '';
$pertemuan   = $_GET['pertemuan'] ?? '';

$mahasiswa = [];
if ($selected_mk && $pertemuan) {
    if ($pertemuan === 'semua') {
        $stmt_mhs = $pdo->prepare("
            SELECT m.id_mhs, m.nim, m.nama_lengkap
            FROM krs k
            JOIN mahasiswa m ON k.id_mhs = m.id_mhs
            WHERE k.id_mk = ? AND k.id_dosen = ?
            ORDER BY m.nim ASC
        ");
        $stmt_mhs->execute([$selected_mk, $id_dosen]);
        $mahasiswa = $stmt_mhs->fetchAll();
    } else {
        $stmt_materi = $pdo->prepare("SELECT id_materi FROM materi WHERE id_mk = ? AND pertemuan_ke = ?");
        $stmt_materi->execute([$selected_mk, $pertemuan]);
        $id_materi = $stmt_materi->fetchColumn();

        $stmt_mhs = $pdo->prepare("
            SELECT m.id_mhs, m.nim, m.nama_lengkap,
                (SELECT status FROM presensi WHERE id_mhs = m.id_mhs AND id_materi = ? LIMIT 1) as status_absen
            FROM krs k
            JOIN mahasiswa m ON k.id_mhs = m.id_mhs
            WHERE k.id_mk = ? AND k.id_dosen = ?
            ORDER BY m.nim ASC
        ");
        $stmt_mhs->execute([$id_materi, $selected_mk, $id_dosen]);
        $mahasiswa = $stmt_mhs->fetchAll();
    }
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="fw-bold"><i class="bi bi-calendar-check me-2 text-primary"></i>Monitoring Presensi</h4>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <label class="form-label small fw-bold">Mata Kuliah</label>
                <select name="id_mk" class="form-select" required>
                    <option value="">-- Pilih Mata Kuliah --</option>
                    <?php foreach ($list_mk as $mk): ?>
                        <option value="<?= $mk['id_mk'] ?>" <?= ($selected_mk == $mk['id_mk']) ? 'selected' : '' ?>>
                            <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Pertemuan Ke-</label>
                <select name="pertemuan" class="form-select" required>
                    <option value="">-- Pilih --</option>
                    <option value="semua" <?= ($pertemuan == 'semua') ? 'selected' : '' ?>>-- Semua Pertemuan --</option>
                    <?php for($i=1; $i<=16; $i++): ?>
                        <option value="<?= $i ?>" <?= ($pertemuan == $i) ? 'selected' : '' ?>>Pertemuan <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-2"></i>Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_mk && $pertemuan): ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 fw-bold text-primary">
            <?= ($pertemuan === 'semua') ? 'Rekap Presensi (Pertemuan 1-16)' : 'Daftar Hadir Pertemuan ' . $pertemuan ?>
        </h6>
        <a href="export_excel.php?id_mk=<?= $selected_mk ?>&pertemuan=<?= $pertemuan ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-2"></i>Export Excel
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle small">
                <thead class="table-light text-center">
                    <?php if ($pertemuan === 'semua'): ?>
                        <tr>
                            <th rowspan="2">No</th>
                            <th rowspan="2">Mahasiswa</th>
                            <th colspan="16">Pertemuan</th>
                        </tr>
                        <tr>
                            <?php for($i=1; $i<=16; $i++) echo "<th>$i</th>"; ?>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <th width="50">No</th>
                            <th>Mahasiswa</th>
                            <th>Status Kehadiran</th>
                        </tr>
                    <?php endif; ?>
                </thead>
                <tbody>
                    <?php if (count($mahasiswa) > 0): ?>
                        <?php $no = 1; foreach ($mahasiswa as $m): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td>
                                <strong><?= h($m['nama_lengkap']) ?></strong><br>
                                <small class="text-muted"><?= $m['nim'] ?></small>
                            </td>
                            
                            <?php if ($pertemuan === 'semua'): ?>
                                <?php for($i=1; $i<=16; $i++): 
                                    $stmt_check = $pdo->prepare("
                                        SELECT status FROM presensi p
                                        JOIN materi mt ON p.id_materi = mt.id_materi
                                        WHERE p.id_mhs = ? AND mt.id_mk = ? AND mt.pertemuan_ke = ?
                                    ");
                                    $stmt_check->execute([$m['id_mhs'], $selected_mk, $i]);
                                    $s = $stmt_check->fetchColumn();
                                    
                                    $color = "";
                                    if($s == 'Hadir') $color = "text-success";
                                    elseif($s == 'Alpa') $color = "text-danger";
                                    elseif($s) $color = "text-warning";
                                ?>
                                <td class="text-center fw-bold <?= $color ?>">
                                    <?= ($s) ? substr($s, 0, 1) : '-' ?>
                                </td>
                                <?php endfor; ?>
                            <?php else: ?>
                                <td class="text-center">
                                    <span class="badge <?= ($m['status_absen'] == 'Hadir') ? 'bg-success' : 'bg-secondary' ?> p-2 w-75">
                                        <?= ($m['status_absen']) ? strtoupper($m['status_absen']) : 'BELUM ABSEN' ?>
                                    </span>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>