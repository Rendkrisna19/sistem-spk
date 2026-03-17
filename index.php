<?php
// index.php
session_start();
require 'config/database.php';

// 1. CEK SESI: Jika sudah login, arahkan ke dashboard masing-masing sesuai role
if (isset($_SESSION['login'])) {
    if ($_SESSION['role'] == 'Kepala Sekolah') {
        header("Location: views/kepala-sekolah/dashboard.php");
    } else {
        header("Location: views/dashboard.php"); // Default untuk Admin
    }
    exit;
}

$error = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $result = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");

    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        
        // Cek password hash
        if (password_verify($password, $row['password'])) {
            // Set session
            $_SESSION['login'] = true;
            $_SESSION['id_user'] = $row['id_user'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['nama_lengkap'] = $row['nama_lengkap'];

            // 2. REDIRECT LOGIN: Arahkan ke folder yang tepat berdasarkan Role
            if ($row['role'] == 'Kepala Sekolah') {
                header("Location: views/kepala-sekolah/dashboard.php");
            } else {
                header("Location: views/dashboard.php"); // Default untuk Admin
            }
            exit;
            
        } else {
            $error = 'Password yang Anda masukkan salah!';
        }
    } else {
        $error = 'Username tidak ditemukan di sistem!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SPK Prestasi Siswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style> 
        body { 
            font-family: 'Outfit', sans-serif; 
            /* Setup Background Image */
            background-image: url('./assets/bg.jpeg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
        } 
        
        /* Glassmorphism Panel CSS Custom */
        .glass-panel {
            background: rgba(255, 255, 255, 0.15); /* Transparansi putih */
            backdrop-filter: blur(16px); /* Efek blur kaca (penting) */
            -webkit-backdrop-filter: blur(16px); /* Untuk browser webkit */
            border: 1px solid rgba(255, 255, 255, 0.3); /* Border tipis bercahaya */
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); /* Bayangan dalam */
        }

        .glass-input {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }
        
        .glass-input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        
        .glass-input:focus {
            background: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.2);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen relative">

    <!-- Overlay Gelap (Agar teks tetap terbaca meskipun background terang) -->
    <div class="absolute inset-0 bg-black/40 mix-blend-multiply z-0"></div>

    <!-- Kotak Glassmorphism -->
    <div class="glass-panel p-8 sm:p-10 rounded-[2rem] w-full max-w-md z-10 mx-4 transform transition-all hover:scale-[1.01] duration-300">
        
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-gradient-to-tr from-blue-600 to-purple-500 text-white mb-5 shadow-lg shadow-purple-500/30 transform hover:-translate-y-1 transition-transform duration-300 border border-white/20">
                <i class="fas fa-trophy text-4xl"></i>
            </div>
            <h2 class="text-3xl font-extrabold text-white tracking-tight drop-shadow-md">SPK Prestasi</h2>
            <p class="text-white/80 text-sm mt-2 font-medium drop-shadow">Sistem Pendukung Keputusan <br> Metode MOORA & VIKOR</p>
        </div>

        <!-- Alert Error -->
        <?php if ($error) : ?>
            <div class="bg-red-500/20 backdrop-blur-md border border-red-500/50 text-white px-4 py-3 rounded-xl mb-6 flex items-center gap-3 animate-pulse shadow-lg">
                <i class="fas fa-exclamation-circle text-red-200"></i>
                <span class="text-sm font-medium"><?= $error; ?></span>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            
            <div>
                <label for="username" class="block text-white/90 text-sm font-semibold mb-2 ml-1">Username</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-white/50 group-focus-within:text-white transition-colors">
                        <i class="fas fa-user"></i>
                    </div>
                    <input type="text" name="username" id="username" class="glass-input w-full pl-11 pr-4 py-3.5 rounded-xl transition-all outline-none" placeholder="Masukkan username" required autofocus autocomplete="off">
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-white/90 text-sm font-semibold mb-2 ml-1">Password</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-white/50 group-focus-within:text-white transition-colors">
                        <i class="fas fa-lock"></i>
                    </div>
                    <input type="password" name="password" id="password" class="glass-input w-full pl-11 pr-12 py-3.5 rounded-xl transition-all outline-none" placeholder="Masukkan password" required>
                    
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center text-white/50 hover:text-white cursor-pointer transition-colors" onclick="togglePassword()">
                        <i class="fas fa-eye" id="eyeIcon"></i>
                    </div>
                </div>
            </div>

            <button type="submit" name="login" class="w-full bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 active:scale-[0.98] text-white font-bold py-3.5 px-4 rounded-xl transition-all duration-300 shadow-lg shadow-purple-500/30 flex justify-center items-center gap-2 group mt-4 border border-white/10">
                <span>Masuk ke Sistem</span>
                <i class="fas fa-arrow-right transform group-hover:translate-x-1 transition-transform"></i>
            </button>
        </form>

        <div class="mt-8 text-center border-t border-white/20 pt-6">
            <p class="text-xs text-white/60 font-medium tracking-wide">&copy; <?= date('Y'); ?> UPT SMPN 1 Gadingrejo.</p>
        </div>
    </div>

    <script>
        // Fitur hide/show password
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>