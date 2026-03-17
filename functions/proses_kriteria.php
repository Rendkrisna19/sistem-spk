<?php
// functions/proses_kriteria.php
session_start();
require '../config/database.php';

// Pastikan hanya admin yang bisa memproses data
if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../views/dashboard.php");
    exit;
}

// 1. CREATE DATA
if (isset($_POST['tambah'])) {
    $kode = mysqli_real_escape_string($conn, $_POST['kode_kriteria']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_kriteria']);
    $bobot = mysqli_real_escape_string($conn, $_POST['bobot']);
    $sifat = mysqli_real_escape_string($conn, $_POST['sifat']);

    // Cek apakah kode kriteria sudah ada
    $cek = mysqli_query($conn, "SELECT * FROM kriteria WHERE kode_kriteria = '$kode'");
    if (mysqli_num_rows($cek) > 0) {
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Kode Kriteria sudah digunakan.'];
    } else {
        $query = "INSERT INTO kriteria (kode_kriteria, nama_kriteria, bobot, sifat) VALUES ('$kode', '$nama', '$bobot', '$sifat')";
        if (mysqli_query($conn, $query)) {
            $_SESSION['alert'] = ['icon' => 'success', 'title' => 'Berhasil!', 'text' => 'Kriteria berhasil ditambahkan.'];
        } else {
            $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Terjadi kesalahan sistem.'];
        }
    }
    header("Location: ../views/kriteria.php");
    exit;
}

// 2. UPDATE DATA
if (isset($_POST['edit'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id_kriteria']);
    $kode = mysqli_real_escape_string($conn, $_POST['kode_kriteria']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_kriteria']);
    $bobot = mysqli_real_escape_string($conn, $_POST['bobot']);
    $sifat = mysqli_real_escape_string($conn, $_POST['sifat']);

    $query = "UPDATE kriteria SET kode_kriteria='$kode', nama_kriteria='$nama', bobot='$bobot', sifat='$sifat' WHERE id_kriteria='$id'";
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert'] = ['icon' => 'success', 'title' => 'Berhasil!', 'text' => 'Kriteria berhasil diperbarui.'];
    } else {
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Terjadi kesalahan sistem.'];
    }
    header("Location: ../views/kriteria.php");
    exit;
}

// 3. DELETE DATA
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    $query = "DELETE FROM kriteria WHERE id_kriteria='$id'";
    if (mysqli_query($conn, $query)) {
        $_SESSION['alert'] = ['icon' => 'success', 'title' => 'Terhapus!', 'text' => 'Kriteria berhasil dihapus.'];
    } else {
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Data gagal dihapus.'];
    }
    header("Location: ../views/kriteria.php");
    exit;
}
?>