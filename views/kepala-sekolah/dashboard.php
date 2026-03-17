<?php
// views/kepala-sekolah/dashboard.php
session_start();

// Perhatikan path-nya mundur 2 kali (../../) karena file ini ada di dalam folder kepala-sekolah
require '../../config/database.php';

// Pengecekan sesi & hak akses
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'Kepala Sekolah') {
    header("Location: ../../index.php");
    exit;
}

// 1. AMBIL DATA STATISTIK REAL
$q_siswa = mysqli_query($conn, "SELECT COUNT(id_siswa) as total FROM siswa");
$total_siswa = mysqli_fetch_assoc($q_siswa)['total'];

$q_dinilai = mysqli_query($conn, "SELECT COUNT(DISTINCT id_siswa) as total FROM penilaian");
$siswa_dinilai = mysqli_fetch_assoc($q_dinilai)['total'];

$q_kriteria = mysqli_query($conn, "SELECT COUNT(id_kriteria) as total FROM kriteria");
$total_kriteria = mysqli_fetch_assoc($q_kriteria)['total'];

// 2. KALKULASI MOORA UNTUK CHART (Top 5 Siswa Terbaik)
$q_k = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id_kriteria ASC");
$kriteria = []; while($r = mysqli_fetch_assoc($q_k)) $kriteria[$r['id_kriteria']] = $r;

$q_s = mysqli_query($conn, "SELECT * FROM siswa");
$siswa = []; $matriks = [];
while($r = mysqli_fetch_assoc($q_s)){
    $id = $r['id_siswa'];
    $siswa[$id] = $r;
    $q_n = mysqli_query($conn, "SELECT id_kriteria, nilai FROM penilaian WHERE id_siswa=$id");
    while($n = mysqli_fetch_assoc($q_n)) $matriks[$id][$n['id_kriteria']] = $n['nilai'];
}

// Hitung Pembagi MOORA
$pembagi = [];
foreach($kriteria as $id_k => $k){
    $sum = 0;
    foreach($siswa as $id_s => $s){
        $val = isset($matriks[$id_s][$id_k]) ? $matriks[$id_s][$id_k] : 0;
        $sum += pow($val, 2);
    }
    $pembagi[$id_k] = sqrt($sum);
}

// Hitung Skor Yi
$hasil_moora = [];
foreach($siswa as $id_s => $s){
    if(!isset($matriks[$id_s])) continue;
    $yi = 0;
    foreach($kriteria as $id_k => $k){
        $val = isset($matriks[$id_s][$id_k]) ? $matriks[$id_s][$id_k] : 0;
        $norm = $pembagi[$id_k] == 0 ? 0 : $val / $pembagi[$id_k];
        $terbobot = $norm * $k['bobot'];
        if(strtolower($k['sifat']) == 'benefit') $yi += $terbobot;
        else $yi -= $terbobot;
    }
    $hasil_moora[] = ['nama' => $s['nama_siswa'], 'skor' => $yi];
}

// Urutkan dari terbesar ke terkecil dan ambil 5 teratas
usort($hasil_moora, function($a, $b){ return $b['skor'] <=> $a['skor']; });
$top5 = array_slice($hasil_moora, 0, 5);

$chart_labels = [];
$chart_data = [];
foreach($top5 as $t) {
    $nama = strlen($t['nama']) > 15 ? substr($t['nama'], 0, 15) . '...' : $t['nama'];
    $chart_labels[] = $nama;
    $chart_data[] = round($t['skor'], 4);
}

// Include layout (Path disesuaikan)
require '../../includes/header.php';
require '../../includes/sidebar.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
        <h2 class="text-3xl font-bold text-gray-800">Executive Dashboard</h2>
        <p class="text-gray-500 mt-2 text-sm md:text-base">
            Selamat datang, <span class="font-bold text-blue-600"><?= $_SESSION['nama_lengkap']; ?></span>! 
        </p>
    </div>
    <div class="inline-flex items-center px-4 py-2 bg-white border border-gray-100 rounded-xl shadow-sm text-sm font-medium text-gray-600">
        <i class="fas fa-user-tie text-blue-500 mr-2"></i> Role: 
        <span class="ml-1 font-bold text-gray-800 uppercase tracking-wider"><?= $_SESSION['role']; ?></span>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
    <a href="../hasil_moora.php" class="bg-gradient-to-r from-blue-600 to-blue-500 p-6 rounded-2xl shadow-md text-white hover:shadow-lg hover:-translate-y-1 transition-all flex items-center justify-between group">
        <div>
            <h3 class="text-xl font-bold mb-1">Laporan MOORA</h3>
            <p class="text-blue-100 text-sm">Lihat hasil perankingan metode MOORA</p>
        </div>
        <div class="bg-white/20 p-4 rounded-full group-hover:bg-white/30 transition-colors">
            <i class="fas fa-chart-bar text-2xl"></i>
        </div>
    </a>
    <a href="../hasil_vikor.php" class="bg-gradient-to-r from-purple-600 to-purple-500 p-6 rounded-2xl shadow-md text-white hover:shadow-lg hover:-translate-y-1 transition-all flex items-center justify-between group">
        <div>
            <h3 class="text-xl font-bold mb-1">Laporan VIKOR</h3>
            <p class="text-purple-100 text-sm">Lihat hasil perankingan metode VIKOR</p>
        </div>
        <div class="bg-white/20 p-4 rounded-full group-hover:bg-white/30 transition-colors">
            <i class="fas fa-chart-line text-2xl"></i>
        </div>
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center gap-4">
        <div class="bg-blue-50 p-4 rounded-xl text-blue-500">
            <i class="fas fa-users text-2xl"></i>
        </div>
        <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Siswa</p>
            <h3 class="text-2xl font-black text-gray-800"><?= $total_siswa; ?></h3>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center gap-4">
        <div class="bg-indigo-50 p-4 rounded-xl text-indigo-500">
            <i class="fas fa-list-check text-2xl"></i>
        </div>
        <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Kriteria SPK</p>
            <h3 class="text-2xl font-black text-gray-800"><?= $total_kriteria; ?></h3>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center gap-4">
        <div class="bg-teal-50 p-4 rounded-xl text-teal-500">
            <i class="fas fa-check-double text-2xl"></i>
        </div>
        <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Siswa Dinilai</p>
            <h3 class="text-2xl font-black text-gray-800"><?= $siswa_dinilai; ?></h3>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-gray-100 mb-8">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
        <div>
            <h3 class="text-xl font-bold text-gray-800">Top 5 Peringkat Terbaik (Metode MOORA)</h3>
            <p class="text-sm text-gray-500 mt-1">Siswa dengan perolehan skor akhir (Yi) tertinggi bulan ini.</p>
        </div>
        <a href="../hasil_moora.php" class="mt-4 sm:mt-0 bg-blue-50 hover:bg-blue-100 text-blue-600 px-4 py-2 rounded-xl text-sm font-semibold transition-all">
            Lihat Tabel Lengkap &rarr;
        </a>
    </div>
    
    <div class="relative h-80 w-full">
        <canvas id="kepsekChart"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('kepsekChart').getContext('2d');
        
        let gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(59, 130, 246, 0.9)'); // blue-500
        gradient.addColorStop(1, 'rgba(59, 130, 246, 0.2)');

        const chartLabels = <?= json_encode($chart_labels); ?>;
        const chartData = <?= json_encode($chart_data); ?>;

        new Chart(ctx, {
            type: 'bar', 
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Skor Akhir (Yi)',
                    data: chartData,
                    backgroundColor: gradient,
                    borderColor: 'rgba(29, 78, 216, 1)', // blue-700
                    borderWidth: 1,
                    borderRadius: 8,
                    barThickness: 50,
                    hoverBackgroundColor: 'rgba(37, 99, 235, 1)' 
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(17, 24, 39, 0.9)',
                        padding: 14,
                        titleFont: { family: 'Poppins', size: 14, weight: 'bold' },
                        bodyFont: { family: 'Poppins', size: 13 },
                        callbacks: {
                            label: function(context) { return 'Skor MOORA: ' + context.parsed.y; }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f3f4f6', drawBorder: false, borderDash: [5, 5] },
                        ticks: { font: { family: 'Poppins' }, color: '#6b7280' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Poppins', weight: '500' }, color: '#4b5563' }
                    }
                }
            }
        });
    });
</script>

<?php require '../../includes/footer.php'; ?>