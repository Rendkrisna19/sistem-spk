<?php
// views/hasil_perankingan.php
session_start();
require '../config/database.php';

if (!isset($_SESSION['login'])) { header("Location: ../index.php"); exit; }

// =========================================================================
// KALKULASI MASSAL (MOORA & VIKOR)
// =========================================================================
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

// --- 1. PROSES MOORA ---
$pembagi = [];
foreach ($kriteria as $id_k => $k) {
    $sum_kuadrat = 0;
    foreach ($siswa_dinilai as $id_s => $s) { $sum_kuadrat += pow(isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0, 2); }
    $pembagi[$id_k] = sqrt($sum_kuadrat);
}

$hasil_moora = [];
foreach ($siswa_dinilai as $id_s => $s) {
    $yi = 0;
    foreach ($kriteria as $id_k => $k) {
        $nilai_awal = isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0;
        $nilai_normalisasi = ($pembagi[$id_k] == 0) ? 0 : ($nilai_awal / $pembagi[$id_k]);
        $terbobot = $nilai_normalisasi * $k['bobot'];
        if (strtolower($k['sifat']) == 'benefit') { $yi += $terbobot; } else { $yi -= $terbobot; }
    }
    $hasil_moora[] = ['nisn' => $s['nisn'], 'nama_siswa' => $s['nama_siswa'], 'skor' => $yi];
}
usort($hasil_moora, function($a, $b) { return $b['skor'] <=> $a['skor']; }); // MOORA Descending

// --- 2. PROSES VIKOR ---
$f_star = []; $f_min = [];
foreach ($kriteria as $id_k => $k) {
    $kolom = array_column(array_values($matriks_x), $id_k);
    
    // Tambahkan pengaman default 0 jika data kriteria kosong
    if (empty($kolom)) { 
        $f_star[$id_k] = 0; 
        $f_min[$id_k] = 0; 
        continue; 
    }
    
    if (strtolower($k['sifat']) == 'benefit') { 
        $f_star[$id_k] = max($kolom); 
        $f_min[$id_k] = min($kolom); 
    } else { 
        $f_star[$id_k] = min($kolom); 
        $f_min[$id_k] = max($kolom); 
    }
}

$nilai_S = []; $nilai_R = [];
foreach ($siswa_dinilai as $id_s => $s) {
    $S = 0; $R = 0;
    foreach ($kriteria as $id_k => $k) {
        // Cegah error jika f_star atau f_min tidak terdefinisi
        if (!isset($f_star[$id_k]) || !isset($f_min[$id_k])) {
            continue;
        }

        $x_ij = isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0;
        $jarak = ($f_star[$id_k] - $f_min[$id_k] == 0) ? 0 : (($f_star[$id_k] - $x_ij) / ($f_star[$id_k] - $f_min[$id_k]));
        $terbobot = floatval($k['bobot']) * $jarak;
        $S += $terbobot; 
        if ($terbobot > $R) $R = $terbobot;
    }
    $nilai_S[$id_s] = $S; $nilai_R[$id_s] = $R;
}

$S_star = !empty($nilai_S) ? min($nilai_S) : 0; $S_min = !empty($nilai_S) ? max($nilai_S) : 0;
$R_star = !empty($nilai_R) ? min($nilai_R) : 0; $R_min = !empty($nilai_R) ? max($nilai_R) : 0;

$hasil_vikor = [];
$v = 0.5;
foreach ($siswa_dinilai as $id_s => $s) {
    $q1 = ($S_min - $S_star == 0) ? 0 : ($nilai_S[$id_s] - $S_star) / ($S_min - $S_star);
    $q2 = ($R_min - $R_star == 0) ? 0 : ($nilai_R[$id_s] - $R_star) / ($R_min - $R_star);
    $Q = ($v * $q1) + ((1 - $v) * $q2);
    $hasil_vikor[] = ['nisn' => $s['nisn'], 'nama_siswa' => $s['nama_siswa'], 'skor' => $Q];
}
usort($hasil_vikor, function($a, $b) { return $a['skor'] <=> $b['skor']; }); // VIKOR Ascending

// Simpan ke session untuk Export
$_SESSION['export_moora'] = $hasil_moora;
$_SESSION['export_vikor'] = $hasil_vikor;

require '../includes/header.php';
require '../includes/sidebar.php';
?>

<div class="mb-8 print:hidden">
    <h2 class="text-3xl font-extrabold text-gray-800 flex items-center gap-3">
        🏆 Komparasi Hasil Perankingan
    </h2>
    <p class="text-gray-500 mt-2 font-medium">Laporan akhir penentuan siswa berprestasi menggunakan metode MOORA dan VIKOR.</p>
</div>

<div class="flex border-b border-gray-200 mb-6 print:hidden">
    <button onclick="switchTab('moora')" id="tab-btn-moora" class="px-8 py-4 font-bold text-sm uppercase tracking-wider transition-all border-b-4 text-blue-600 border-blue-600 bg-blue-50/50 rounded-t-xl">
        <i class="fas fa-chart-bar mr-2"></i> Metode MOORA
    </button>
    <button onclick="switchTab('vikor')" id="tab-btn-vikor" class="px-8 py-4 font-bold text-sm uppercase tracking-wider transition-all border-b-4 text-gray-400 border-transparent hover:text-purple-600 hover:bg-purple-50/50 rounded-t-xl">
        <i class="fas fa-chart-line mr-2"></i> Metode VIKOR
    </button>
</div>

<div id="tab-content-moora" class="block">
    <div class="flex flex-col md:flex-row justify-between items-center mb-4 gap-4 print:hidden">
        <h3 class="text-xl font-bold text-blue-800"><i class="fas fa-medal text-yellow-500 mr-2"></i> Peringkat MOORA</h3>
        <div class="flex gap-2">
            <a href="../functions/export_excel.php?metode=moora" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition"><i class="fas fa-file-excel mr-1"></i> Excel</a>
            <button onclick="window.print()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition"><i class="fas fa-file-pdf mr-1"></i> Cetak PDF</button>
        </div>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-blue-100 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead class="bg-blue-50/50 text-blue-800 text-sm uppercase">
                <tr>
                    <th class="py-4 px-6 font-bold text-center w-24">Rank</th>
                    <th class="py-4 px-6 font-bold">NISN</th>
                    <th class="py-4 px-6 font-bold">Nama Siswa / Tim</th>
                    <th class="py-4 px-6 font-bold text-right">Skor Akhir (Yi)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($hasil_moora as $i => $row): $rank = $i + 1; ?>
                <tr class="border-b border-gray-50 hover:bg-gray-50">
                    <td class="py-4 px-6 text-center text-lg">
                        <?php 
                            if ($rank == 1) echo '🥇 <span class="font-bold text-yellow-600">1</span>';
                            elseif ($rank == 2) echo '🥈 <span class="font-bold text-gray-500">2</span>';
                            elseif ($rank == 3) echo '🥉 <span class="font-bold text-orange-600">3</span>';
                            else echo '<span class="font-semibold text-gray-400">'.$rank.'</span>';
                        ?>
                    </td>
                    <td class="py-4 px-6 text-gray-500"><?= $row['nisn'] ?></td>
                    <td class="py-4 px-6 font-bold text-gray-800"><?= $row['nama_siswa'] ?></td>
                    <td class="py-4 px-6 font-bold text-blue-600 text-right"><?= number_format($row['skor'], 4) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="tab-content-vikor" class="hidden">
    <div class="flex flex-col md:flex-row justify-between items-center mb-4 gap-4 print:hidden">
        <h3 class="text-xl font-bold text-purple-800"><i class="fas fa-medal text-yellow-500 mr-2"></i> Peringkat VIKOR</h3>
        <div class="flex gap-2">
            <a href="../functions/export_excel.php?metode=vikor" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition"><i class="fas fa-file-excel mr-1"></i> Excel</a>
            <button onclick="window.print()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition"><i class="fas fa-file-pdf mr-1"></i> Cetak PDF</button>
        </div>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-purple-100 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead class="bg-purple-50/50 text-purple-800 text-sm uppercase">
                <tr>
                    <th class="py-4 px-6 font-bold text-center w-24">Rank</th>
                    <th class="py-4 px-6 font-bold">NISN</th>
                    <th class="py-4 px-6 font-bold">Nama Siswa / Tim</th>
                    <th class="py-4 px-6 font-bold text-right">Indeks Q <span class="text-[10px] block normal-case font-normal text-purple-500">(Terkecil Terbaik)</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($hasil_vikor as $i => $row): $rank = $i + 1; ?>
                <tr class="border-b border-gray-50 hover:bg-gray-50">
                    <td class="py-4 px-6 text-center text-lg">
                        <?php 
                            if ($rank == 1) echo '🥇 <span class="font-bold text-yellow-600">1</span>';
                            elseif ($rank == 2) echo '🥈 <span class="font-bold text-gray-500">2</span>';
                            elseif ($rank == 3) echo '🥉 <span class="font-bold text-orange-600">3</span>';
                            else echo '<span class="font-semibold text-gray-400">'.$rank.'</span>';
                        ?>
                    </td>
                    <td class="py-4 px-6 text-gray-500"><?= $row['nisn'] ?></td>
                    <td class="py-4 px-6 font-bold text-gray-800"><?= $row['nama_siswa'] ?></td>
                    <td class="py-4 px-6 font-bold text-purple-600 text-right"><?= number_format($row['skor'], 4) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    // Logika pergantian Tab
    function switchTab(metode) {
        // Ambil elemen
        const btnMoora = document.getElementById('tab-btn-moora');
        const btnVikor = document.getElementById('tab-btn-vikor');
        const contentMoora = document.getElementById('tab-content-moora');
        const contentVikor = document.getElementById('tab-content-vikor');

        // Reset semua
        btnMoora.className = "px-8 py-4 font-bold text-sm uppercase tracking-wider transition-all border-b-4 text-gray-400 border-transparent hover:text-blue-600 hover:bg-blue-50/50 rounded-t-xl";
        btnVikor.className = "px-8 py-4 font-bold text-sm uppercase tracking-wider transition-all border-b-4 text-gray-400 border-transparent hover:text-purple-600 hover:bg-purple-50/50 rounded-t-xl";
        contentMoora.classList.add('hidden');
        contentVikor.classList.add('hidden');

        // Aktifkan yang dipilih
        if (metode === 'moora') {
            btnMoora.className = "px-8 py-4 font-bold text-sm uppercase tracking-wider transition-all border-b-4 text-blue-600 border-blue-600 bg-blue-50/50 rounded-t-xl";
            contentMoora.classList.remove('hidden');
            contentMoora.classList.add('block');
        } else {
            btnVikor.className = "px-8 py-4 font-bold text-sm uppercase tracking-wider transition-all border-b-4 text-purple-600 border-purple-600 bg-purple-50/50 rounded-t-xl";
            contentVikor.classList.remove('hidden');
            contentVikor.classList.add('block');
        }
    }
</script>

<style>
/* CSS Khusus Print (Cetak PDF lewat browser) */
@media print {
    @page { size: A4 portrait; margin: 1cm; }
    body { background: white !important; font-family: Arial, sans-serif; }
    #sidebar, header, .print\:hidden { display: none !important; }
    .flex-1 { margin: 0 !important; padding: 0 !important; }
    
    /* Paksa tabel moora dan vikor muncul saat di-print meskipun tab disembunyikan */
    #tab-content-moora, #tab-content-vikor { display: block !important; margin-bottom: 30px; }
    #tab-content-moora::before { content: "LAPORAN PERINGKAT METODE MOORA"; display: block; font-size: 18px; font-weight: bold; margin-bottom: 10px; text-align: center; color: #1e3a8a;}
    #tab-content-vikor::before { content: "LAPORAN PERINGKAT METODE VIKOR"; display: block; font-size: 18px; font-weight: bold; margin-bottom: 10px; text-align: center; color: #6b21a8;}

    table { width: 100%; border-collapse: collapse; margin-bottom: 20px;}
    th, td { border: 1px solid #000 !important; padding: 8px !important; text-align: left; }
    th { background-color: #f3f4f6 !important; -webkit-print-color-adjust: exact; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
}
</style>

<?php require '../includes/footer.php'; ?>