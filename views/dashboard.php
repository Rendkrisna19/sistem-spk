<?php
// views/dashboard.php
session_start();
require '../config/database.php';

// Pengecekan sesi, jika belum login arahkan ke index.php
if (!isset($_SESSION['login'])) {
    header("Location: ../index.php");
    exit;
}

// 1. AMBIL DATA REAL DARI DATABASE
$q_siswa = mysqli_query($conn, "SELECT COUNT(id_siswa) as total FROM siswa");
$total_siswa = mysqli_fetch_assoc($q_siswa)['total'];

$q_kriteria = mysqli_query($conn, "SELECT COUNT(id_kriteria) as total FROM kriteria");
$total_kriteria = mysqli_fetch_assoc($q_kriteria)['total'];

$q_dinilai = mysqli_query($conn, "SELECT COUNT(DISTINCT id_siswa) as total FROM penilaian");
$siswa_dinilai = mysqli_fetch_assoc($q_dinilai)['total'];

// 2. DATA UNTUK GRAFIK (Top 5 Siswa Berdasarkan Rata-rata Skala Prestasi 1-5)
$q_chart = mysqli_query($conn, "
    SELECT s.nama_siswa, AVG(p.nilai) as rata_rata 
    FROM siswa s 
    JOIN penilaian p ON s.id_siswa = p.id_siswa 
    GROUP BY s.id_siswa 
    ORDER BY rata_rata DESC 
    LIMIT 5
");

$chart_labels = [];
$chart_data = [];

while ($row = mysqli_fetch_assoc($q_chart)) {
    $nama = strlen($row['nama_siswa']) > 15 ? substr($row['nama_siswa'], 0, 15) . '...' : $row['nama_siswa'];
    $chart_labels[] = $nama;
    $chart_data[] = round($row['rata_rata'], 2);
}

if (empty($chart_labels)) {
    $chart_labels = ['Belum ada data'];
    $chart_data = [0];
}

require '../includes/header.php';
require '../includes/sidebar.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
        <h2 class="text-3xl font-extrabold text-gray-800 flex items-center gap-3">
            🎯 Dashboard Prestasi
        </h2>
        <p class="text-gray-500 mt-2 text-sm md:text-base font-medium">
            Selamat datang kembali, <span class="font-bold text-blue-600"><?= $_SESSION['nama_lengkap']; ?></span>! 
        </p>
    </div>
    <div class="inline-flex items-center px-4 py-2 bg-white border border-gray-200 rounded-xl shadow-sm text-sm font-medium text-gray-600">
        <i class="fas fa-user-shield text-blue-500 mr-2"></i> Akses: 
        <span class="ml-1 font-bold text-gray-800 uppercase tracking-wider"><?= $_SESSION['role']; ?></span>
    </div>
</div>

<?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'Kepala Sekolah') : ?>
<div class="mb-8 bg-gradient-to-r from-purple-50 to-purple-100/50 border border-purple-200 p-5 rounded-2xl shadow-sm flex items-start gap-4">
    <div class="bg-purple-600 p-3 rounded-xl text-white shadow-sm shrink-0">
        <i class="fas fa-chart-pie text-xl"></i>
    </div>
    <div>
        <h4 class="font-bold text-purple-900 mb-1">Informasi Pemantauan</h4>
        <p class="text-sm text-purple-800 leading-relaxed">
            Sebagai Kepala Sekolah, Anda dapat memantau hasil perankingan siswa berprestasi menggunakan algoritma komparasi <strong>MOORA</strong> dan <strong>VIKOR</strong> melalui menu <em>Hasil Perankingan</em>.
        </p>
    </div>
</div>
<?php endif; ?>

<!-- STATISTIK KARTU -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center justify-between hover:shadow-md hover:border-blue-200 transition-all group">
        <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Total Alternatif</p>
            <h3 class="text-4xl font-black text-gray-800 group-hover:text-blue-600 transition-colors"><?= $total_siswa; ?></h3>
            <p class="text-xs text-gray-500 mt-2 font-medium">Siswa / Tim terdaftar</p>
        </div>
        <div class="bg-blue-50 p-4 rounded-2xl text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-all shadow-sm">
            <i class="fas fa-users text-3xl"></i>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center justify-between hover:shadow-md hover:border-yellow-200 transition-all group">
        <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Parameter Penilaian</p>
            <h3 class="text-4xl font-black text-gray-800 group-hover:text-yellow-500 transition-colors"><?= $total_kriteria; ?></h3>
            <p class="text-xs text-gray-500 mt-2 font-medium">Kriteria SPK Aktif</p>
        </div>
        <div class="bg-yellow-50 p-4 rounded-2xl text-yellow-500 group-hover:bg-yellow-500 group-hover:text-white transition-all shadow-sm">
            <i class="fas fa-list-check text-3xl"></i>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center justify-between hover:shadow-md hover:border-purple-200 transition-all group">
        <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Data Diproses</p>
            <h3 class="text-4xl font-black text-gray-800 group-hover:text-purple-600 transition-colors"><?= $siswa_dinilai; ?></h3>
            <p class="text-xs text-gray-500 mt-2 font-medium">Siswa memiliki nilai mentah</p>
        </div>
        <div class="bg-purple-50 p-4 rounded-2xl text-purple-600 group-hover:bg-purple-600 group-hover:text-white transition-all shadow-sm">
            <i class="fas fa-file-import text-3xl"></i>
        </div>
    </div>
</div>

<!-- GRAFIK CHART -->
<div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-gray-100 mb-8 relative overflow-hidden">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 relative z-10">
        <div>
            <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-chart-column text-blue-500"></i> Top 5 Rata-Rata Skala Prestasi
            </h3>
            <p class="text-sm text-gray-500 mt-1">Siswa dengan rata-rata skala tertinggi (Max: 5.0) sebelum diproses SPK.</p>
        </div>
        
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'Admin') : ?>
            <a href="proses_moora.php" class="mt-4 sm:mt-0 bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-all flex items-center gap-2">
                <i class="fas fa-file-excel"></i> Import Data Excel
            </a>
        <?php endif; ?>
    </div>
    
    <div class="relative h-80 w-full z-10">
        <canvas id="dashboardChart"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('dashboardChart').getContext('2d');
        
        const chartLabels = <?= json_encode($chart_labels); ?>;
        const chartData = <?= json_encode($chart_data); ?>;

        // Warna solid tebal untuk juara 1-5 (Emas, Perak, Perunggu, Biru, Ungu)
        const solidColors = [
            '#eab308', // Gold / Juara 1
            '#9ca3af', // Silver / Juara 2
            '#d97706', // Bronze / Juara 3
            '#3b82f6', // Blue / 4
            '#8b5cf6'  // Purple / 5
        ];

        const dashboardChart = new Chart(ctx, {
            type: 'bar', 
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Rata-rata Skala Prestasi',
                    data: chartData,
                    backgroundColor: solidColors,
                    borderWidth: 0, // Dihilangkan agar warnanya pure solid
                    borderRadius: 6, // Ujung melengkung halus
                    barThickness: 50, // Bar tebal dan jelas
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1f2937',
                        padding: 12,
                        titleFont: { family: 'Arial', size: 14, weight: 'bold' },
                        bodyFont: { family: 'Arial', size: 13 },
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return 'Skor Rata-rata: ' + context.parsed.y + ' / 5.00';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5, // Disesuaikan dengan skala 1-5
                        grid: {
                            color: '#f3f4f6', 
                            drawBorder: false,
                        },
                        ticks: { 
                            font: { family: 'Arial', weight: '500' },
                            color: '#6b7280',
                            stepSize: 1 // Lompatan angka 1, 2, 3, 4, 5
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { 
                            font: { family: 'Arial', weight: 'bold' },
                            color: '#374151',
                            padding: 10
                        }
                    }
                },
                animation: {
                    y: { duration: 1200, easing: 'easeOutQuart' }
                }
            }
        });
    });
</script>

<?php require '../includes/footer.php'; ?>