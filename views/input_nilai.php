<?php
// views/input_nilai.php
session_start();
require '../config/database.php';

// Cek sesi & batasi akses
if (!isset($_SESSION['login'])) {
    header("Location: ../index.php");
    exit;
}

// Ambil data siswa untuk dropdown
$siswa = mysqli_query($conn, "SELECT id_siswa, nisn, nama_siswa FROM siswa ORDER BY nama_siswa ASC");

// Ambil data kriteria untuk form dinamis
$kriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id_kriteria ASC");

require '../includes/header.php';
require '../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="mb-6">
    <h2 class="text-3xl font-bold text-gray-800">Input Nilai Alternatif</h2>
    <p class="text-gray-500 mt-1">Masukkan data metrik untuk dikalkulasi oleh sistem MOORA & VIKOR.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8">
        <form action="../functions/proses_nilai.php" method="POST">
            
            <div class="mb-8 p-5 bg-green-50 border border-green-100 rounded-xl">
                <label class="block text-sm font-bold text-green-800 mb-2">
                    <i class="fas fa-user-graduate mr-2"></i> Pilih Siswa (Alternatif)
                </label>
                <select name="id_siswa" required class="w-full border border-green-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-green-600 focus:border-green-600 outline-none bg-white text-gray-700 transition-all cursor-pointer shadow-sm">
                    <option value="">-- Pilih Siswa --</option>
                    <?php while($s = mysqli_fetch_assoc($siswa)) : ?>
                        <option value="<?= $s['id_siswa'] ?>"><?= htmlspecialchars($s['nisn']) ?> - <?= htmlspecialchars($s['nama_siswa']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <h3 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-2">Form Parameter Penilaian</h3>
            
            <div class="space-y-5">
                <?php 
                mysqli_data_seek($kriteria, 0);
                while($k = mysqli_fetch_assoc($kriteria)) : 
                    $is_benefit = strtolower($k['sifat']) == 'benefit';
                    $badge_color = $is_benefit ? 'bg-blue-100 text-blue-700 border-blue-200' : 'bg-red-100 text-red-700 border-red-200';
                ?>
                <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-4 p-4 rounded-xl border border-gray-50 hover:bg-gray-50 transition-colors">
                    <div class="md:w-1/2">
                        <label class="text-sm font-semibold text-gray-800 block mb-1">
                            <?= htmlspecialchars($k['kode_kriteria']) ?> - <?= htmlspecialchars($k['nama_kriteria']) ?> 
                        </label>
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-md border <?= $badge_color ?> uppercase tracking-wider">
                            <?= htmlspecialchars($k['sifat']) ?>
                        </span>
                    </div>
                    <div class="md:w-1/2 relative">
                        <input type="number" step="0.01" min="0" max="100" name="nilai[<?= $k['id_kriteria'] ?>]" required placeholder="Skala 0 - 100" class="w-full border border-gray-300 rounded-xl pl-4 pr-12 py-2.5 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none transition-all bg-white">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none text-gray-400 text-sm font-medium">
                            / 100
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <div class="mt-8 pt-6 border-t border-gray-100 flex justify-end">
                <button type="submit" name="simpan_nilai" class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded-xl shadow-md hover:shadow-lg transition-all font-semibold flex items-center gap-2">
                    <i class="fas fa-save"></i> Simpan Penilaian
                </button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-1 space-y-4">
        <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl shadow-sm border border-gray-700 p-6 text-white">
            <h3 class="text-lg font-bold mb-3 flex items-center gap-2">
                <i class="fas fa-info-circle text-blue-400"></i> Panduan Input SPK
            </h3>
            <p class="text-sm text-gray-300 mb-4 leading-relaxed">
                Untuk menjaga akurasi perhitungan normalisasi pada matriks <strong>MOORA</strong> dan <strong>VIKOR</strong>, nilai yang diinput harus mengikuti regulasi berikut:
            </p>
            <ul class="space-y-3 text-sm text-gray-300">
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-green-400 mt-1"></i>
                    <span><strong>Skala 0 - 100:</strong> Masukkan nilai riil (contoh: 85.50). Sistem tidak menerima nilai minus atau lebih dari 100.</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-arrow-up text-blue-400 mt-1"></i>
                    <span><strong>Benefit (Keuntungan):</strong> Semakin besar nilai yang Anda input, semakin tinggi skor akhirnya.</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-arrow-down text-red-400 mt-1"></i>
                    <span><strong>Cost (Biaya):</strong> Semakin kecil nilai yang Anda input, semakin tinggi skor akhirnya (contoh: Jumlah Alpa).</span>
                </li>
            </ul>
        </div>
        
        <div class="bg-blue-50 rounded-2xl p-5 border border-blue-100">
            <div class="flex gap-3">
                <i class="fas fa-lightbulb text-yellow-500 text-xl"></i>
                <div>
                    <h4 class="font-bold text-blue-900 text-sm">Automasi Kalkulasi</h4>
                    <p class="text-xs text-blue-700 mt-1 leading-relaxed">
                        Anda tidak perlu menghitung bobot secara manual di sini. Masukkan saja nilai murni siswa. Sistem akan otomatis membagi nilai dengan pembagi matriks dan mengkalikannya dengan bobot.
                    </p>
                </div>
            </div>
        </div>
    </div>

</div>

<?php 
if(isset($_SESSION['alert'])) { 
    $alert = $_SESSION['alert'];
?>
<script>
    Swal.fire({
        icon: '<?= $alert['icon'] ?>',
        title: '<?= $alert['title'] ?>',
        text: '<?= $alert['text'] ?>',
        confirmButtonColor: '#16a34a',
        timer: 3500,
        borderRadius: '1rem'
    });
</script>
<?php 
    unset($_SESSION['alert']); 
} 
?>

<?php require '../includes/footer.php'; ?>