<?php
// functions/proses_siswa.php
session_start();
require '../config/database.php';

if (!isset($_SESSION['login'])) {
    echo json_encode(['tbody' => '<tr><td colspan="4" class="text-center text-red-500 py-4">Akses Ditolak</td></tr>', 'pagination' => '']);
    exit;
}

// =======================================================
// 1. PROSES DELETE (SATU-SATU & SEMUA)
// =======================================================

// A. Hapus Satu Data Siswa
if (isset($_GET['hapus'])) {
    $id_siswa = (int)$_GET['hapus'];
    // Hapus relasi penilaian dulu, baru siswanya
    mysqli_query($conn, "DELETE FROM penilaian WHERE id_siswa = $id_siswa");
    mysqli_query($conn, "DELETE FROM siswa WHERE id_siswa = $id_siswa");
    
    $_SESSION['alert'] = [
        'icon' => 'success',
        'title' => 'Terhapus!',
        'text' => 'Data siswa dan nilainya berhasil dihapus.'
    ];
    header("Location: ../views/data_siswa.php");
    exit;
}

// B. Hapus Semua Data (Sapu Jagat)
if (isset($_GET['hapus_semua'])) {
    mysqli_begin_transaction($conn);
    try {
        mysqli_query($conn, "DELETE FROM penilaian");
        mysqli_query($conn, "DELETE FROM siswa");
        mysqli_query($conn, "ALTER TABLE siswa AUTO_INCREMENT = 1");
        mysqli_commit($conn);
        
        $_SESSION['alert'] = [
            'icon' => 'success',
            'title' => 'Dikosongkan!',
            'text' => 'Semua data siswa berhasil direset dengan bersih.'
        ];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Error: ' . $e->getMessage()];
    }
    header("Location: ../views/data_siswa.php");
    exit;
}


// =======================================================
// 2. PROSES AJAX UNTUK TABEL (SEARCH & PAGINATION)
// =======================================================

$keyword = isset($_GET['keyword']) ? mysqli_real_escape_string($conn, $_GET['keyword']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

$limit = 10; 
$offset = ($page - 1) * $limit;

$whereSql = "WHERE 1=1 ";
if ($keyword != '') {
    $whereSql .= "AND (nisn LIKE '%$keyword%' OR nama_siswa LIKE '%$keyword%') ";
}

$countQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa $whereSql");
$countData = mysqli_fetch_assoc($countQuery);
$totalData = $countData['total'];
$totalPages = ceil($totalData / $limit);

$query = "SELECT * FROM siswa $whereSql ORDER BY id_siswa DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

$tbody = '';
$no = $offset + 1;

// Periksa apakah user adalah Admin
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] == 'Admin');
$colspan = $isAdmin ? 4 : 3;

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $id = $row['id_siswa'];
        $nisn = htmlspecialchars($row['nisn'], ENT_QUOTES, 'UTF-8');
        $nama = htmlspecialchars($row['nama_siswa'], ENT_QUOTES, 'UTF-8');
        
        $tbody .= "<tr class='hover:bg-blue-50/30 border-b border-gray-100 transition-colors group'>";
        $tbody .= "<td class='py-3.5 px-6 text-gray-500 text-center w-16'>{$no}</td>";
        $tbody .= "<td class='py-3.5 px-6 font-medium text-gray-600'>{$nisn}</td>";
        $tbody .= "<td class='py-3.5 px-6 font-bold text-gray-800'>{$nama}</td>";
        
        // Render Tombol Hapus Jika Admin
        if ($isAdmin) {
            $nama_js = addslashes($nama); // Cegah error JS jika ada kutip
            $tbody .= "<td class='py-3.5 px-6 text-center w-24'>
                        <button onclick=\"confirmDelete({$id}, '{$nama_js}')\" class='bg-red-50 text-red-500 hover:bg-red-500 hover:text-white h-9 w-9 rounded-xl transition-all shadow-sm flex items-center justify-center mx-auto' title='Hapus Siswa'>
                            <i class='fas fa-trash-alt'></i>
                        </button>
                      </td>";
        }
        $tbody .= "</tr>";
        $no++;
    }
} else {
    $tbody = "<tr><td colspan='{$colspan}' class='py-12 text-center text-gray-400'>
                <i class='fas fa-box-open text-4xl mb-3 block text-gray-300'></i>
                Data siswa tidak ditemukan. Silakan import Excel di menu Perhitungan.
              </td></tr>";
}

// Generate Pagination HTML
$pagination = '';
if ($totalPages > 1) {
    $pagination .= '<div class="flex items-center gap-2">';
    if ($page > 1) {
        $prev = $page - 1;
        $pagination .= "<button onclick='loadData($prev)' class='px-3 py-1.5 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-100 transition'><i class='fas fa-chevron-left'></i></button>";
    }
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i == 1 || $i == $totalPages || ($i >= $page - 1 && $i <= $page + 1)) {
            $activeClass = ($i == $page) ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50';
            $pagination .= "<button onclick='loadData($i)' class='px-3.5 py-1.5 border rounded-lg text-sm font-medium transition $activeClass'>$i</button>";
        } elseif ($i == $page - 2 || $i == $page + 2) {
            $pagination .= "<span class='px-2 text-gray-400'>...</span>";
        }
    }
    if ($page < $totalPages) {
        $next = $page + 1;
        $pagination .= "<button onclick='loadData($next)' class='px-3 py-1.5 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-100 transition'><i class='fas fa-chevron-right'></i></button>";
    }
    $pagination .= '</div>';
}

header('Content-Type: application/json');
echo json_encode([
    'tbody' => $tbody,
    'pagination' => $pagination
]);
?>