<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

proteksiDosen();

$id_dosen = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama_dosen'];
    $foto_baru = "";

    // Logika Upload Foto ke folder uploads/profil
    if (!empty($_FILES['foto_profil']['name'])) {
        $targetDir = "../uploads/profil/";
        $fileName = "dosen_" . time() . "_" . basename($_FILES["foto_profil"]["name"]);
        $targetFilePath = $targetDir . $fileName;
        $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

        $allowTypes = array('jpg', 'png', 'jpeg');
        if (in_array(strtolower($fileType), $allowTypes)) {
            if (move_uploaded_file($_FILES["foto_profil"]["tmp_name"], $targetFilePath)) {
                $foto_baru = $fileName;
            } else {
                $message = showAlert("Gagal mengunggah foto ke server.", "danger");
            }
        } else {
            $message = showAlert("Format file tidak didukung. Gunakan JPG atau PNG.", "danger");
        }
    }

    try {
        if ($foto_baru) {
            $stmt = $pdo->prepare("UPDATE dosen SET nama_dosen = ?, foto = ? WHERE id_dosen = ?");
            $stmt->execute([$nama, $foto_baru, $id_dosen]);
        } else {
            $stmt = $pdo->prepare("UPDATE dosen SET nama_dosen = ? WHERE id_dosen = ?");
            $stmt->execute([$nama, $id_dosen]);
        }
        $_SESSION['nama'] = $nama; 
        $message = showAlert("Profil Dosen berhasil diperbarui!", "success");
    } catch (PDOException $e) {
        $message = showAlert("Kesalahan Database: " . $e->getMessage(), "danger");
    }
}

// Ambil data profil terbaru dari database
$stmt = $pdo->prepare("SELECT * FROM dosen WHERE id_dosen = ?");
$stmt->execute([$id_dosen]);
$dosen = $stmt->fetch();

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h4 class="fw-bold mb-4"><i class="bi bi-person-badge-fill me-2 text-primary"></i>Profil Dosen</h4>
        <?= $message ?>
        
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-4 text-center border-end">
                            <div class="mb-3">
                                <?php 
                                $fotoPath = !empty($dosen['foto']) ? "../uploads/profil/" . $dosen['foto'] : "https://ui-avatars.com/api/?name=" . urlencode($dosen['nama_dosen']) . "&size=200&background=random";
                                ?>
                                <img src="<?= $fotoPath ?>" class="rounded-circle img-thumbnail shadow-sm mb-3" style="width: 160px; height: 160px; object-fit: cover;">
                                
                                <label class="btn btn-sm btn-outline-primary d-block mx-auto" style="max-width: 150px;">
                                    <i class="bi bi-camera me-1"></i> Ubah Foto
                                    <input type="file" name="foto_profil" hidden>
                                </label>
                                <small class="text-muted d-block mt-2">Maksimal file: 2MB</small>
                            </div>
                        </div>

                        <div class="col-md-8 ps-md-4">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Nomor Induk Dosen Nasional (NIDN)</label>
                                <input type="text" class="form-control bg-light" value="<?= $dosen['nidn'] ?>" readonly>
                                <div class="form-text">NIDN tidak dapat diubah secara mandiri.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Nama Lengkap (Beserta Gelar)</label>
                                <input type="text" name="nama_dosen" class="form-control" value="<?= h($dosen['nama_dosen']) ?>" required>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <p class="small text-muted mb-0">Pastikan data Anda sudah benar untuk keperluan administrasi.</p>
                                <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                    Simpan Profil
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>