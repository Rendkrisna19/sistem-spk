<?php
session_start();
require '../config/database.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit;
}

$kriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id_kriteria ASC");
$total_bobot_query = mysqli_query($conn, "SELECT SUM(bobot) as total FROM kriteria");
$total_bobot = mysqli_fetch_assoc($total_bobot_query)['total'];
$total_bobot = $total_bobot ? $total_bobot : 0;

require '../includes/header.php';
require '../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-3xl font-bold text-gray-800">Kriteria & Bobot</h2>
        <p class="text-gray-500 mt-1">Parameter penilaian untuk perhitungan MOORA & VIKOR.</p>
    </div>
    <button onclick="openModal('modalTambah')" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg shadow-md transition flex items-center gap-2">
        <i class="fas fa-plus"></i> Tambah Kriteria
    </button>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="bg-blue-50 border border-blue-100 p-4 rounded-xl flex items-start gap-3">
        <i class="fas fa-info-circle text-blue-500 mt-1 text-lg"></i>
        <div>
            <h4 class="font-semibold text-blue-800 text-sm">Info Metode MOORA & VIKOR</h4>
            <p class="text-xs text-blue-600 mt-1">Sifat <b>Benefit</b> berarti nilai semakin besar semakin baik. Sifat <b>Cost</b> berarti nilai semakin kecil semakin baik. Pastikan penentuan sifat sudah benar.</p>
        </div>
    </div>
    <div class="bg-white border <?= $total_bobot == 1 ? 'border-green-200' : 'border-yellow-200' ?> p-4 rounded-xl flex items-center justify-between shadow-sm">
        <div>
            <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Total Bobot Saat Ini</h4>
            <p class="text-xs text-gray-400 mt-1">Idealnya total bobot adalah 1 (atau 100%)</p>
        </div>
        <div class="text-3xl font-bold <?= $total_bobot == 1 ? 'text-green-600' : 'text-yellow-500' ?>">
            <?= $total_bobot; ?>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-green-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-green-50 text-green-800 text-sm uppercase tracking-wide">
                    <th class="py-4 px-6 font-semibold border-b border-green-100 w-16 text-center">No</th>
                    <th class="py-4 px-6 font-semibold border-b border-green-100 w-32">Kode</th>
                    <th class="py-4 px-6 font-semibold border-b border-green-100">Nama Kriteria</th>
                    <th class="py-4 px-6 font-semibold border-b border-green-100 text-center">Bobot</th>
                    <th class="py-4 px-6 font-semibold border-b border-green-100 text-center">Sifat</th>
                    <th class="py-4 px-6 font-semibold border-b border-green-100 text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php $no = 1; while($row = mysqli_fetch_assoc($kriteria)) : ?>
                <tr class="hover:bg-gray-50 border-b border-gray-100 transition">
                    <td class="py-3 px-6 text-center"><?= $no++; ?></td>
                    <td class="py-3 px-6 font-semibold text-green-700"><?= htmlspecialchars($row['kode_kriteria']); ?></td>
                    <td class="py-3 px-6 font-medium text-gray-900"><?= htmlspecialchars($row['nama_kriteria']); ?></td>
                    <td class="py-3 px-6 text-center font-bold text-gray-700"><?= $row['bobot']; ?></td>
                    <td class="py-3 px-6 text-center">
                        <?php if($row['sifat'] == 'Benefit'): ?>
                            <span class="bg-green-100 text-green-700 text-xs font-semibold px-3 py-1 rounded-full border border-green-200">Benefit</span>
                        <?php else: ?>
                            <span class="bg-red-100 text-red-600 text-xs font-semibold px-3 py-1 rounded-full border border-red-200">Cost</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-6 flex justify-center gap-2">
                        <button onclick="openEditModal('<?= $row['id_kriteria'] ?>', '<?= $row['kode_kriteria'] ?>', '<?= addslashes($row['nama_kriteria']) ?>', '<?= $row['bobot'] ?>', '<?= $row['sifat'] ?>')" class="bg-yellow-100 text-yellow-600 hover:bg-yellow-200 p-2 rounded-lg transition">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="confirmDelete(<?= $row['id_kriteria'] ?>)" class="bg-red-100 text-red-600 hover:bg-red-200 p-2 rounded-lg transition">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
                
                <?php if(mysqli_num_rows($kriteria) == 0): ?>
                <tr>
                    <td colspan="6" class="py-6 text-center text-gray-500">Belum ada data kriteria.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modalTambah" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black bg-opacity-50 transition-opacity">
    <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl transform scale-95 transition-transform duration-300">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h3 class="text-xl font-bold text-gray-800">Tambah Kriteria</h3>
            <button onclick="closeModal('modalTambah')" class="text-gray-400 hover:text-red-500"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form action="../functions/proses_kriteria.php" method="POST">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kode Kriteria</label>
                    <input type="text" name="kode_kriteria" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none" placeholder="Cth: C1">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kriteria</label>
                    <input type="text" name="nama_kriteria" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none" placeholder="Cth: Nilai Ekstrakurikuler">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Bobot (Angka)</label>
                        <input type="number" step="0.01" name="bobot" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none" placeholder="Cth: 0.2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sifat</label>
                        <select name="sifat" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none">
                            <option value="Benefit">Benefit</option>
                            <option value="Cost">Cost</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closeModal('modalTambah')" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200">Batal</button>
                <button type="submit" name="tambah" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEdit" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black bg-opacity-50 transition-opacity">
    <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl transform scale-95 transition-transform duration-300">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h3 class="text-xl font-bold text-gray-800">Edit Kriteria</h3>
            <button onclick="closeModal('modalEdit')" class="text-gray-400 hover:text-red-500"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form action="../functions/proses_kriteria.php" method="POST">
            <input type="hidden" name="id_kriteria" id="edit_id">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kode Kriteria</label>
                    <input type="text" name="kode_kriteria" id="edit_kode" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kriteria</label>
                    <input type="text" name="nama_kriteria" id="edit_nama" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Bobot</label>
                        <input type="number" step="0.01" name="bobot" id="edit_bobot" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sifat</label>
                        <select name="sifat" id="edit_sifat" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none">
                            <option value="Benefit">Benefit</option>
                            <option value="Cost">Cost</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closeModal('modalEdit')" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200">Batal</button>
                <button type="submit" name="edit" class="bg-yellow-500 text-white px-4 py-2 rounded-lg hover:bg-yellow-600">Update Data</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(modalId) {
        document.getElementById(modalId).classList.remove('hidden');
    }
    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }

    function openEditModal(id, kode, nama, bobot, sifat) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_kode').value = kode;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_bobot').value = bobot;
        document.getElementById('edit_sifat').value = sifat;
        openModal('modalEdit');
    }

    //  Hapus
    function confirmDelete(id) {
        Swal.fire({
            title: 'Hapus Kriteria?',
            text: "Data penilaian siswa yang terhubung dengan kriteria ini akan ikut terhapus!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../functions/proses_kriteria.php?hapus=' + id;
            }
        })
    }
</script>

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
        timer: 2500
    });
</script>
<?php 
    unset($_SESSION['alert']); 
} 
?>

<?php require '../includes/footer.php'; ?>