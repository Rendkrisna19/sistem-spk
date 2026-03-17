<?php
// config/database.php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "spk_siswa";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Base URL untuk mempermudah pemanggilan aset
define('BASE_URL', 'http://localhost/spk-siswa/');
?>