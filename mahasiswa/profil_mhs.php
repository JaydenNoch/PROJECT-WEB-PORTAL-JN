<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

// Proteksi: Hanya Mahasiswa
proteksiMHS();

$id_mhs = $_SESSION['user_id'];
$message = "";

// --- PROSES UPDATE PROFIL ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama_lengkap'];
    $asal = $_POST['asal'];
    $foto_baru = "";

    // Logika Upload Foto jika ada file yang dipilih
    if (!empty($_FILES['foto_profil']['name'])) {
        // Folder tujuan mengacu ke folder yang kamu tunjukkan di gambar
        $targetDir = "../uploads/profil/";
        $fileName = time() . "_" . basename($_FILES["foto_profil"]["name"]);
        $targetFilePath = $targetDir . $fileName;
        $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

        $allowTypes = array('jpg', 'png', 'jpeg');
        if (in_array(strtolower($fileType), $allowTypes)) {
            if (move_uploaded_file($_FILES["foto_profil"]["tmp_name"], $targetFilePath)) {
                $foto_baru = $fileName;
            } else {
                $message = showAlert("Gagal mengunggah foto.", "danger");
            }
        } else {
            $message = showAlert("Format file tidak didukung (Gunakan JPG/PNG).", "danger");
        }
    }

    try {
        if ($foto_baru) {
            $stmt = $pdo->prepare("UPDATE mahasiswa SET nama_lengkap = ?, asal = ?, foto = ? WHERE id_mhs = ?");
            $stmt->execute([$nama, $asal, $foto_baru, $id_mhs]);
        } else {
            $stmt = $pdo->prepare("UPDATE mahasiswa SET nama_lengkap = ?, asal = ? WHERE id_mhs = ?");
            $stmt->execute([$nama, $asal, $id_mhs]);
        }
        $_SESSION['nama'] = $nama; // Update nama di sidebar secara real-time
        $message = showAlert("Profil berhasil diperbarui!", "success");
    } catch (PDOException $e) {
        $message = showAlert("Terjadi kesalahan: " . $e->getMessage(), "danger");
    }
}

// Ambil data terbaru mahasiswa
$stmt = $pdo->prepare("SELECT * FROM mahasiswa WHERE id_mhs = ?");
$stmt->execute([$id_mhs]);
$mhs = $stmt->fetch();

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h4 class="fw-bold mb-4"><i class="bi bi-person-circle me-2 text-primary"></i>Pengaturan Profil</h4>
        <?= $message ?>
        
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-4 text-center border-end">
                            <div class="mb-3">
                                <?php 
                                $fotoPath = !empty($mhs['foto']) ? "../uploads/profil/" . $mhs['foto'] : "https://ui-avatars.com/api/?name=" . urlencode($mhs['nama_lengkap']) . "&size=200";
                                ?>
                                <img src="<?= $fotoPath ?>" class="rounded-circle img-thumbnail shadow-sm mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                                <label class="btn btn-sm btn-outline-primary d-block">
                                    Ganti Foto
                                    <input type="file" name="foto_profil" hidden>
                                </label>
                                <small class="text-muted d-block mt-2">JPG/PNG, Maks 2MB</small>
                            </div>
                        </div>

                        <div class="col-md-8 ps-md-4">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Nomor Induk Mahasiswa (NIM)</label>
                                <input type="text" class="form-control bg-light" value="<?= $mhs['nim'] ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" class="form-control" value="<?= h($mhs['nama_lengkap']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Program Studi / Asal</label>
                                <input type="text" name="asal" class="form-control" value="<?= h($mhs['asal']) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Semester Saat Ini</label>
                                <input type="text" class="form-control bg-light" value="<?= $mhs['semester_sekarang'] ?>" readonly>
                            </div>
                            <hr>
                            <button type="submit" class="btn btn-primary px-4 fw-bold">Simpan Perubahan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>