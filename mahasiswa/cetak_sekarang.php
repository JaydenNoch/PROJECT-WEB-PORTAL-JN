<?php
require_once '../config/database.php';
require_once '../config/auth_check.php';
proteksiMHS();

$id_mhs = $_SESSION['user_id'];

$stmt_mhs = $pdo->prepare("SELECT * FROM mahasiswa WHERE id_mhs = ?");
$stmt_mhs->execute([$id_mhs]);
$mhs = $stmt_mhs->fetch();

$stmt_krs = $pdo->prepare("
    SELECT mk.kode_mk, mk.nama_mk, mk.sks, d.nama_dosen
    FROM krs k
    JOIN matakuliah mk ON k.id_mk = mk.id_mk
    JOIN dosen d ON k.id_dosen = d.id_dosen
    WHERE k.id_mhs = ? 
");
$stmt_krs->execute([$id_mhs]);
$data_krs = $stmt_krs->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>REPORT_UAS_<?= $mhs['nim'] ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; margin: 0; padding: 30px; font-size: 11pt; }
        .container { width: 100%; max-width: 800px; margin: 0 auto; }
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 14pt; text-transform: uppercase; }
        
        .info-table { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .info-table td { padding: 3px 0; }

        .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 8px; text-align: center; }
        .data-table th { background-color: #f0f0f0; text-transform: uppercase; font-size: 9pt; }

        .footer-sign { width: 100%; margin-top: 30px; }
        .foto-box { border: 1px solid #000; width: 75px; height: 100px; line-height: 100px; text-align: center; font-size: 8pt; float: left; }
        
        @media print { 
            @page { margin: 1.5cm; size: A4 portrait; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="background: #f4f4f4; padding: 10px; margin-bottom: 20px; text-align: center; border-radius: 5px;">
        <button onclick="window.print()" style="padding: 8px 15px; cursor:pointer;">Klik untuk Mencetak Dokumen</button>
    </div>

    <div class="container">
        <div class="header">
            <h1>Universitas Ahmad Dahlan</h1>
            <p style="margin: 5px 0;">Kartu Peserta Ujian Akhir Semester (UAS) - Ganjil 2025/2026</p>
        </div>

        <table class="info-table">
            <tr>
                <td width="15%">NAMA</td><td width="45%">: <?= strtoupper($mhs['nama_lengkap']) ?></td>
                <td width="15%">SEMESTER</td><td width="25%">: <?= $mhs['semester_sekarang'] ?></td>
            </tr>
            <tr>
                <td>NIM</td><td>: <?= $mhs['nim'] ?></td>
                <td>PRODI</td><td>: <?= strtoupper($mhs['asal']) ?></td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th width="5%">NO</th>
                    <th width="15%">KODE</th>
                    <th>MATA KULIAH</th>
                    <th width="10%">SKS</th>
                    <th width="20%">PARAF</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($data_krs as $row): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $row['kode_mk'] ?></td>
                    <td style="text-align: left;"><?= $row['nama_mk'] ?></td>
                    <td><?= $row['sks'] ?></td>
                    <td style="height: 40px;"></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="margin-top: 30px; overflow: hidden;">
            <div class="foto-box">PAS FOTO</div>
            <div style="float: right; text-align: center; width: 200px;">
                Yogyakarta, <?= date('d F Y') ?><br>
                Adm. Akademik,
                <br><br><br><br>
                <strong>( ________________ )</strong>
            </div>
        </div>
    </div>

    <script>
        window.onload = function() {
            setTimeout(function() { window.print(); }, 500);
        };
    </script>
</body>
</html>