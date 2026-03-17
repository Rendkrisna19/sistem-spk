<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['login'])) {
    header("Location: ../index.php"); // Sesuaikan path ini jika beda
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPK Siswa Berprestasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        
        /* Custom Scrollbar agar lebih estetik */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f8fafc; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        /* Hilangkan scrollbar di sidebar tapi tetap bisa scroll */
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 flex h-screen overflow-hidden">

    <div class="md:hidden fixed top-0 w-full bg-white text-gray-800 z-50 flex justify-between items-center p-4 shadow-sm border-b border-gray-100">
        <div class="font-bold text-lg text-green-600 flex items-center gap-2">
            <i class="fas fa-award"></i> SPK Siswa
        </div>
        <button id="mobile-menu-btn" class="text-gray-600 hover:text-green-600 focus:outline-none transition-colors">
            <i class="fas fa-bars text-2xl"></i>
        </button>
    </div>

    <div id="sidebar-overlay" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>