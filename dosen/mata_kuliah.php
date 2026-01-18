<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

// Proteksi halaman: Hanya dosen
proteksiDosen();

$id_dosen = $_SESSION['user_id'];

// 1. Ambil daftar Mata Kuliah yang SUDAH diampu oleh dosen ini
$stmt_my_mk = $pdo->prepare("
    SELECT mk.* FROM matakuliah mk
    JOIN mk_dosen md ON mk.id_mk = md.id_mk
    WHERE md.id_dosen = ?
");
$stmt_my_mk->execute([$id_dosen]);
$my_mk = $stmt_my_mk->fetchAll();

// 2. Ambil daftar SEMUA Mata Kuliah yang tersedia (beserta jumlah pengampunya)
$query_all = "SELECT mk.*, 
              (SELECT COUNT(*) FROM mk_dosen WHERE id_mk = mk.id_mk) as jml_pengampu,
              (SELECT GROUP_CONCAT(d.nama_dosen SEPARATOR ', ') 
               FROM mk_dosen md 
               JOIN dosen d ON md.id_dosen = d.id_dosen 
               WHERE md.id_mk = mk.id_mk) as pengampu_saat_ini
              FROM matakuliah mk 
              ORDER BY mk.semester_mk ASC, mk.nama_mk ASC";
$stmt_all = $pdo->query($query_all);
$all_mk = $stmt_all->fetchAll();

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="fw-bold"><i class="bi bi-journal-check me-2 text-primary"></i>Manajemen Pengampu Mata Kuliah</h4>
        <p class="text-muted">Pilih mata kuliah yang akan Anda ampu pada semester ini (Maksimal 2 dosen per mata kuliah).</p>
    </div>
</div>

<div class="card border-0 shadow-sm mb-5">
    <div class="card-header bg-white py-3">
        <h6 class="m-0 fw-bold text-success"><i class="bi bi-check-circle-fill me-2"></i>Mata Kuliah Yang Anda Ampu</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Nama Mata Kuliah</th>
                        <th class="text-center">SKS</th>
                        <th class="text-center">Semester</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($my_mk) > 0): ?>
                        <?php foreach ($my_mk as $m): ?>
                        <tr>
                            <td><span class="badge bg-success"><?= $m['kode_mk'] ?></span></td>
                            <td class="fw-bold"><?= h($m['nama_mk']) ?></td>
                            <td class="text-center"><?= $m['sks'] ?></td>
                            <td class="text-center"><?= $m['semester_mk'] ?></td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-danger btn-batal" data-id="<?= $m['id_mk'] ?>">
                                    Batal Mengampu
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-3 text-muted">Anda belum mengambil mata kuliah apapun.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="m-0 fw-bold text-primary"><i class="bi bi-list-ul me-2"></i>Katalog Mata Kuliah Tersedia</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="tableSemuaMk">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Mata Kuliah</th>
                        <th class="text-center">SKS</th>
                        <th>Pengampu Saat Ini</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_mk as $mk): 
                        // Cek apakah dosen ini sudah ambil MK ini
                        $is_taken = false;
                        foreach($my_mk as $m) { if($m['id_mk'] == $mk['id_mk']) $is_taken = true; }
                    ?>
                    <tr>
                        <td><span class="badge bg-secondary"><?= $mk['kode_mk'] ?></span></td>
                        <td>
                            <div class="fw-bold"><?= h($mk['nama_mk']) ?></div>
                            <small class="text-muted">Semester <?= $mk['semester_mk'] ?></small>
                        </td>
                        <td class="text-center"><?= $mk['sks'] ?></td>
                        <td>
                            <small class="text-muted">
                                <?= $mk['pengampu_saat_ini'] ? h($mk['pengampu_saat_ini']) : '<span class="fst-italic">Belum ada dosen</span>' ?>
                            </small>
                        </td>
                        <td class="text-center">
                            <?php if($mk['jml_pengampu'] >= 2): ?>
                                <span class="badge bg-danger">Penuh</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark"><?= $mk['jml_pengampu'] ?>/2 Dosen</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if($is_taken): ?>
                                <span class="text-success fw-bold small"><i class="bi bi-check-all"></i> Terambil</span>
                            <?php elseif($mk['jml_pengampu'] < 2): ?>
                                <button class="btn btn-sm btn-primary btn-ambil" data-id="<?= $mk['id_mk'] ?>">
                                    Klaim MK
                                </button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-secondary disabled">Penuh</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('.btn-ambil').click(function() {
        const id_mk = $(this).data('id');
        Swal.fire({
            title: 'Konfirmasi',
            text: "Apakah Anda ingin mengampu mata kuliah ini?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Ambil!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('../api/matakuliah.php', { id_mk: id_mk }, function(res) {
                    if (res.status === 'success') {
                        Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                });
            }
        });
    });

    $('.btn-batal').click(function() {
        const id_mk = $(this).data('id');
        Swal.fire({
            title: 'Hapus Pengampu?',
            text: "Mahasiswa yang sudah mengontrak Anda di MK ini mungkin akan terdampak.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Batalkan'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '../api/matakuliah.php',
                    type: 'DELETE',
                    data: { id_mk: id_mk },
                    success: function(res) {
                        if (res.status === 'success') {
                            Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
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