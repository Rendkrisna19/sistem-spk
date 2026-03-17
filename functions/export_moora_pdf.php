<?php
// functions/export_moora_pdf.php
session_start();
require '../config/database.php';
require '../vendor/autoload.php'; // Panggil autoloader Composer

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['login'])) { header("Location: ../index.php"); exit; }

// --- 1. KALKULASI MOORA (Sama seperti di hasil_moora.php) ---
$q_kriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id_kriteria ASC");
$kriteria = []; while ($row = mysqli_fetch_assoc($q_kriteria)) { $kriteria[$row['id_kriteria']] = $row; }

$q_siswa = mysqli_query($conn, "SELECT * FROM siswa ORDER BY id_siswa ASC");
$siswa = []; $matriks_x = [];
while ($row = mysqli_fetch_assoc($q_siswa)) {
    $id_siswa = $row['id_siswa'];
    $siswa[$id_siswa] = $row;
    $q_nilai = mysqli_query($conn, "SELECT id_kriteria, nilai FROM penilaian WHERE id_siswa = $id_siswa");
    while ($n = mysqli_fetch_assoc($q_nilai)) { $matriks_x[$id_siswa][$n['id_kriteria']] = $n['nilai']; }
}

$pembagi = [];
foreach ($kriteria as $id_k => $k) {
    $sum_kuadrat = 0;
    foreach ($siswa as $id_s => $s) {
        $nilai = isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0;
        $sum_kuadrat += pow($nilai, 2);
    }
    $pembagi[$id_k] = sqrt($sum_kuadrat);
}

$hasil_moora = [];
foreach ($siswa as $id_s => $s) {
    if(!isset($matriks_x[$id_s])) continue;
    $yi = 0; 
    foreach ($kriteria as $id_k => $k) {
        $nilai_awal = isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0;
        $nilai_normalisasi = ($pembagi[$id_k] == 0) ? 0 : ($nilai_awal / $pembagi[$id_k]);
        $nilai_terbobot = $nilai_normalisasi * $k['bobot'];
        if (strtolower($k['sifat']) == 'benefit') { $yi += $nilai_terbobot; } else { $yi -= $nilai_terbobot; }
    }
    $hasil_moora[] = [
        'nisn' => $s['nisn'], 'nama_siswa' => $s['nama_siswa'], 
        'kelas' => $s['kelas'], 'skor_yi' => $yi
    ];
}

usort($hasil_moora, function($a, $b) { return $b['skor_yi'] <=> $a['skor_yi']; });

// --- 2. BUAT DESAIN HTML UNTUK PDF ---
$html = '
<!DOCTYPE html>
<html>
<head>
    <title>Laporan MOORA</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
        p { margin: 5px 0; font-size: 12px; }
        table { w-full; border-collapse: collapse; width: 100%; margin-top: 10px; }
        th, td { border: 1px solid #999; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .rank-1 { background-color: #fffbeb; font-weight: bold; } /* Kuning pucat untuk juara 1 */
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Hasil Perankingan Metode MOORA</h1>
        <p>Sistem Pendukung Keputusan Pemilihan Siswa Berprestasi</p>
        <p>Dicetak pada: ' . date('d/m/Y H:i:s') . '</p>
    </div>
    <table>
        <thead>
            <tr>
                <th width="5%">Rank</th>
                <th width="15%">NISN</th>
                <th width="40%">Nama Siswa</th>
                <th width="20%">Kelas</th>
                <th width="20%">Skor Akhir (Yi)</th>
            </tr>
        </thead>
        <tbody>';

$rank = 1;
foreach ($hasil_moora as $row) {
    $rowClass = ($rank == 1) ? 'class="rank-1"' : '';
    $html .= '<tr '.$rowClass.'>
                <td class="text-center">' . $rank++ . '</td>
                <td class="text-center">' . htmlspecialchars($row['nisn']) . '</td>
                <td>' . htmlspecialchars($row['nama_siswa']) . '</td>
                <td class="text-center">' . htmlspecialchars($row['kelas']) . '</td>
                <td class="text-center"><strong>' . number_format($row['skor_yi'], 4) . '</strong></td>
              </tr>';
}

$html .= '</tbody></table></body></html>';

// --- 3. PROSES RENDER PDF ---
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Output PDF (Attachment => false agar preview di browser, true untuk langsung download)
$dompdf->stream("Laporan_SPK_MOORA.pdf", ["Attachment" => false]);
?>