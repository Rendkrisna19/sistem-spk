<?php
// akun_admin_awal.php
require 'config/database.php';

$username = 'admin';
$password = 'admin123'; // Password default
$nama_lengkap = 'Administrator Utama';
$role = 'Admin';

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Cek apakah admin sudah ada
$cek = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
if (mysqli_num_rows($cek) > 0) {
    echo "Akun admin sudah ada di database. Silakan login.";
} else {
    // Insert ke database
    $query = "INSERT INTO users (username, password, nama_lengkap, role) VALUES ('$username', '$hashed_password', '$nama_lengkap', '$role')";
    
    if (mysqli_query($conn, $query)) {
        echo "Akun admin berhasil dibuat!<br>";
        echo "Username: <b>$username</b><br>";
        echo "Password: <b>$password</b><br>";
        echo "<a href='index.php'>Klik di sini untuk Login</a>";
    } else {
        echo "Gagal membuat akun: " . mysqli_error($conn);
    }
}
?>