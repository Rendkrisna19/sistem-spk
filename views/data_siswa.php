<?php
// views/data_siswa.php
session_start();
require '../config/database.php';

// Cek sesi & batasi akses
if (!isset($_SESSION['login'])) {
    header("Location: ../index.php");
    exit;
}

require '../includes/header.php';
require '../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="mb-6 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
    <div>
        <h2 class="text-3xl font-bold text-gray-800">Rekap Data Siswa</h2>
        <p class="text-gray-500 mt-1">Daftar siswa yang telah di-import dari data prestasi Excel.</p>
    </div>
    
    <?php if ($_SESSION['role'] == 'Admin') : ?>
    <div class="flex gap-2">
        <button onclick="confirmDeleteAll()" class="bg-red-500 hover:bg-red-600 text-white px-5 py-2.5 rounded-xl shadow-sm hover:shadow-md transition-all flex items-center gap-2 font-medium text-sm">
            <i class="fas fa-trash-alt"></i> Hapus Semua Data
        </button>
    </div>
    <?php endif; ?>
</div>

<div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4">
    <div class="flex-1 relative">
        <i class="fas fa-search absolute left-4 top-3 text-gray-400"></i>
        <input type="text" id="keyword" placeholder="Cari NISN atau Nama Siswa..." class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 text-gray-600 text-sm uppercase tracking-wider">
                    <th class="py-4 px-6 font-semibold border-b border-gray-100 w-16 text-center">No</th>
                    <th class="py-4 px-6 font-semibold border-b border-gray-100">NISN (ID Generate)</th>
                    <th class="py-4 px-6 font-semibold border-b border-gray-100">Nama Siswa / Tim</th>
                    <?php if ($_SESSION['role'] == 'Admin') : ?>
                    <th class="py-4 px-6 font-semibold border-b border-gray-100 text-center w-24">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="table-data" class="text-gray-700">
                <tr>
                    <td colspan="4" class="py-8 text-center text-gray-400">
                        <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                        <p>Memuat data...</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div id="pagination-container" class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex justify-center md:justify-end">
    </div>
</div>

<script>
    // --- 1. FUNGSI AJAX SEARCH & PAGINATION ---
    let currentPage = 1;
    let searchTimeout;

    function loadData(page = 1) {
        currentPage = page;
        const keyword = document.getElementById('keyword').value;

        document.getElementById('table-data').innerHTML = `<tr><td colspan="4" class="py-8 text-center text-gray-400"><i class="fas fa-spinner fa-spin text-2xl mb-2 block"></i> Memuat data...</td></tr>`;

        fetch(`../functions/proses_siswa.php?page=${page}&keyword=${encodeURIComponent(keyword)}`)
            .then(response => {
                if (!response.ok) throw new Error("Gagal memuat data");
                return response.json();
            })
            .then(data => {
                document.getElementById('table-data').innerHTML = data.tbody;
                document.getElementById('pagination-container').innerHTML = data.pagination;
            })
            .catch(error => {
                console.error('Error fetching data:', error);
                document.getElementById('table-data').innerHTML = `<tr><td colspan="4" class="py-8 text-center text-red-500"><i class="fas fa-exclamation-circle text-2xl mb-2 block"></i> Gagal terhubung ke server.</td></tr>`;
            });
    }

    document.getElementById('keyword').addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => loadData(1), 300); 
    });

    document.addEventListener("DOMContentLoaded", () => loadData(1));

    // --- 2. FUNGSI HAPUS (SATU-SATU & SEMUA) ---
    function confirmDelete(id, nama) {
        Swal.fire({
            title: 'Hapus ' + nama + '?',
            text: "Data dan nilainya akan dihapus permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#9ca3af',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            borderRadius: '1rem'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../functions/proses_siswa.php?hapus=' + id;
            }
        })
    }

    function confirmDeleteAll() {
        Swal.fire({
            title: 'Hapus SEMUA Data?',
            text: "Seluruh data siswa dan nilai matriks akan direset ke 0. Tindakan ini tidak bisa dibatalkan!",
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#b91c1c',
            cancelButtonColor: '#9ca3af',
            confirmButtonText: 'YA, KOSONGKAN!',
            cancelButtonText: 'Batal',
            borderRadius: '1rem'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../functions/proses_siswa.php?hapus_semua=true';
            }
        })
    }
</script>

<?php 
// Tangkap Notifikasi dari Backend
if(isset($_SESSION['alert'])) { 
    $alert = $_SESSION['alert'];
?>
<script>
    Swal.fire({
        icon: '<?= $alert['icon'] ?>',
        title: '<?= $alert['title'] ?>',
        text: '<?= $alert['text'] ?>',
        confirmButtonColor: '#3b82f6',
        timer: 3000,
        showConfirmButton: false
    });
</script>
<?php 
    unset($_SESSION['alert']); 
} 
?>

<?php require '../includes/footer.php'; ?>