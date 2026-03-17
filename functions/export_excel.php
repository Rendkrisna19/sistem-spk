<?php
// functions/export_excel.php
session_start();

if (!isset($_GET['metode'])) { die("Metode tidak ditentukan!"); }

$metode = strtoupper($_GET['metode']); // MOORA atau VIKOR
$filename = "Laporan_Perankingan_{$metode}_" . date('Ymd') . ".xls";

// Ambil data yang sudah dihitung di halaman hasil_perankingan.php
$data_session = ($metode == 'MOORA') ? 'export_moora' : 'export_vikor';

if (!isset($_SESSION[$data_session])) {
    die("Data tidak ditemukan. Silakan buka halaman Hasil Perankingan terlebih dahulu.");
}

$data = $_SESSION[$data_session];

// Header wajib untuk memancing browser download file sebagai Excel
header("Content-Type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

$skor_label = ($metode == 'MOORA') ? 'Skor Yi' : 'Indeks Q';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Export Excel</title>
</head>
<body>
    <center>
        <h2>LAPORAN HASIL PERANKINGAN SPK PRESTASI</h2>
        <h3>METODE <?= $metode ?></h3>
    </center>
    <table border="1">
        <thead>
            <tr style="background-color: #e5e7eb; font-weight: bold;">
                <th width="50">Peringkat</th>
                <th width="150">NISN</th>
                <th width="300">Nama Siswa / Tim</th>
                <th width="150"><?= $skor_label ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $i => $row): ?>
            <tr>
                <td style="text-align: center;"><?= ($i + 1) ?></td>
                <td><?= $row['nisn'] ?></td>
                <td><?= $row['nama_siswa'] ?></td>
                <td style="text-align: right;"><?= number_format($row['skor'], 4) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>