<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
require_once '../config/functions.php';

proteksiDosen();

$id_dosen = $_SESSION['user_id'];
$selected_mk = $_GET['id_mk'] ?? '';
$pertemuan   = $_GET['pertemuan'] ?? '';

if (!$selected_mk || !$pertemuan) {
    die("Data tidak lengkap untuk melakukan export.");
}

$stmt_mk = $pdo->prepare("SELECT nama_mk, kode_mk FROM matakuliah WHERE id_mk = ?");
$stmt_mk->execute([$selected_mk]);
$mk = $stmt_mk->fetch();

$stmt_mhs = $pdo->prepare("
    SELECT m.id_mhs, m.nim, m.nama_lengkap
    FROM krs k
    JOIN mahasiswa m ON k.id_mhs = m.id_mhs
    WHERE k.id_mk = ? AND k.id_dosen = ?
    ORDER BY m.nim ASC
");
$stmt_mhs->execute([$selected_mk, $id_dosen]);
$list_mahasiswa = $stmt_mhs->fetchAll();

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Rekap_Presensi_" . str_replace(' ', '_', $mk['nama_mk']) . ".xls");
header("Pragma: no-cache");
header("Expires: 0");
?>

<style>
    .text-center { text-align: center; }
    .header-title { font-size: 14pt; font-weight: bold; }
</style>

<table border="0">
    <tr><th colspan="5" class="header-title">REKAP PRESENSI MAHASISWA</th></tr>
    <tr><th colspan="5">Mata Kuliah: <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?></th></tr>
    <tr><th colspan="5">Periode: <?= ($pertemuan == 'semua') ? 'Semua Pertemuan (1-16)' : 'Pertemuan ' . $pertemuan ?></th></tr>
    <tr><th colspan="5"></th></tr>
</table>

<?php if ($pertemuan === 'semua'): ?>
    <table border="1">
        <thead>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <th rowspan="2">NO</th>
                <th rowspan="2">NIM</th>
                <th rowspan="2">NAMA MAHASISWA</th>
                <th colspan="16">PERTEMUAN KE-</th>
            </tr>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <?php for($i=1; $i<=16; $i++) echo "<th>$i</th>"; ?>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($list_mahasiswa as $m): ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= $m['nim'] ?></td>
                <td><?= strtoupper(htmlspecialchars($m['nama_lengkap'])) ?></td>
                <?php 
                for($i=1; $i<=16; $i++): 
                    $stmt_check = $pdo->prepare("
                        SELECT p.status 
                        FROM presensi p
                        JOIN materi mt ON p.id_materi = mt.id_materi
                        WHERE p.id_mhs = ? AND mt.id_mk = ? AND mt.pertemuan_ke = ?
                    ");
                    $stmt_check->execute([$m['id_mhs'], $selected_mk, $i]);
                    $status = $stmt_check->fetchColumn();
                    $inisial = ($status) ? substr($status, 0, 1) : '-';
                ?>
                <td class="text-center"><?= strtoupper($inisial) ?></td>
                <?php endfor; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php else: ?>
    <?php
    // Ambil ID Materi dulu untuk filter presensi tunggal
    $stmt_materi = $pdo->prepare("SELECT id_materi FROM materi WHERE id_mk = ? AND pertemuan_ke = ?");
    $stmt_materi->execute([$selected_mk, $pertemuan]);
    $id_materi = $stmt_materi->fetchColumn();
    ?>
    <table border="1">
        <thead>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <th>NO</th>
                <th>NIM</th>
                <th>NAMA MAHASISWA</th>
                <th>STATUS KEHADIRAN</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($list_mahasiswa as $m): 
                $stmt_st = $pdo->prepare("SELECT status FROM presensi WHERE id_mhs = ? AND id_materi = ?");
                $stmt_st->execute([$m['id_mhs'], $id_materi]);
                $status_absen = $stmt_st->fetchColumn();
            ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= $m['nim'] ?></td>
                <td><?= strtoupper(htmlspecialchars($m['nama_lengkap'])) ?></td>
                <td class="text-center"><?= ($status_absen) ? strtoupper($status_absen) : 'BELUM ABSEN' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<br>
<table border="0">
    <tr>
        <td colspan="3"></td>
        <td class="text-center">
            Yogyakarta, <?= date('d F Y') ?><br>
            Dosen Pengampu,
            <br><br><br><br>
            <strong>( <?php echo $_SESSION['nama']; ?> )</strong>
        </td>
    </tr>
</table>