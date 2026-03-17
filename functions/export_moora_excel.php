<?php
// functions/export_moora_excel.php
session_start();
require '../config/database.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

if (!isset($_SESSION['login'])) { header("Location: ../index.php"); exit; }

// --- 1. KALKULASI MOORA ---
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

// --- 2. SETUP SPREADSHEET EXCEL ---
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Hasil MOORA');

// Header Judul
$sheet->setCellValue('A1', 'LAPORAN HASIL PERANKINGAN METODE MOORA');
$sheet->mergeCells('A1:E1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->setCellValue('A2', 'Tanggal Cetak: ' . date('d/m/Y H:i'));
$sheet->mergeCells('A2:E2');
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Header Tabel
$sheet->setCellValue('A4', 'Rank');
$sheet->setCellValue('B4', 'NISN');
$sheet->setCellValue('C4', 'Nama Siswa');
$sheet->setCellValue('D4', 'Kelas');
$sheet->setCellValue('E4', 'Skor Akhir (Yi)');

// Styling Header Tabel
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']] // Warna Biru
];
$sheet->getStyle('A4:E4')->applyFromArray($headerStyle);

// Isi Data
$row_num = 5;
$rank = 1;
foreach ($hasil_moora as $row) {
    $sheet->setCellValue('A' . $row_num, $rank++);
    $sheet->setCellValueExplicit('B' . $row_num, $row['nisn'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING); // Agar 0 di depan NISN tidak hilang
    $sheet->setCellValue('C' . $row_num, $row['nama_siswa']);
    $sheet->setCellValue('D' . $row_num, $row['kelas']);
    $sheet->setCellValue('E' . $row_num, round($row['skor_yi'], 4));
    
    // Border tiap baris
    $sheet->getStyle('A'.$row_num.':E'.$row_num)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    
    // Center alignment untuk kolom tertentu
    $sheet->getStyle('A'.$row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('B'.$row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('D'.$row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    $row_num++;
}

// Auto size column width
foreach (range('A', 'E') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// --- 3. OUTPUT FILE ---
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Laporan_SPK_MOORA.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>