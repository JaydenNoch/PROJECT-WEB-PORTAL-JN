<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

// Proteksi: Hanya Mahasiswa
proteksiMHS();

$id_mhs = $_SESSION['user_id'];

// 1. Ambil Data Mahasiswa & Semester Aktif
$stmt_mhs = $pdo->prepare("SELECT semester_sekarang FROM mahasiswa WHERE id_mhs = ?");
$stmt_mhs->execute([$id_mhs]);
$mhs = $stmt_mhs->fetch();
$semester_aktif = $mhs['semester_sekarang'] ?? 1;

// 2. Ambil SKS yang SUDAH diambil semester ini
$stmt_sks_now = $pdo->prepare("
    SELECT SUM(mk.sks) as total 
    FROM krs k 
    JOIN matakuliah mk ON k.id_mk = mk.id_mk 
    WHERE k.id_mhs = ? AND k.semester_ambil = ?
");
$stmt_sks_now->execute([$id_mhs, $semester_aktif]);
$stmt_sks = $pdo->prepare("SELECT SUM(mk.sks) as total FROM krs k JOIN matakuliah mk ON k.id_mk = mk.id_mk WHERE k.id_mhs = ?");
$stmt_sks->execute([$id_mhs]);
$sks_terpakai = $stmt_sks->fetch()['total'] ?? 0;
$max_sks = 24;

// 3. Ambil Daftar MK yang tersedia (Yang sudah ada Dosennya)
// Kita gunakan LEFT JOIN ke krs untuk mengecek apakah mahasiswa sudah mengambil MK tersebut
$query_katalog = "
    SELECT mk.id_mk, mk.kode_mk, mk.nama_mk, mk.sks, mk.semester_mk, 
           d.id_dosen, d.nama_dosen,
           (SELECT id_krs FROM krs WHERE id_mhs = ? AND id_mk = mk.id_mk AND semester_ambil = ?) as sudah_ambil
    FROM matakuliah mk
    JOIN mk_dosen md ON mk.id_mk = md.id_mk
    JOIN dosen d ON md.id_dosen = d.id_dosen
    ORDER BY mk.semester_mk ASC, mk.nama_mk ASC
";
$stmt_katalog = $pdo->prepare($query_katalog);
$stmt_katalog->execute([$id_mhs, $semester_aktif]);
$katalog = $stmt_katalog->fetchAll();

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h4 class="fw-bold"><i class="bi bi-file-earmark-plus-fill me-2 text-primary"></i>Pemilihan KRS Online</h4>
        <p class="text-muted small">Silakan pilih mata kuliah yang tersedia untuk Semester <?= $semester_aktif ?>.</p>
    </div>
    <div class="col-md-4 text-md-end">
        <div class="card border-0 shadow-sm bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">SKS Terpakai / Maksimal</small>
                <h5 class="fw-bold mb-0 <?= $sks_terpakai > $max_sks ? 'text-danger' : 'text-primary' ?>">
                    <?= $sks_terpakai ?> / <?= $max_sks ?> SKS
                </h5>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="m-0 fw-bold text-dark">Katalog Mata Kuliah Tersedia</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode</th>
                        <th>Mata Kuliah</th>
                        <th class="text-center">SKS</th>
                        <th class="text-center">Smt</th>
                        <th>Dosen Pengampu</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($katalog) > 0): ?>
                        <?php foreach ($katalog as $row): ?>
                        <tr>
                            <td class="ps-4">
                                <span class="badge bg-light text-dark border"><?= $row['kode_mk'] ?></span>
                            </td>
                            <td>
                                <div class="fw-bold"><?= h($row['nama_mk']) ?></div>
                            </td>
                            <td class="text-center"><?= $row['sks'] ?></td>
                            <td class="text-center"><?= $row['semester_mk'] ?></td>
                            <td>
                                <small class="text-muted"><i class="bi bi-person me-1"></i><?= h($row['nama_dosen']) ?></small>
                            </td>
                            <td class="text-center">
                                <?php if ($row['sudah_ambil']): ?>
                                    <button class="btn btn-sm btn-secondary disabled" disabled>
                                        <i class="bi bi-check2-all"></i> Terpilih
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-primary btn-pilih" 
                                            data-mk="<?= $row['id_mk'] ?>" 
                                            data-dosen="<?= $row['id_dosen'] ?>"
                                            data-sks="<?= $row['sks'] ?>">
                                        <i class="bi bi-plus-lg"></i> Ambil
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                Belum ada mata kuliah yang dibuka oleh dosen pengampu.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('.btn-pilih').click(function() {
        const btn = $(this);
        const id_mk = btn.data('mk');
        const id_dosen = btn.data('dosen');
        const sks_mk = btn.data('sks');
        const current_sks = <?= $sks_terpakai ?>;
        const max_sks = <?= $max_sks ?>;

        // Validasi SKS di sisi Client
        if ((current_sks + sks_mk) > max_sks) {
            Swal.fire({
                icon: 'error',
                title: 'Batas SKS Terlampaui',
                text: 'Maksimal pengambilan adalah ' + max_sks + ' SKS.'
            });
            return;
        }

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: '../api/krs.php',
            type: 'POST',
            data: {
                id_mk: id_mk,
                id_dosen: id_dosen,
                semester_ambil: <?= $semester_aktif ?>
            },
            success: function(res) {
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    btn.prop('disabled', false).html('<i class="bi bi-plus-lg"></i> Ambil');
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="bi bi-plus-lg"></i> Ambil');
                Swal.fire('Error', 'Terjadi kesalahan sistem.', 'error');
            }
        });
    });
});
</script>