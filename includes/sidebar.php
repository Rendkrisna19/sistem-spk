<?php
// includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);

// --- METODE DETEKSI HOST (ANTI DOUBLE VIEWS/VIEWS) ---
$host = $_SERVER['HTTP_HOST'];
if ($host == 'localhost' || $host == '127.0.0.1') {
    // Jika di localhost, sesuaikan nama folder project-mu (contoh: /spk_siswa)
    // Pastikan ini sesuai dengan nama folder di htdocs kamu
    $base_url = "/sistem-spk"; 
} else {
    // Jika di hosting, base_url adalah kosong (karena file langsung di public_html)
    $base_url = ""; 
}

function is_active($page, $currentPage) {
    return $currentPage == $page ? 'bg-green-600 text-white shadow-md shadow-green-200' : 'text-gray-500 hover:bg-green-50 hover:text-green-600 font-medium';
}
function icon_active($page, $currentPage) {
    return $currentPage == $page ? 'text-white' : 'text-gray-400';
}
?>

<aside id="sidebar" class="bg-white w-64 h-full flex flex-col flex-shrink-0 border-r border-gray-100 fixed md:relative z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out shadow-2xl md:shadow-none">
    
    <div class="p-6 hidden md:block border-b border-gray-50">
        <h1 class="text-xl font-bold text-green-600 flex items-center gap-2">
            <i class="fas fa-trophy"></i> SPK Prestasi
        </h1>
        <p class="text-[11px] text-gray-400 mt-1 font-semibold uppercase tracking-wider">Metode MOORA & VIKOR</p>
    </div>

    <div class="px-4 pt-6 pb-2">
        <div class="bg-gradient-to-br from-green-50 to-green-100/50 p-4 rounded-2xl border border-green-100/50 text-center shadow-sm">
            <p class="text-xs text-gray-500 mb-1">Selamat Datang,</p>
            <p class="font-bold text-gray-800 truncate"><?= isset($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'User'; ?></p>
            <span class="text-[10px] font-bold tracking-wider bg-green-600 text-white px-3 py-1 rounded-md mt-2 inline-block uppercase shadow-sm">
                <?= isset($_SESSION['role']) ? $_SESSION['role'] : 'Admin'; ?>
            </span>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto px-4 py-4 scrollbar-hide">
        <nav class="space-y-1.5">
            
            <?php 
            // Tentukan link dashboard berdasarkan role
            $dashboard_link = ($_SESSION['role'] == 'Kepala Sekolah') ? $base_url . '/views/kepala-sekolah/dashboard.php' : $base_url . '/views/dashboard.php'; 
            ?>
            <a href="<?= $dashboard_link ?>" class="flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 <?= is_active('dashboard.php', $currentPage) ?>">
                <i class="fas fa-home w-5 text-center text-lg <?= icon_active('dashboard.php', $currentPage) ?>"></i> 
                <span class="text-sm">Dashboard</span>
            </a>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'Admin') : ?>
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-6 mb-3 px-3">Master Data</div>
                
                <a href="<?= $base_url ?>/views/data_siswa.php" class="flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 <?= is_active('data_siswa.php', $currentPage) ?>">
                    <i class="fas fa-users w-5 text-center text-lg <?= icon_active('data_siswa.php', $currentPage) ?>"></i> 
                    <span class="text-sm">Data Siswa</span>
                </a>
                
                <a href="<?= $base_url ?>/views/kriteria.php" class="flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 <?= is_active('kriteria.php', $currentPage) ?>">
                    <i class="fas fa-list-check w-5 text-center text-lg <?= icon_active('kriteria.php', $currentPage) ?>"></i> 
                    <span class="text-sm">Kriteria & Bobot</span>
                </a>

                <a href="<?= $base_url ?>/views/users.php" class="flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 <?= is_active('users.php', $currentPage) ?>">
                    <i class="fas fa-user-shield w-5 text-center text-lg <?= icon_active('users.php', $currentPage) ?>"></i> 
                    <span class="text-sm">Pengguna Sistem</span>
                </a>
            <?php endif; ?>

            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-6 mb-3 px-3">Proses Penilaian (Import)</div>
            
            <!-- Menu Proses MOORA (Di dalamnya nanti ada fitur import Excel & Step Perhitungan) -->
            <a href="<?= $base_url ?>/views/hasil_moora.php" class="flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 <?= is_active('proses_moora.php', $currentPage) ?>">
                <i class="fas fa-file-import w-5 text-center text-lg <?= icon_active('hasil_moora.php', $currentPage) ?>"></i> 
                <span class="text-sm">Proses MOORA</span>
            </a>
            
            <!-- Menu Proses VIKOR (Di dalamnya nanti ada fitur import Excel & Step Perhitungan) -->
            <a href="<?= $base_url ?>/views/hasil_vikor.php" class="flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 <?= is_active('hasil_vikor.php', $currentPage) ?>">
                <i class="fas fa-file-import w-5 text-center text-lg <?= icon_active('hasil_vikor.php', $currentPage) ?>"></i> 
                <span class="text-sm">Proses VIKOR</span>
            </a>

            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-6 mb-3 px-3">Laporan Akhir</div>
            
            <!-- Menu Hasil Perankingan (Menampilkan komparasi hasil akhir kedua metode) -->
            <a href="<?= $base_url ?>/views/hasil_perankingan.php" class="flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 <?= is_active('hasil_perankingan.php', $currentPage) ?>">
                <i class="fas fa-medal w-5 text-center text-lg <?= icon_active('hasil_perankingan.php', $currentPage) ?>"></i> 
                <span class="text-sm">Hasil Perankingan</span>
            </a>
        </nav>
    </div>

    <div class="p-4 border-t border-gray-100 bg-white">
        <a href="<?= $base_url ?>/functions/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?')" class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl text-red-500 bg-red-50 hover:bg-red-500 hover:text-white font-semibold transition-all duration-300">
            <i class="fas fa-power-off"></i> <span>Keluar Sistem</span>
        </a>
    </div>
</aside>

<main class="flex-1 flex flex-col h-screen overflow-hidden relative">
    <div class="flex-1 overflow-y-auto w-full px-4 pt-20 pb-8 md:p-8 md:pt-8 bg-gray-50/50">