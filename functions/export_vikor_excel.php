<?php
// functions/export_vikor_excel.php
session_start();
require '../config/database.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

if (!isset($_SESSION['login'])) { header("Location: ../index.php"); exit; }

$v = 0.5;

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

// --- 2. SETUP SPREADSHEET EXCEL ---
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Hasil VIKOR');

// Header Judul
$sheet->setCellValue('A1', 'LAPORAN HASIL PERANKINGAN METODE VIKOR');
$sheet->mergeCells('A1:G1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->setCellValue('A2', 'Tanggal Cetak: ' . date('d/m/Y H:i'));
$sheet->mergeCells('A2:G2');
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Header Tabel
$sheet->setCellValue('A4', 'Rank');
$sheet->setCellValue('B4', 'NISN');
$sheet->setCellValue('C4', 'Nama Siswa');
$sheet->setCellValue('D4', 'Kelas');
$sheet->setCellValue('E4', 'Nilai S');
$sheet->setCellValue('F4', 'Nilai R');
$sheet->setCellValue('G4', 'Indeks Q');

// Styling Header Tabel (Warna Ungu/Purple)
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '9333EA']] // Warna Purple-600
];
$sheet->getStyle('A4:G4')->applyFromArray($headerStyle);

// Isi Data
$row_num = 5;
$rank = 1;
foreach ($hasil_vikor as $row) {
    $sheet->setCellValue('A' . $row_num, $rank++);
    $sheet->setCellValueExplicit('B' . $row_num, $row['nisn'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING); 
    $sheet->setCellValue('C' . $row_num, $row['nama_siswa']);
    $sheet->setCellValue('D' . $row_num, $row['kelas']);
    $sheet->setCellValue('E' . $row_num, round($row['skor_s'], 4));
    $sheet->setCellValue('F' . $row_num, round($row['skor_r'], 4));
    $sheet->setCellValue('G' . $row_num, round($row['skor_q'], 4));
    
    // Border
    $sheet->getStyle('A'.$row_num.':G'.$row_num)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    
    // Center Alignment untuk Kolom Tertentu
    $sheet->getStyle('A'.$row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('B'.$row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('D'.$row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('E'.$row_num.':G'.$row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    
    $row_num++;
}

// Auto size column width
foreach (range('A', 'G') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// --- 3. OUTPUT FILE EXCEL ---
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Laporan_SPK_VIKOR.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>