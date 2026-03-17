<?php
// functions/proses_nilai.php
session_start();
require '../config/database.php';

// Pastikan request datang dari form submit
if (isset($_POST['simpan_nilai'])) {
    $id_siswa = $_POST['id_siswa'];
    $nilai_array = $_POST['nilai']; // Ini adalah array [id_kriteria => nilai]

    // Gunakan transaksi agar jika satu gagal, semua dibatalkan (konsistensi data)
    mysqli_begin_transaction($conn);

    try {
        // 1. Hapus data nilai siswa ini jika sebelumnya sudah pernah diinput
        // Ini memastikan tidak ada data ganda, dan form ini bisa berfungsi sebagai form Update juga
        $stmt_delete = mysqli_prepare($conn, "DELETE FROM penilaian WHERE id_siswa = ?");
        mysqli_stmt_bind_param($stmt_delete, "i", $id_siswa);
        mysqli_stmt_execute($stmt_delete);
        mysqli_stmt_close($stmt_delete);

        // 2. Loop dan Insert nilai baru untuk setiap kriteria
        $stmt_insert = mysqli_prepare($conn, "INSERT INTO penilaian (id_siswa, id_kriteria, nilai) VALUES (?, ?, ?)");
        
        foreach ($nilai_array as $id_kriteria => $nilai) {
            // "iid" artinya: id_siswa (Integer), id_kriteria (Integer), nilai (Double/Float)
            mysqli_stmt_bind_param($stmt_insert, "iid", $id_siswa, $id_kriteria, $nilai);
            mysqli_stmt_execute($stmt_insert);
        }
        mysqli_stmt_close($stmt_insert);

        // Jika semua berhasil, commit transaksi
        mysqli_commit($conn);

        // Set session alert sukses
        $_SESSION['alert'] = [
            'icon' => 'success',
            'title' => 'Berhasil!',
            'text' => 'Data penilaian siswa berhasil disimpan.'
        ];

    } catch (Exception $e) {
        // Jika ada error query, batalkan semua perubahan
        mysqli_rollback($conn);
        
        // Set session alert gagal
        $_SESSION['alert'] = [
            'icon' => 'error',
            'title' => 'Gagal!',
            'text' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
        ];
    }

    // Redirect kembali ke halaman input nilai
    header("Location: ../views/input_nilai.php");
    exit;
} else {
    // Jika ada yang coba akses file ini langsung dari URL
    header("Location: ../views/input_nilai.php");
    exit;
}
?>