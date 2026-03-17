<?php
// views/logout.php
session_start();

// 1. Kosongkan semua data dalam array session
$_SESSION = [];

// 2. Hapus cookie session yang tersimpan di browser (Keamanan Tambahan)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Hancurkan session sepenuhnya dari server
session_destroy();

// 4. Arahkan kembali ke halaman utama (halaman login)
header("Location: ../index.php");
exit;
?>