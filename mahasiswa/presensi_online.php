<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

proteksiMHS();
$id_mhs = $_SESSION['user_id'];
$message = "";

// --- PROSES INPUT PRESENSI ---
if (isset($_POST['absen_sekarang'])) {
    $id_materi = $_POST['id_materi'];
    $cek = $pdo->prepare("SELECT id_presensi FROM presensi WHERE id_materi = ? AND id_mhs = ?");
    $cek->execute([$id_materi, $id_mhs]);
    
    if ($cek->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO presensi (id_materi, id_mhs, tgl_presensi, status) VALUES (?, ?, NOW(), 'Hadir')");
        if ($stmt->execute([$id_materi, $id_mhs])) {
            $message = "<div class='alert alert-success shadow-sm'><i class='bi bi-check-circle-fill me-2'></i> Berhasil! Kehadiran Anda hari ini telah dicatat.</div>";
        }
    }
}

// --- LOGIKA OTOMATIS: MENCARI SESI AKTIF DARI SEMUA MK MAHASISWA ---
$stmt_sesi = $pdo->prepare("
    SELECT m.*, mk.nama_mk, mk.kode_mk 
    FROM materi m
    JOIN matakuliah mk ON m.id_mk = mk.id_mk
    JOIN krs k ON mk.id_mk = k.id_mk
    WHERE k.id_mhs = ? AND m.is_presensi_open = 1
    ORDER BY m.id_materi DESC
");
$stmt_sesi->execute([$id_mhs]);
$daftar_sesi_aktif = $stmt_sesi->fetchAll();

// --- AMBIL SEMUA REKAP ABSEN MAHASISWA ---
$stmt_rekap = $pdo->prepare("SELECT id_materi FROM presensi WHERE id_mhs = ?");
$stmt_rekap->execute([$id_mhs]);
$sudah_absen = $stmt_rekap->fetchAll(PDO::FETCH_COLUMN, 0);

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h4 class="fw-bold"><i class="bi bi- megaphone-fill me-2 text-primary"></i>Presensi Hari Ini</h4>
        <p class="text-muted">Semua sesi perkuliahan yang sedang berlangsung akan muncul di sini secara otomatis.</p>
        <?= $message ?>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <h6 class="fw-bold text-danger mb-3 px-1">
            <span class="spinner-grow spinner-grow-sm me-2" role="status"></span>
            SESI PERKULIAHAN AKTIF
        </h6>

        <?php if (count($daftar_sesi_aktif) > 0): ?>
            <div class="row g-3">
                <?php foreach ($daftar_sesi_aktif as $s): ?>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm border-start border-4 <?= in_array($s['id_materi'], $sudah_absen) ? 'border-success' : 'border-primary' ?> h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span class="badge bg-soft-primary text-primary mb-2"><?= $s['kode_mk'] ?></span>
                                    <span class="small text-muted">Pertemuan <?= $s['pertemuan_ke'] ?></span>
                                </div>
                                <h5 class="fw-bold mb-1"><?= h($s['nama_mk']) ?></h5>
                                <p class="text-muted small mb-3"><?= h($s['judul_materi']) ?></p>
                                
                                <div class="d-flex gap-2">
                                    <a href="../uploads/materi/<?= $s['nama_file'] ?>" class="btn btn-sm btn-light border" target="_blank">
                                        <i class="bi bi-download me-1"></i> Materi
                                    </a>

                                    <?php if (in_array($s['id_materi'], $sudah_absen)): ?>
                                        <button class="btn btn-sm btn-success disabled w-100">
                                            <i class="bi bi-check-circle-fill me-1"></i> Terabsen
                                        </button>
                                    <?php else: ?>
                                        <form method="POST" class="w-100">
                                            <input type="hidden" name="id_materi" value="<?= $s['id_materi'] ?>">
                                            <button type="submit" name="absen_sekarang" class="btn btn-sm btn-primary w-100 shadow-sm">
                                                <i class="bi bi-fingerprint me-1"></i> Klik Hadir
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm py-5 text-center">
                <div class="card-body text-muted">
                    <i class="bi bi-calendar-x fs-1 d-block mb-3 opacity-25"></i>
                    <h5>Tidak ada jadwal aktif saat ini.</h5>
                    <p class="small mb-0">Hubungi dosen jika sesi presensi belum dibuka.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.bg-soft-primary { background-color: rgba(13, 110, 253, 0.1); }
</style>

<?php include '../includes/footer.php'; ?>