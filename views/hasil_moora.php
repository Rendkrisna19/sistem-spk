<?php
// views/hasil_moora.php
session_start();
require '../config/database.php';

if (!isset($_SESSION['login'])) { header("Location: ../index.php"); exit; }

// =========================================================================
// 1. PROSES IMPORT EXCEL OTOMATIS
// =========================================================================
if (isset($_POST['upload_excel']) && isset($_FILES['file_excel'])) {
    // Cek keberadaan library
    if (!file_exists('../vendor/autoload.php')) {
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Library Missing', 'text' => 'PhpSpreadsheet belum diinstall. Jalankan composer require phpoffice/phpspreadsheet di localhost lalu upload folder vendor ke hosting.'];
        header("Location: hasil_moora.php");
        exit;
    }

    require '../vendor/autoload.php';

    try {
        $file = $_FILES['file_excel']['tmp_name'];
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        $data_siswa = []; 
        $start_reading = false;

        foreach ($rows as $row) {
            $col0 = trim(strval($row[0]));
            // Deteksi baris awal tabel (mencari kolom header 'NO')
            if (strtoupper($col0) == 'NO') {
                $start_reading = true;
                continue;
            }
            if (!$start_reading || empty($col0)) continue;

            $jenis_lomba = trim(strval($row[2]));
            $juara_raw   = trim(strval($row[3]));
            $tingkat_raw = trim(strval($row[4]));
            $keterangan  = trim(strval($row[6]));

            // Kolom keterangan kadang berisi beberapa nama dipisah koma (misal: "Hanifah, Vioren")
            $names = explode(',', $keterangan);
            foreach($names as $n) {
                // Bersihkan nama dari imbuhan kelas di akhir kalimat (misal "Wira Madha 8.1" jadi "Wira Madha")
                $n = trim(preg_replace('/[0-9.]+$/', '', $n));
                if (empty($n) || strtolower($n) == 'keterangan') continue;

                if (!isset($data_siswa[$n])) {
                    $data_siswa[$n] = ['tingkat' => 1, 'lomba' => [], 'juara' => 1];
                }

                // --- ALGORITMA EXTRAKSI PRESTASI (C1, C2, C3) ---
                
                // C1: Tingkat (Nasional=5, Provinsi=4, Kabupaten=3, Kecamatan=2, default 1)
                $t = strtolower($tingkat_raw);
                $val_c1 = 1;
                if (strpos($t, 'nasional') !== false || strpos($t, 'internasional') !== false) $val_c1 = 5;
                elseif (strpos($t, 'provinsi') !== false || strpos($t, 'propinsi') !== false) $val_c1 = 4;
                elseif (strpos($t, 'kabupaten') !== false || strpos($t, 'kota') !== false) $val_c1 = 3;
                elseif (strpos($t, 'kecamatan') !== false) $val_c1 = 2;
                if ($val_c1 > $data_siswa[$n]['tingkat']) $data_siswa[$n]['tingkat'] = $val_c1; // Ambil yang tertinggi

                // C2: Lintas Multitalenta (Hitung uniknya bidang lomba yang diikuti)
                if (!empty($jenis_lomba) && !in_array(strtolower($jenis_lomba), $data_siswa[$n]['lomba'])) {
                    $data_siswa[$n]['lomba'][] = strtolower($jenis_lomba);
                }

                // C3: Pencapaian (Juara 1/Umum/Terbaik/Emas=5, Juara 2=4, Juara 3=3, Harapan=2)
                $j = strtolower($juara_raw);
                $val_c3 = 1;
                if (strpos($j, '1') !== false || strpos($j, 'terbaik') !== false || strpos($j, 'emas') !== false || strpos($j, 'umum') !== false) $val_c3 = 5;
                elseif (strpos($j, '2') !== false || strpos($j, 'perak') !== false) $val_c3 = 4;
                elseif (strpos($j, '3') !== false || strpos($j, 'perunggu') !== false) $val_c3 = 3;
                elseif (strpos($j, 'harapan') !== false || strpos($j, '4') !== false) $val_c3 = 2;
                if ($val_c3 > $data_siswa[$n]['juara']) $data_siswa[$n]['juara'] = $val_c3;
            }
        }

        // --- SIMPAN KE DATABASE ---
        mysqli_begin_transaction($conn);
        
        // Hapus data penilaian & siswa lama agar direset dengan data excel yang baru
        mysqli_query($conn, "DELETE FROM penilaian");
        mysqli_query($conn, "DELETE FROM siswa");
        mysqli_query($conn, "ALTER TABLE siswa AUTO_INCREMENT = 1");

        // Ambil ID Kriteria C1, C2, C3
        $q_k = mysqli_query($conn, "SELECT id_kriteria, kode_kriteria FROM kriteria");
        $k_map = [];
        while($r = mysqli_fetch_assoc($q_k)) { $k_map[strtoupper($r['kode_kriteria'])] = $r['id_kriteria']; }

        foreach ($data_siswa as $nama => $data) {
            $val_c2 = count($data['lomba']);
            if ($val_c2 > 5) $val_c2 = 5; // Maksimal point C2 adalah 5
            if ($val_c2 < 1) $val_c2 = 1;

            // Generate NISN/ID acak untuk keperluan sistem
            $nisn = 'PRS-' . rand(1000, 9999); 
            $q_in = mysqli_prepare($conn, "INSERT INTO siswa (nisn, nama_siswa) VALUES (?, ?)");
            mysqli_stmt_bind_param($q_in, "ss", $nisn, $nama);
            mysqli_stmt_execute($q_in);
            $id_siswa = mysqli_insert_id($conn);

            // Insert ke tabel penilaian
            $insert_nilai = mysqli_prepare($conn, "INSERT INTO penilaian (id_siswa, id_kriteria, nilai) VALUES (?, ?, ?)");
            if (isset($k_map['C1'])) { mysqli_stmt_bind_param($insert_nilai, "iid", $id_siswa, $k_map['C1'], $data['tingkat']); mysqli_stmt_execute($insert_nilai); }
            if (isset($k_map['C2'])) { $v2 = (float)$val_c2; mysqli_stmt_bind_param($insert_nilai, "iid", $id_siswa, $k_map['C2'], $v2); mysqli_stmt_execute($insert_nilai); }
            if (isset($k_map['C3'])) { mysqli_stmt_bind_param($insert_nilai, "iid", $id_siswa, $k_map['C3'], $data['juara']); mysqli_stmt_execute($insert_nilai); }
        }

        mysqli_commit($conn);
        $_SESSION['alert'] = ['icon' => 'success', 'title' => 'Import Sukses!', 'text' => 'Data Excel berhasil diproses menjadi matriks keputusan.'];

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal Import', 'text' => 'Error: ' . $e->getMessage()];
    }
    header("Location: hasil_moora.php");
    exit;
}

// =========================================================================
// 2. PROSES ALGORITMA MOORA
// =========================================================================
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

// Menghitung Pembagi
$pembagi = [];
foreach ($kriteria as $id_k => $k) {
    $sum_kuadrat = 0;
    foreach ($siswa as $id_s => $s) {
        $nilai = isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0;
        $sum_kuadrat += pow($nilai, 2);
    }
    $pembagi[$id_k] = sqrt($sum_kuadrat);
}

// Normalisasi Matriks & Perhitungan Yi
$hasil_moora = [];
$matriks_norm = [];
foreach ($siswa as $id_s => $s) {
    $yi = 0; 
    if(!isset($matriks_x[$id_s])) continue;

    foreach ($kriteria as $id_k => $k) {
        $nilai_awal = isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0;
        $nilai_normalisasi = ($pembagi[$id_k] == 0) ? 0 : ($nilai_awal / $pembagi[$id_k]);
        $matriks_norm[$id_s][$id_k] = $nilai_normalisasi;
        
        $nilai_terbobot = $nilai_normalisasi * $k['bobot'];
        if (strtolower($k['sifat']) == 'benefit') { $yi += $nilai_terbobot; } 
        else { $yi -= $nilai_terbobot; }
    }
    
    $hasil_moora[] = [
        'id_siswa' => $id_s,
        'nama_siswa' => htmlspecialchars($s['nama_siswa'], ENT_QUOTES, 'UTF-8'),
        'skor_yi' => number_format($yi, 4)
    ];
}

usort($hasil_moora, function($a, $b) { return $b['skor_yi'] <=> $a['skor_yi']; });
foreach ($hasil_moora as $index => &$row) { $row['rank'] = $index + 1; }
unset($row);
$json_hasil = json_encode($hasil_moora);

require '../includes/header.php';
require '../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="mb-6 flex flex-col md:flex-row md:justify-between md:items-center gap-4 print:hidden">
    <div>
        <h2 class="text-3xl font-bold text-gray-800">Proses MOORA</h2>
        <p class="text-gray-500 mt-1">Import data prestasi siswa dan lihat detail perhitungannya.</p>
    </div>
</div>

<!-- BOX UPLOAD EXCEL -->
<div class="bg-white rounded-2xl shadow-sm border border-green-100 p-6 mb-8 print:hidden">
    <h3 class="text-lg font-bold text-gray-800 mb-4"><i class="fas fa-file-excel text-green-600 mr-2"></i> Import Data Excel</h3>
    <form action="" method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row gap-4 items-center">
        <div class="flex-1 w-full relative">
            <input type="file" name="file_excel" accept=".xls,.xlsx,.csv" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 border border-gray-200 rounded-xl cursor-pointer bg-gray-50">
        </div>
        <button type="submit" name="upload_excel" class="w-full md:w-auto bg-green-600 hover:bg-green-700 text-white px-6 py-2.5 rounded-xl shadow-md transition-all font-medium flex items-center justify-center gap-2">
            <i class="fas fa-cloud-upload-alt"></i> Mulai Proses
        </button>
    </form>
    <p class="text-xs text-gray-400 mt-2">*Upload file Excel laporan sekolah. Kolom TINGKAT, JENIS LOMBA, dan JUARA akan diproses otomatis.</p>
</div>

<?php if(count($siswa) > 0): ?>

<!-- ACCORDION MATRIKS (BISA DI-KLIK/DIBUKA) -->
<details class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-4 print:hidden group">
    <summary class="font-bold text-gray-800 p-5 cursor-pointer flex justify-between items-center bg-gray-50 rounded-2xl group-open:rounded-b-none transition-all">
        <span><i class="fas fa-table text-blue-500 mr-2"></i> 1. Matriks Keputusan (X) Mentah</span>
        <i class="fas fa-chevron-down text-gray-400 group-open:rotate-180 transition-transform"></i>
    </summary>
    <div class="p-5 border-t border-gray-100 overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-gray-100 text-gray-700">
                    <th class="py-2 px-4 border">Alternatif Siswa</th>
                    <?php foreach ($kriteria as $k): ?>
                        <th class="py-2 px-4 border text-center"><?= $k['kode_kriteria'] ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($siswa as $id_s => $s): ?>
                <tr>
                    <td class="py-2 px-4 border font-medium"><?= $s['nama_siswa'] ?></td>
                    <?php foreach ($kriteria as $id_k => $k): ?>
                        <td class="py-2 px-4 border text-center"><?= isset($matriks_x[$id_s][$id_k]) ? $matriks_x[$id_s][$id_k] : 0 ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</details>

<details class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-8 print:hidden group">
    <summary class="font-bold text-gray-800 p-5 cursor-pointer flex justify-between items-center bg-gray-50 rounded-2xl group-open:rounded-b-none transition-all">
        <span><i class="fas fa-calculator text-purple-500 mr-2"></i> 2. Matriks Normalisasi</span>
        <i class="fas fa-chevron-down text-gray-400 group-open:rotate-180 transition-transform"></i>
    </summary>
    <div class="p-5 border-t border-gray-100 overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-gray-100 text-gray-700">
                    <th class="py-2 px-4 border">Alternatif Siswa</th>
                    <?php foreach ($kriteria as $k): ?>
                        <th class="py-2 px-4 border text-center"><?= $k['kode_kriteria'] ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($siswa as $id_s => $s): ?>
                <tr>
                    <td class="py-2 px-4 border font-medium"><?= $s['nama_siswa'] ?></td>
                    <?php foreach ($kriteria as $id_k => $k): ?>
                        <td class="py-2 px-4 border text-center text-gray-500"><?= isset($matriks_norm[$id_s][$id_k]) ? number_format($matriks_norm[$id_s][$id_k], 4) : 0 ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</details>

<!-- HASIL AKHIR (PAGINATION) -->
<h3 class="text-xl font-bold text-gray-800 mb-4"><i class="fas fa-medal text-yellow-500 mr-2"></i> 3. Hasil Akhir (Perankingan)</h3>
<div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 mb-4 flex flex-col md:flex-row gap-4 print:hidden">
    <div class="flex-1 relative">
        <i class="fas fa-search absolute left-4 top-3 text-gray-400"></i>
        <input type="text" id="searchInput" placeholder="Cari Nama Siswa..." class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none transition-all">
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-blue-50 text-blue-800 text-sm uppercase tracking-wider">
                    <th class="py-4 px-6 border-b border-gray-100 font-semibold w-20 text-center">Rank</th>
                    <th class="py-4 px-6 border-b border-gray-100 font-semibold">Nama Siswa / Tim</th>
                    <th class="py-4 px-6 border-b border-gray-100 font-semibold text-right">Skor MOORA (Yi)</th>
                </tr>
            </thead>
            <tbody id="tableBody" class="text-gray-700"></tbody>
        </table>
    </div>
    <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex justify-between items-center print:hidden">
        <div class="text-sm text-gray-500" id="pageInfo">Menampilkan data...</div>
        <div id="paginationContainer" class="flex items-center gap-2"></div>
    </div>
</div>

<script>
const rawData = <?= $json_hasil ?>;
let filteredData = [...rawData];
const rowsPerPage = 10;
let currentPage = 1;

const tableBody = document.getElementById('tableBody');
const paginationContainer = document.getElementById('paginationContainer');
const pageInfo = document.getElementById('pageInfo');
const searchInput = document.getElementById('searchInput');

function renderTable() {
    tableBody.innerHTML = '';
    const startIndex = (currentPage - 1) * rowsPerPage;
    const endIndex = startIndex + rowsPerPage;
    const paginatedData = filteredData.slice(startIndex, endIndex);

    if (paginatedData.length === 0) {
        tableBody.innerHTML = `<tr><td colspan="3" class="py-10 text-center text-gray-400">Data tidak ditemukan</td></tr>`;
        pageInfo.textContent = 'Menampilkan 0 data';
        paginationContainer.innerHTML = ''; return;
    }

    paginatedData.forEach(row => {
        let rankBadge = `<span class="font-semibold text-gray-600">${row.rank}</span>`;
        let trClass = "hover:bg-blue-50/30 border-b border-gray-50";
        if (row.rank === 1) { rankBadge = `<span class="bg-yellow-400 text-yellow-900 font-bold px-3 py-1 rounded-full text-sm"><i class="fas fa-trophy mr-1"></i> 1</span>`; trClass = "bg-yellow-50/50 border-b border-yellow-100"; }
        else if (row.rank === 2) { rankBadge = `<span class="bg-gray-200 text-gray-700 font-bold px-3 py-1 rounded-full text-sm">2</span>`; }
        else if (row.rank === 3) { rankBadge = `<span class="bg-orange-200 text-orange-800 font-bold px-3 py-1 rounded-full text-sm">3</span>`; }

        tableBody.innerHTML += `<tr class="${trClass}">
            <td class="py-4 px-6 text-center">${rankBadge}</td>
            <td class="py-4 px-6 font-semibold text-gray-800">${row.nama_siswa}</td>
            <td class="py-4 px-6 font-bold text-blue-600 text-right">${row.skor_yi}</td>
        </tr>`;
    });
    renderPagination();
}

function renderPagination() {
    paginationContainer.innerHTML = '';
    const totalPages = Math.ceil(filteredData.length / rowsPerPage);
    const startCount = (currentPage - 1) * rowsPerPage + 1;
    const endCount = Math.min(currentPage * rowsPerPage, filteredData.length);
    pageInfo.innerHTML = `Menampilkan <span class="font-semibold">${startCount}-${endCount}</span> dari <span class="font-semibold">${filteredData.length}</span> data`;

    if (totalPages <= 1) return;
    if (currentPage > 1) paginationContainer.innerHTML += `<button onclick="changePage(${currentPage - 1})" class="px-3 py-1.5 border rounded-lg hover:bg-gray-100"><i class="fas fa-chevron-left"></i></button>`;
    
    for (let i = 1; i <= totalPages; i++) {
        if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
            const activeClass = (i === currentPage) ? 'bg-blue-600 text-white' : 'bg-white hover:bg-gray-50';
            paginationContainer.innerHTML += `<button onclick="changePage(${i})" class="px-3.5 py-1.5 border rounded-lg ${activeClass}">${i}</button>`;
        } else if (i === currentPage - 2 || i === currentPage + 2) {
            paginationContainer.innerHTML += `<span class="px-2 text-gray-400">...</span>`;
        }
    }
    if (currentPage < totalPages) paginationContainer.innerHTML += `<button onclick="changePage(${currentPage + 1})" class="px-3 py-1.5 border rounded-lg hover:bg-gray-100"><i class="fas fa-chevron-right"></i></button>`;
}

window.changePage = function(page) { currentPage = page; renderTable(); }
searchInput.addEventListener('input', function() {
    const keyword = this.value.toLowerCase();
    filteredData = rawData.filter(item => item.nama_siswa.toLowerCase().includes(keyword));
    currentPage = 1; renderTable();
});
renderTable();
</script>

<?php endif; ?>

<?php if(isset($_SESSION['alert'])) { $alert = $_SESSION['alert']; ?>
<script>Swal.fire({icon: '<?= $alert['icon'] ?>', title: '<?= $alert['title'] ?>', text: '<?= $alert['text'] ?>', confirmButtonColor: '#16a34a'});</script>
<?php unset($_SESSION['alert']); } ?>

<?php require '../includes/footer.php'; ?>