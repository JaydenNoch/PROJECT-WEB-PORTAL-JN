<?php
// --- 1. FUNGSI KALKULASI AKADEMIK ---

function hitungIPK($pdo, $id_mhs) {
    try {
        $query = "SELECT SUM(mk.sks * k.bobot) as total_poin, SUM(mk.sks) as total_sks 
                  FROM krs k
                  JOIN matakuliah mk ON k.id_mk = mk.id_mk
                  WHERE k.id_mhs = ? AND k.nilai_huruf IS NOT NULL";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$id_mhs]);
        $data = $stmt->fetch();
        
        if ($data['total_sks'] > 0) {
            $ipk = $data['total_poin'] / $data['total_sks'];
            return number_format($ipk, 2);
        }
        return "0.00";
    } catch (PDOException $e) {
        return "0.00";
    }
}

//Konversi Nilai Angka ke Huruf dan Bobot
 
function konversiNilai($angka) {
    if ($angka >= 85) return ['huruf' => 'A', 'bobot' => 4.0];
    if ($angka >= 75) return ['huruf' => 'B', 'bobot' => 3.0];
    if ($angka >= 65) return ['huruf' => 'C', 'bobot' => 2.0];
    if ($angka >= 50) return ['huruf' => 'D', 'bobot' => 1.0];
    return ['huruf' => 'E', 'bobot' => 0.0];
}

// --- 2. FUNGSI VALIDASI & KEAMANAN ---

/**
 * Cek ketersediaan kuota dosen pengampu (Max 2 Dosen per MK)
 */
function cekKuotaDosenMK($pdo, $id_mk) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM mk_dosen WHERE id_mk = ?");
    $stmt->execute([$id_mk]);
    $res = $stmt->fetch();
    return ($res['total'] < 2);
}

//Anti XSS (Cross Site Scripting) - Membersihkan input user

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// --- 3. FUNGSI UPLOAD FILE ---

function uploadMateri($file, $target_dir = "../uploads/materi/") {
    $fileName = time() . "_" . basename($file["name"]);
    $targetFilePath = $target_dir . $fileName;
    $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
    
    // Format yang diizinkan
    $allowTypes = ['pdf', 'doc', 'docx', 'ppt', 'pptx'];
    
    if (in_array($fileType, $allowTypes)) {
        if (move_uploaded_file($file["tmp_name"], $targetFilePath)) {
            return ['status' => true, 'name' => $fileName];
        }
    }
    return ['status' => false, 'message' => 'Format file tidak didukung atau gagal upload.'];
}

// --- 4. FORMATTING & UTILITAS ---

//Format Tanggal Indonesia
 
function tgl_indo($tanggal) {
    if ($tanggal == '0000-00-00' || !$tanggal) return "-";
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $pecahkan = explode('-', $tanggal);
    return $pecahkan[2] . ' ' . $bulan[(int)$pecahkan[1]] . ' ' . $pecahkan[0];
}

//Generate Alert Bootstrap
 
function showAlert($msg, $type = 'info') {
    return "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$msg}
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
            </div>";
}

function uploadFoto($file) {
    $targetDir = "../uploads/profil/";
    $fileName = time() . "_" . basename($file["name"]);
    $targetFilePath = $targetDir . $fileName;
    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

    // Izinkan format tertentu
    $allowTypes = array('jpg', 'png', 'jpeg');
    if (in_array(strtolower($fileType), $allowTypes)) {
        if (move_uploaded_file($file["tmp_name"], $targetFilePath)) {
            return ['status' => true, 'name' => $fileName];
        }
    }
    return ['status' => false, 'message' => 'Format file tidak didukung (Gunakan JPG/PNG).'];
}