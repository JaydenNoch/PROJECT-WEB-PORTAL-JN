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

// 2. Ambil Daftar MK yang dikontrak (Gunakan LEFT JOIN agar tidak hilang jika data dosen/relasi belum lengkap)
$stmt_krs = $pdo->prepare("
    SELECT 
        k.id_krs, 
        mk.kode_mk, 
        mk.nama_mk, 
        mk.sks, 
        mk.semester_mk, 
        COALESCE(d.nama_dosen, 'Belum Ditentukan') as nama_dosen
    FROM krs k
    JOIN matakuliah mk ON k.id_mk = mk.id_mk
    LEFT JOIN mk_dosen md ON mk.id_mk = md.id_mk
    LEFT JOIN dosen d ON md.id_dosen = d.id_dosen
    WHERE k.id_mhs = ?
    GROUP BY mk.id_mk
    ORDER BY mk.kode_mk ASC
");
$stmt_krs->execute([$id_mhs]); // Hapus filter semester_aktif dulu untuk memastikan data muncul
$data_krs = $stmt_krs->fetchAll();

// 3. Hitung Total SKS
$total_sks = 0;
foreach ($data_krs as $row) {
    $total_sks += $row['sks'];
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-file-earmark-text-fill me-2 text-primary"></i>KRS Aktif</h4>
        <p class="text-muted small mb-0">Daftar mata kuliah yang Anda kontrak pada Semester <?= $semester_aktif ?></p>
    </div>
    <div class="d-none d-md-block">
        <a href="krs_pilih.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-2"></i>Tambah/Ubah KRS
        </a>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm border-start border-primary border-4">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small">Total Beban Studi</span>
                    <h3 class="fw-bold mb-0 text-primary"><?= $total_sks ?> <span class="fs-6 text-muted fw-normal">SKS</span></h3>
                </div>
                <div class="text-end">
                    <span class="badge bg-soft-primary text-primary border border-primary px-3 py-2">
                        Status: Terverifikasi
                    </span>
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
                        <th class="ps-4" width="60">No</th>
                        <th width="120">Kode</th>
                        <th>Mata Kuliah</th>
                        <th class="text-center">SKS</th>
                        <th class="text-center">Smt MK</th>
                        <th>Dosen Pengampu</th>
                        <th class="text-center d-print-none">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($data_krs) > 0): ?>
                        <?php $no = 1; foreach ($data_krs as $row): ?>
                        <tr>
                            <td class="ps-4 text-muted"><?= $no++ ?></td>
                            <td><span class="badge bg-light text-dark border fw-medium"><?= $row['kode_mk'] ?></span></td>
                            <td>
                                <div class="fw-bold"><?= h($row['nama_mk']) ?></div>
                            </td>
                            <td class="text-center"><?= $row['sks'] ?></td>
                            <td class="text-center"><?= $row['semester_mk'] ?></td>
                            <td>
                                <div class="small fw-medium"><?= h($row['nama_dosen']) ?></div>
                            </td>
                            <td class="text-center d-print-none">
                                <button class="btn btn-sm btn-outline-danger border-0 btn-drop" data-id="<?= $row['id_krs'] ?>" title="Batalkan Mata Kuliah">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-folder-x fs-1 text-muted d-block mb-2"></i>
                                <p class="text-muted mb-0">Belum ada mata kuliah yang dikontrak semester ini.</p>
                                <a href="krs_pilih.php" class="btn btn-sm btn-primary mt-3">Isi KRS Sekarang</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-4 d-flex justify-content-between d-print-none">
    <button onclick="window.print()" class="btn btn-outline-secondary">
        <i class="bi bi-printer me-2"></i>Cetak KRS
    </button>
    <p class="small text-muted fst-italic">* Gunakan tombol cetak untuk arsip fisik atau tanda tangan Dosen Wali.</p>
</div>

<?php include '../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('.btn-drop').click(function() {
        const id_krs = $(this).data('id');
        
        Swal.fire({
            title: 'Batalkan Mata Kuliah?',
            text: "Mata kuliah ini akan dihapus dari rencana studi Anda semester ini.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '../api/krs.php',
                    type: 'DELETE',
                    data: { id_krs: id_krs },
                    success: function(res) {
                        if (res.status === 'success') {
                            Swal.fire('Terhapus!', res.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal', res.message, 'error');
                        }
                    }
                });
            }
        });
    });
});
</script>

<style>
.bg-soft-primary { background-color: rgba(13, 110, 253, 0.1); }
@media print {
    #sidebar, .navbar, .d-print-none, .btn-drop { display: none !important; }
    main { width: 100%; margin: 0; padding: 0; position: absolute; left: 0; top: 0; }
    .card { border: 1px solid #dee2e6 !important; box-shadow: none !important; }
}
</style>