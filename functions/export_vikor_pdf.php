<?php
// functions/export_vikor_pdf.php
session_start();
require '../config/database.php';
require '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['login'])) { header("Location: ../index.php"); exit; }

$v = 0.5; // Bobot strategi maksimum

// --- 1. KALKULASI VIKOR ---
$q_kriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id_kriteria ASC");
$kriteria = []; while ($row = mysqli_fetch_assoc($q_kriteria)) { $kriteria[$row['id_kriteria']] = $row; }

$q_siswa = mysqli_query($conn, "SELECT * FROM siswa ORDER BY id_siswa ASC");
$siswa = []; $matriks_x = [];
while ($row = mysqli_fetch_assoc($q_siswa)) {
    $id_siswa = $row['id_siswa'];
    $siswa[$id_siswa] = $row;
    $q_nilai = mysqli_query($conn, "SELECT id_kriteria, nilai FROM penilaian WHERE id_siswa = $id_siswa");
    while ($n = mysqli_fetch_assoc($q_nilai)) { $matriks_x[$id_siswa][$n['id_kriteria']] = floatval($n['nilai']); }
}

$siswa_dinilai = array_filter($siswa, function($id) use ($matriks_x) { return isset($matriks_x[$id]); }, ARRAY_FILTER_USE_KEY);

$f_star = []; $f_min = [];
foreach ($kriteria as $id_k => $k) {
    $nilai_kolom = array_column(array_values($matriks_x), $id_k);
    if (empty($nilai_kolom)) continue;
    if (strtolower($k['sifat']) == 'benefit') {
        $f_star[$id_k] = max($nilai_kolom); $f_min[$id_k] = min($nilai_kolom);
    } else {
        $f_star[$id_k] = min($nilai_kolom); $f_min[$id_k] = max($nilai_kolom);
    }
}

$nilai_S = []; $nilai_R = [];
foreach ($siswa_dinilai as $id_s => $s) {
    $S = 0; $R = 0;
    foreach ($kriteria as $id_k => $k) {
        $x_ij = isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0;
        $pembilang = $f_star[$id_k] - $x_ij;
        $penyebut  = $f_star[$id_k] - $f_min[$id_k];
        $jarak = ($penyebut == 0) ? 0 : ($pembilang / $penyebut);
        $nilai_terbobot = floatval($k['bobot']) * $jarak;
        $S += $nilai_terbobot;
        if ($nilai_terbobot > $R) { $R = $nilai_terbobot; }
    }
    $nilai_S[$id_s] = $S; $nilai_R[$id_s] = $R;
}

$S_star = !empty($nilai_S) ? min($nilai_S) : 0; $S_min = !empty($nilai_S) ? max($nilai_S) : 0;
$R_star = !empty($nilai_R) ? min($nilai_R) : 0; $R_min = !empty($nilai_R) ? max($nilai_R) : 0;

$hasil_vikor = [];
foreach ($siswa_dinilai as $id_s => $s) {
    $S = $nilai_S[$id_s]; $R = $nilai_R[$id_s];
    $q1 = ($S_min - $S_star == 0) ? 0 : ($S - $S_star) / ($S_min - $S_star);
    $q2 = ($R_min - $R_star == 0) ? 0 : ($R - $R_star) / ($R_min - $R_star);
    $Q = ($v * $q1) + ((1 - $v) * $q2);

    $hasil_vikor[] = [
        'nisn' => $s['nisn'], 'nama_siswa' => $s['nama_siswa'], 'kelas' => $s['kelas'],
        'skor_s' => $S, 'skor_r' => $R, 'skor_q' => $Q
    ];
}

usort($hasil_vikor, function($a, $b) { return $a['skor_q'] <=> $b['skor_q']; });

// --- 2. BUAT DESAIN HTML ---
$html = '
<!DOCTYPE html>
<html>
<head>
    <title>Laporan VIKOR</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
        p { margin: 5px 0; font-size: 12px; }
        table { border-collapse: collapse; width: 100%; margin-top: 10px; }
        th, td { border: 1px solid #999; padding: 8px; text-align: left; }
        th { background-color: #f3e8ff; color: #6b21a8; font-weight: bold; text-align: center; } /* Tema Ungu */
        .text-center { text-align: center; }
        .rank-1 { background-color: #fffbeb; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Hasil Perankingan Metode VIKOR</h1>
        <p>Sistem Pendukung Keputusan Pemilihan Siswa Berprestasi</p>
        <p>Dicetak pada: ' . date('d/m/Y H:i:s') . '</p>
    </div>
    <table>
        <thead>
            <tr>
                <th width="5%">Rank</th>
                <th width="15%">NISN</th>
                <th width="30%">Nama Siswa</th>
                <th width="15%">Kelas</th>
                <th width="10%">Nilai S</th>
                <th width="10%">Nilai R</th>
                <th width="15%">Indeks Q</th>
            </tr>
        </thead>
        <tbody>';

$rank = 1;
foreach ($hasil_vikor as $row) {
    $rowClass = ($rank == 1) ? 'class="rank-1"' : '';
    $html .= '<tr '.$rowClass.'>
                <td class="text-center">' . $rank++ . '</td>
                <td class="text-center">' . htmlspecialchars($row['nisn']) . '</td>
                <td>' . htmlspecialchars($row['nama_siswa']) . '</td>
                <td class="text-center">' . htmlspecialchars($row['kelas']) . '</td>
                <td class="text-center">' . number_format($row['skor_s'], 4) . '</td>
                <td class="text-center">' . number_format($row['skor_r'], 4) . '</td>
                <td class="text-center"><strong>' . number_format($row['skor_q'], 4) . '</strong></td>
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

$dompdf->stream("Laporan_SPK_VIKOR.pdf", ["Attachment" => false]);
?>