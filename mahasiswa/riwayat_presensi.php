<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

// Proteksi: Hanya Mahasiswa
proteksiMHS();

$id_mhs = $_SESSION['user_id'];

// 1. Ambil data Semester Aktif Mahasiswa
$stmt_mhs = $pdo->prepare("SELECT semester_sekarang FROM mahasiswa WHERE id_mhs = ?");
$stmt_mhs->execute([$id_mhs]);
$mhs = $stmt_mhs->fetch();
$semester_aktif = $mhs['semester_sekarang'] ?? 1;

// 2. Filter Mata Kuliah yang dipilih (Jika ada)
$selected_mk = $_GET['id_mk'] ?? '';

// 3. Ambil daftar MK yang dikontrak mahasiswa (Hapus filter semester_ambil agar fleksibel)
$stmt_list_mk = $pdo->prepare("
    SELECT DISTINCT mk.id_mk, mk.nama_mk, mk.kode_mk 
    FROM krs k
    JOIN matakuliah mk ON k.id_mk = mk.id_mk
    WHERE k.id_mhs = ?
");
$stmt_list_mk->execute([$id_mhs]);
$list_mk = $stmt_list_mk->fetchAll();

// Ambil Rekap Presensi jika MK dipilih
// 4. Ambil Rekap Presensi jika MK dipilih
$presensi = [];
if ($selected_mk) {
    // Ambil status absensi dengan JOIN ke tabel materi untuk mendapatkan pertemuan_ke
    // Kita gunakan id_mhs dan id_mk langsung agar lebih aman
    $stmt_presensi = $pdo->prepare("
        SELECT m.pertemuan_ke, p.status, p.tgl_presensi 
        FROM presensi p
        JOIN materi m ON p.id_materi = m.id_materi
        JOIN krs k ON m.id_mk = k.id_mk
        WHERE k.id_mhs = ? AND m.id_mk = ?
        ORDER BY m.pertemuan_ke ASC
    ");
    $stmt_presensi->execute([$id_mhs, $selected_mk]);
    $rows = $stmt_presensi->fetchAll();
    
    foreach ($rows as $r) {
        $presensi[$r['pertemuan_ke']] = $r;
    }
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h4 class="fw-bold"><i class="bi bi-person-check-fill me-2 text-primary"></i>Presensi Online Mahasiswa</h4>
        <p class="text-muted">Pantau kehadiran Anda pada setiap pertemuan mata kuliah semester ini.</p>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-9">
                <label class="form-label small fw-bold">Pilih Mata Kuliah</label>
                <select name="id_mk" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Pilih Mata Kuliah --</option>
                    <?php foreach ($list_mk as $mk): ?>
                        <option value="<?= $mk['id_mk'] ?>" <?= ($selected_mk == $mk['id_mk']) ? 'selected' : '' ?>>
                            <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Cek Kehadiran</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_mk): ?>
<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center d-flex flex-column justify-content-center">
                <?php 
                $hadir = 0;
                foreach($presensi as $p) { if($p['status'] == 'Hadir') $hadir++; }
                $persentase = ($hadir > 0) ? round(($hadir / 16) * 100) : 0;
                ?>
                <h6 class="text-muted mb-3">Total Kehadiran</h6>
                <div class="display-4 fw-bold text-primary"><?= $persentase ?>%</div>
                <p class="small text-muted mt-2"><?= $hadir ?> dari 16 Pertemuan</p>
                <div class="progress" style="height: 10px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $persentase ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold">Detail Kehadiran per Pertemuan</h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <?php for($i=1; $i<=16; $i++): ?>
                        <div class="col-3 col-md-2">
                            <div class="p-2 border rounded text-center <?= isset($presensi[$i]) ? 'bg-light' : '' ?>">
                                <div class="small text-muted">P-<?= $i ?></div>
                                <?php if(isset($presensi[$i])): ?>
                                    <?php 
                                    $status = $presensi[$i]['status'];
                                    $badge_class = 'bg-secondary';
                                    if($status == 'Hadir') $badge_class = 'bg-success';
                                    if($status == 'Izin' || $status == 'Sakit') $badge_class = 'bg-warning text-dark';
                                    if($status == 'Alpa') $badge_class = 'bg-danger';
                                    ?>
                                    <span class="badge <?= $badge_class ?> mt-1" style="font-size: 0.65rem;"><?= strtoupper($status) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border mt-1" style="font-size: 0.65rem;">BELUM</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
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
                        <th class="ps-4">Pertemuan</th>
                        <th>Tanggal Absen</th>
                        <th class="text-center">Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($presensi) > 0): ?>
                        <?php foreach ($presensi as $p): ?>
                        <tr>
                            <td class="ps-4 fw-bold">Pertemuan <?= $p['pertemuan_ke'] ?></td>
                            <td><?= date('d M Y, H:i', strtotime($p['tgl_presensi'])) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $p['status'] == 'Hadir' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $p['status'] ?>
                                </span>
                            </td>
                            <td class="small text-muted">Dicatat oleh Dosen Pengampu</td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">Data detail belum tersedia.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php else: ?>
    <div class="alert alert-light border text-center py-5 shadow-sm">
        <i class="bi bi-arrow-up-circle fs-1 text-primary d-block mb-3"></i>
        <h6>Silakan pilih mata kuliah di atas untuk melihat rekap kehadiran Anda.</h6>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>