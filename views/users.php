<?php
// views/users.php
session_start();
require '../config/database.php';

// Cek sesi & pastikan HANYA Admin yang bisa akses
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit;
}

// Ambil data users
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id_user DESC");

require '../includes/header.php';
require '../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="mb-6 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
    <div>
        <h2 class="text-3xl font-bold text-gray-800">Manajemen Pengguna</h2>
        <p class="text-gray-500 mt-1">Kelola akun Admin dan Kepala Sekolah untuk akses sistem.</p>
    </div>
    <button onclick="openModal('modalTambah')" class="bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-xl shadow-sm hover:shadow-md transition-all flex items-center gap-2 font-medium">
        <i class="fas fa-user-plus"></i> Tambah Pengguna
    </button>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 text-gray-600 text-sm uppercase tracking-wider">
                    <th class="py-4 px-6 font-semibold border-b border-gray-100">No</th>
                    <th class="py-4 px-6 font-semibold border-b border-gray-100">Nama Lengkap</th>
                    <th class="py-4 px-6 font-semibold border-b border-gray-100">Username</th>
                    <th class="py-4 px-6 font-semibold border-b border-gray-100">Role Akses</th>
                    <th class="py-4 px-6 font-semibold border-b border-gray-100 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php $no = 1; while($row = mysqli_fetch_assoc($users)) : ?>
                <tr class="hover:bg-green-50/50 border-b border-gray-50 transition-colors group">
                    <td class="py-4 px-6 text-gray-500"><?= $no++; ?></td>
                    <td class="py-4 px-6 font-semibold text-gray-800">
                        <div class="flex items-center gap-3">
                            <div class="bg-gray-100 text-gray-500 w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs uppercase">
                                <?= substr($row['nama_lengkap'], 0, 1) ?>
                            </div>
                            <?= htmlspecialchars($row['nama_lengkap']); ?>
                        </div>
                    </td>
                    <td class="py-4 px-6"><?= htmlspecialchars($row['username']); ?></td>
                    <td class="py-4 px-6">
                        <?php if($row['role'] == 'Admin'): ?>
                            <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-bold tracking-wide">ADMIN</span>
                        <?php else: ?>
                            <span class="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-xs font-bold tracking-wide">KEPALA SEKOLAH</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-4 px-6 flex justify-center gap-2">
                        <button onclick="openEditModal('<?= $row['id_user'] ?>', '<?= htmlspecialchars($row['username']) ?>', '<?= htmlspecialchars($row['nama_lengkap']) ?>', '<?= $row['role'] ?>')" class="bg-yellow-50 text-yellow-600 hover:bg-yellow-500 hover:text-white h-9 w-9 rounded-lg transition-all shadow-sm flex items-center justify-center">
                            <i class="fas fa-edit"></i>
                        </button>
                        
                        <?php if($row['id_user'] != $_SESSION['id_user']): // Cegah hapus diri sendiri ?>
                        <button onclick="confirmDelete(<?= $row['id_user'] ?>)" class="bg-red-50 text-red-600 hover:bg-red-500 hover:text-white h-9 w-9 rounded-lg transition-all shadow-sm flex items-center justify-center">
                            <i class="fas fa-trash"></i>
                        </button>
                        <?php else: ?>
                        <button disabled class="bg-gray-100 text-gray-400 h-9 w-9 rounded-lg cursor-not-allowed flex items-center justify-center" title="Anda tidak bisa menghapus akun Anda sendiri">
                            <i class="fas fa-ban"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                
                <?php if(mysqli_num_rows($users) == 0): ?>
                <tr>
                    <td colspan="5" class="py-12 text-center text-gray-400">Belum ada data pengguna.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modalTambah" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-gray-900 bg-opacity-50 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl transform scale-95 transition-transform duration-300">
        <div class="flex justify-between items-center border-b pb-4 mb-5">
            <h3 class="text-xl font-bold text-gray-800">Tambah Pengguna</h3>
            <button onclick="closeModal('modalTambah')" class="text-gray-400 hover:text-red-500 hover:bg-red-50 p-2 rounded-lg transition-colors"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form action="../functions/proses_users.php" method="POST">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-green-500 focus:outline-none transition-all">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-green-500 focus:outline-none transition-all">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-green-500 focus:outline-none transition-all">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Role Akses</label>
                    <select name="role" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-green-500 focus:outline-none transition-all">
                        <option value="Admin">Admin</option>
                        <option value="Kepala Sekolah">Kepala Sekolah</option>
                    </select>
                </div>
            </div>
            <div class="mt-8 flex justify-end gap-3">
                <button type="button" onclick="closeModal('modalTambah')" class="bg-gray-100 text-gray-700 px-5 py-2.5 rounded-xl hover:bg-gray-200 font-medium transition-all">Batal</button>
                <button type="submit" name="tambah" class="bg-green-600 text-white px-5 py-2.5 rounded-xl hover:bg-green-700 shadow-sm hover:shadow-md font-medium transition-all">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEdit" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-gray-900 bg-opacity-50 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl transform scale-95 transition-transform duration-300">
        <div class="flex justify-between items-center border-b pb-4 mb-5">
            <h3 class="text-xl font-bold text-gray-800">Edit Pengguna</h3>
            <button onclick="closeModal('modalEdit')" class="text-gray-400 hover:text-red-500 hover:bg-red-50 p-2 rounded-lg transition-colors"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form action="../functions/proses_users.php" method="POST">
            <input type="hidden" name="id_user" id="edit_id">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" id="edit_nama" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-green-500 focus:outline-none transition-all">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" id="edit_username" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-green-500 focus:outline-none transition-all">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Password Baru <span class="text-xs text-red-500 font-normal">(Kosongkan jika tidak diganti)</span></label>
                    <input type="password" name="password" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-green-500 focus:outline-none transition-all" placeholder="******">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Role Akses</label>
                    <select name="role" id="edit_role" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-green-500 focus:outline-none transition-all">
                        <option value="Admin">Admin</option>
                        <option value="Kepala Sekolah">Kepala Sekolah</option>
                    </select>
                </div>
            </div>
            <div class="mt-8 flex justify-end gap-3">
                <button type="button" onclick="closeModal('modalEdit')" class="bg-gray-100 text-gray-700 px-5 py-2.5 rounded-xl hover:bg-gray-200 font-medium transition-all">Batal</button>
                <button type="submit" name="edit" class="bg-yellow-500 text-white px-5 py-2.5 rounded-xl hover:bg-yellow-600 shadow-sm hover:shadow-md font-medium transition-all">Update Data</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(modalId) { document.getElementById(modalId).classList.remove('hidden'); }
    function closeModal(modalId) { document.getElementById(modalId).classList.add('hidden'); }

    function openEditModal(id, username, nama, role) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_username').value = username;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_role').value = role;
        openModal('modalEdit');
    }

    function confirmDelete(id) {
        Swal.fire({
            title: 'Hapus Pengguna?',
            text: "Akun ini akan dihapus permanen dari sistem!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            borderRadius: '1rem'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../functions/proses_users.php?hapus=' + id;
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
        timer: 3000,
        showConfirmButton: false
    });
</script>
<?php unset($_SESSION['alert']); } ?>

<?php require '../includes/footer.php'; ?>