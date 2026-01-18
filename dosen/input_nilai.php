<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

proteksiDosen();

$id_dosen = $_SESSION['user_id'];

$stmt_mk = $pdo->prepare("
    SELECT mk.id_mk, mk.nama_mk, mk.kode_mk 
    FROM matakuliah mk
    JOIN mk_dosen md ON mk.id_mk = md.id_mk
    WHERE md.id_dosen = ?
");
$stmt_mk->execute([$id_dosen]);
$list_mk = $stmt_mk->fetchAll();

$selected_mk = $_GET['id_mk'] ?? '';
$mahasiswa = [];

if ($selected_mk) {
    $stmt_mhs = $pdo->prepare("
        SELECT k.id_krs, m.nim, m.nama_lengkap, k.nilai_angka, k.nilai_huruf
        FROM krs k
        JOIN mahasiswa m ON k.id_mhs = m.id_mhs
        WHERE k.id_mk = ? AND k.id_dosen = ?
        ORDER BY m.nim ASC
    ");
    $stmt_mhs->execute([$selected_mk, $id_dosen]);
    $mahasiswa = $stmt_mhs->fetchAll();
}

include '../includes/header.php';
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="fw-bold mb-3"><i class="bi bi-pencil-square me-2"></i>Input Nilai Mahasiswa</h5>
        <form method="GET" action="" class="row g-3">
            <div class="col-md-8">
                <select name="id_mk" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Pilih Mata Kuliah --</option>
                    <?php foreach ($list_mk as $mk): ?>
                        <option value="<?= $mk['id_mk'] ?>" <?= ($selected_mk == $mk['id_mk']) ? 'selected' : '' ?>>
                            <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">Tampilkan Mahasiswa</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_mk): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 fw-bold text-primary">Daftar Mahasiswa - <?= count($mahasiswa) ?> Peserta</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="50">No</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th width="150">Nilai Angka</th>
                            <th width="100">Huruf</th>
                            <th width="100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($mahasiswa) > 0): ?>
                            <?php $no = 1; foreach ($mahasiswa as $m): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><span class="fw-bold"><?= $m['nim'] ?></span></td>
                                <td><?= h($m['nama_lengkap']) ?></td>
                                <td>
                                    <input type="number" class="form-control form-control-sm input-nilai" 
                                           data-id="<?= $m['id_krs'] ?>" 
                                           value="<?= $m['nilai_angka'] ?>" 
                                           min="0" max="100">
                                </td>
                                <td>
                                    <span class="badge bg-secondary badge-huruf-<?= $m['id_krs'] ?>">
                                        <?= $m['nilai_huruf'] ?? '-' ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-success btn-save" data-id="<?= $m['id_krs'] ?>">
                                        <i class="bi bi-save"></i> Simpan
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">Belum ada mahasiswa yang mengontrak mata kuliah ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-warning text-center">
        Silakan pilih mata kuliah terlebih dahulu untuk menginput nilai.
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('.btn-save').click(function() {
        const btn = $(this);
        const id_krs = btn.data('id');
        const nilai = btn.closest('tr').find('.input-nilai').val();

        if (nilai < 0 || nilai > 100) {
            Swal.fire('Error', 'Nilai harus antara 0 - 100', 'error');
            return;
        }

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: '../api/nilai.php',
            type: 'POST',
            data: {
                id_krs: id_krs,
                nilai_angka: nilai
            },
            success: function(res) {
                btn.prop('disabled', false).html('<i class="bi bi-save"></i> Simpan');
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    location.reload();
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            }
        });
    });
});
</script>