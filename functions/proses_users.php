<?php
// functions/proses_users.php
session_start();
require '../config/database.php';

// Pastikan hanya Admin yang bisa melakukan aksi ini
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit;
}

// 1. TAMBAH PENGGUNA
if (isset($_POST['tambah'])) {
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username     = mysqli_real_escape_string($conn, $_POST['username']);
    $role         = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Hash password demi keamanan
    $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Cek duplikasi username
    $cek = mysqli_query($conn, "SELECT id_user FROM users WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Username sudah digunakan oleh pengguna lain.'];
    } else {
        $query = "INSERT INTO users (nama_lengkap, username, password, role) VALUES ('$nama_lengkap', '$username', '$password_hash', '$role')";
        if (mysqli_query($conn, $query)) {
            $_SESSION['alert'] = ['icon' => 'success', 'title' => 'Berhasil!', 'text' => 'Pengguna baru berhasil ditambahkan.'];
        } else {
            $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Terjadi kesalahan sistem.'];
        }
    }
    header("Location: ../views/users.php");
    exit;
}

// 2. EDIT PENGGUNA
if (isset($_POST['edit'])) {
    $id_user      = (int)$_POST['id_user'];
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username     = mysqli_real_escape_string($conn, $_POST['username']);
    $role         = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Cek duplikasi username (Kecuali username miliknya sendiri)
    $cek = mysqli_query($conn, "SELECT id_user FROM users WHERE username = '$username' AND id_user != $id_user");
    if (mysqli_num_rows($cek) > 0) {
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Username sudah digunakan oleh pengguna lain.'];
        header("Location: ../views/users.php");
        exit;
    }

    // Jika password diisi, maka update beserta password-nya
    if (!empty($_POST['password'])) {
        $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $query = "UPDATE users SET nama_lengkap='$nama_lengkap', username='$username', password='$password_hash', role='$role' WHERE id_user=$id_user";
    } else {
        // Jika password KOSONG, biarkan password lama
        $query = "UPDATE users SET nama_lengkap='$nama_lengkap', username='$username', role='$role' WHERE id_user=$id_user";
    }

    if (mysqli_query($conn, $query)) {
        // Jika user mengupdate akunnya sendiri, perbarui session namanya
        if ($_SESSION['id_user'] == $id_user) {
            $_SESSION['nama_lengkap'] = $nama_lengkap;
            $_SESSION['role'] = $role;
        }
        $_SESSION['alert'] = ['icon' => 'success', 'title' => 'Berhasil!', 'text' => 'Data pengguna berhasil diperbarui.'];
    } else {
        $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Terjadi kesalahan saat mengupdate.'];
    }
    
    header("Location: ../views/users.php");
    exit;
}

// 3. HAPUS PENGGUNA
if (isset($_GET['hapus'])) {
    $id_user = (int)$_GET['hapus'];
    
    // Keamanan lapis kedua: Cegah admin menghapus dirinya sendiri via modifikasi URL
    if ($id_user == $_SESSION['id_user']) {
        $_SESSION['alert'] = ['icon' => 'warning', 'title' => 'Akses Ditolak!', 'text' => 'Anda tidak dapat menghapus akun Anda sendiri.'];
    } else {
        $query = "DELETE FROM users WHERE id_user=$id_user";
        if (mysqli_query($conn, $query)) {
            $_SESSION['alert'] = ['icon' => 'success', 'title' => 'Terhapus!', 'text' => 'Akun pengguna berhasil dicabut.'];
        } else {
            $_SESSION['alert'] = ['icon' => 'error', 'title' => 'Gagal!', 'text' => 'Data gagal dihapus.'];
        }
    }
    
    header("Location: ../views/users.php");
    exit;
}

// Tendang jika akses langsung
header("Location: ../views/users.php");
exit;
?>