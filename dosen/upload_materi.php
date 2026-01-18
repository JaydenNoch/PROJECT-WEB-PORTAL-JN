<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

proteksiDosen();

$id_dosen = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file_materi'])) {
    $id_mk    = $_POST['id_mk'];
    $judul    = $_POST['judul_materi'];
    $p_ke     = $_POST['pertemuan_ke'];
    $buka_abs = isset($_POST['buka_presensi']) ? 1 : 0;
    
    $upload = uploadMateri($_FILES['file_materi']); 
    
    if ($upload['status']) {
        try {
            $stmt = $pdo->prepare("INSERT INTO materi (id_mk, id_dosen, judul_materi, nama_file, pertemuan_ke, is_presensi_open, tgl_upload) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$id_mk, $id_dosen, $judul, $upload['name'], $p_ke, $buka_abs]);
            $message = showAlert("Materi Pertemuan $p_ke berhasil diunggah & Sesi Presensi disiapkan!", "success");
        } catch (PDOException $e) {
            $message = showAlert("Database Error: " . $e->getMessage(), "danger");
        }
    } else {
        $message = showAlert($upload['message'], "danger");
    }
}

if (isset($_GET['toggle_presensi'])) {
    $id_materi = $_GET['id'];
    $status_baru = $_GET['toggle_presensi'];
    $pdo->prepare("UPDATE materi SET is_presensi_open = ? WHERE id_materi = ? AND id_dosen = ?")
        ->execute([$status_baru, $id_materi, $id_dosen]);
    $message = showAlert("Status presensi berhasil diubah.", "info");
}

if (isset($_GET['hapus'])) {
    $id_materi = $_GET['hapus'];
    $stmt = $pdo->prepare("SELECT nama_file FROM materi WHERE id_materi = ? AND id_dosen = ?");
    $stmt->execute([$id_materi, $id_dosen]);
    $file = $stmt->fetch();
    
    if ($file) {
        unlink("../uploads/materi/" . $file['nama_file']);
        $pdo->prepare("DELETE FROM materi WHERE id_materi = ?")->execute([$id_materi]);
        $message = showAlert("Materi & Sesi Presensi dihapus.", "info");
    }
}

$stmt_mk = $pdo->prepare("SELECT mk.id_mk, mk.nama_mk FROM matakuliah mk JOIN mk_dosen md ON mk.id_mk = md.id_mk WHERE md.id_dosen = ?");
$stmt_mk->execute([$id_dosen]);
$list_mk = $stmt_mk->fetchAll();

$stmt_materi = $pdo->prepare("SELECT m.*, mk.nama_mk FROM materi m JOIN matakuliah mk ON m.id_mk = mk.id_mk WHERE m.id_dosen = ? ORDER BY m.tgl_upload DESC");
$stmt_materi->execute([$id_dosen]);
$riwayat_materi = $stmt_materi->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12 mb-4">
        <h4 class="fw-bold"><i class="bi bi-calendar-check-fill me-2 text-primary"></i>Materi & Presensi Kuliah</h4>
        <?= $message ?>
    </div>
    
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-bold">Input Pertemuan Baru</div>
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Mata Kuliah</label>
                        <select name="id_mk" class="form-select" required>
                            <option value="">-- Pilih MK --</option>
                            <?php foreach ($list_mk as $mk): ?>
                                <option value="<?= $mk['id_mk'] ?>"><?= $mk['nama_mk'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-4 mb-3">
                            <label class="form-label small fw-bold">Pertemuan</label>
                            <input type="number" name="pertemuan_ke" class="form-control" placeholder="1" required>
                        </div>
                        <div class="col-8 mb-3">
                            <label class="form-label small fw-bold">Judul / Topik</label>
                            <input type="text" name="judul_materi" class="form-control" placeholder="Judul Materi" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">File Materi</label>
                        <input type="file" name="file_materi" class="form-control" required>
                    </div>
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" name="buka_presensi" id="presensiCheck" checked>
                        <label class="form-check-input-label fw-bold text-primary" for="presensiCheck">Langsung buka sesi presensi</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 shadow-sm">Unggah & Buka Sesi</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Pertemuan</th>
                                <th>Mata Kuliah & Judul</th>
                                <th class="text-center">Presensi</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayat_materi as $m): ?>
                            <tr>
                                <td class="ps-4 text-center">
                                    <span class="badge rounded-pill bg-primary"><?= $m['pertemuan_ke'] ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold"><?= h($m['judul_materi']) ?></div>
                                    <small class="text-muted"><?= $m['nama_mk'] ?> • <?= $m['nama_file'] ?></small>
                                </td>
                                <td class="text-center">
                                    <?php if ($m['is_presensi_open']): ?>
                                        <a href="?toggle_presensi=0&id=<?= $m['id_materi'] ?>" class="btn btn-sm btn-success">
                                            <i class="bi bi-unlock-fill"></i> Terbuka
                                        </a>
                                    <?php else: ?>
                                        <a href="?toggle_presensi=1&id=<?= $m['id_materi'] ?>" class="btn btn-sm btn-secondary">
                                            <i class="bi bi-lock-fill"></i> Tertutup
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="../uploads/materi/<?= $m['nama_file'] ?>" class="btn btn-sm btn-outline-info" target="_blank"><i class="bi bi-eye"></i></a>
                                        <a href="presensi_kelola.php?id_mk=<?= $m['id_mk'] ?>&pertemuan=<?= $m['pertemuan_ke'] ?>" 
                                            class="btn btn-sm btn-outline-primary" 
                                            title="Lihat Presensi">
                                                <i class="bi bi-people"></i>
                                        </a>
                                        <a href="?hapus=<?= $m['id_materi'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="bi bi-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>