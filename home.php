<?php
session_start();

// --- LOGIC LOGIN PHP ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_action'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

            if ($username === 'admin' && $password === '123') {
            $_SESSION['user'] = 'admin';
            $_SESSION['role'] = 'admin';
            echo "<script>window.location.href='admin.php';</script>"; // <--- UBAH JADI INI
            exit;
        } else {
        $loginError = "Username atau Password salah!";
    }
}

// --- LOGIC LOGOUT PHP ---
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    echo "<script>window.location.href='home.php';</script>";
    exit;
}

// Cek status login
 $isLoggedIn = isset($_SESSION['user']) && $_SESSION['user'] == 'admin';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Layanan Pengaduan SMKN 12 MALANG</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- VARIABLES --- */
        :root {
            --primary: #0277BD;       /* Biru Utama SMKN */
            --primary-dark: #01579B;  /* Biru Tua */
            --secondary: #4FC3F7;     /* Biru Muda */
            --white: #ffffff;
            --text-main: #263238;
            --text-light: #546E7A;
            --danger: #d32f2f;
        }

        * { box-sizing: border-box; }

        /* --- BACKGROUND GRADASI MENARIK --- */
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            /* Gradasi: Putih -> Biru Sangat Muda -> Biru Tua */
            background: linear-gradient(180deg, #FFFFFF 0%, #E1F5FE 40%, #0277BD 100%);
            min-height: 100vh;
            color: var(--text-main);
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
        }

        /* --- NAVBAR --- */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 5%;
            background: transparent;
            backdrop-filter: none;
            box-shadow: none;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .brand {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .logo-sekolah {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
            padding: 2px;
            background: white;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-main);
            margin-left: 25px;
            font-weight: 600;
            font-size: 1rem;
            transition: 0.3s;
            position: relative;
        }
        
        .nav-links a:hover { color: var(--primary); }
        .nav-links a::after {
            content: '';
            display: block;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width .3s;
            position: absolute;
            bottom: -5px;
            left: 0;
        }
        .nav-links a:hover::after { width: 100%; }

        /* --- HERO SECTION (KONTEN UTAMA) --- */
        .hero {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 5%;
            text-align: center;
            /* Agar konten berada di tengah vertikal */
            margin-top: -50px; 
        }

        .hero-content {
            max-width: 900px;
            width: 100%;
            animation: fadeIn 1s ease-out;
        }

        .hero h1 {
            font-size: 3.5rem;
            line-height: 1.2;
            margin-bottom: 20px;
            color: var(--primary-dark);
        }
                .hero h1 span {
            background: none;       /* 1. Hilangkan background biru */
            padding: 0;             /* 2. Hilangkan jarak/padding */
            border-radius: 0;       /* 3. Hilangkan sudut tumpul */
            color: var(--primary-dark); /* 4. Ganti warna font jadi biru gelap agar terbaca */
        }

        .hero p {
            font-size: 1.3rem;
            color: steel grey;
            margin-bottom: 30px;
            line-height: 1.7;
        }

        /* --- BUTTONS --- */
        .action-container {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .btn-card {
            padding: 15px 35px;
            border-radius: 50px; /* Bulat penuh modern */
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 10px 20px rgba(2, 119, 189, 0.2);
            cursor: pointer;
            border: none;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
        }

        .btn-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(2, 119, 189, 0.3);
        }

        .btn-primary { 
            background: var(--primary); 
            color: var(--white);
        }
        .btn-primary:hover { background: var(--primary-dark); }
        
        .btn-secondary { 
            background: var(--white); 
            color: var(--primary); 
        }
        .btn-secondary:hover { background: var(--secondary); color: var(--white); }
        
        .btn-danger { 
            background: var(--danger); 
            color: white; 
            box-shadow: 0 10px 20px rgba(211, 47, 47, 0.2);
        }
        .btn-danger:hover { background: #b71c1c; }

        /* --- MODALS (POPUP) --- */
        .modal {
            display: none; /* Hidden by default */
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(5px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: white;
            padding: 40px;
            width: 90%;
            max-width: 400px;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            text-align: center;
            position: relative;
            animation: slideDown 0.4s ease-out;
        }

        .close-modal {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 24px;
            font-weight: bold;
            color: #0e0e0e;
            cursor: pointer;
            transition: 0.3s;
        }
        .close-modal:hover { color: var(--danger); }

        /* Form Styling */
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; color: var(--text-main); }
        .form-control { 
            width: 100%; 
            padding: 12px 15px; 
            border: 2px solid #343030; 
            border-radius: 10px; 
            box-sizing: border-box; 
            font-size: 1rem;
            transition: 0.3s;
        }
        .form-control:focus { border-color: var(--primary); outline: none; }
        
        .btn-block { width: 100%; padding: 12px; background: var(--primary); color: white; border: none; border-radius: 10px; font-size: 1rem; cursor: pointer; font-weight: bold; transition: 0.3s; }
        .btn-block:hover { background: var(--primary-dark); }

        .error-msg { color: var(--danger); font-size: 0.9rem; margin-bottom: 15px; padding: 10px; background: #ffebee; border-radius: 8px; display: none; }

        /* Modal Konfirmasi */
        .confirm-title { color: var(--danger); font-size: 1.5rem; margin-bottom: 10px; }
        .confirm-text { color: #555; margin-bottom: 25px; font-size: 1rem; }
        .confirm-actions { display: flex; gap: 15px; justify-content: center; }
        .btn-confirm-yes { background: var(--danger); color: white; padding: 10px 25px; border-radius: 50px; border: none; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-block;}
        .btn-confirm-no { background: #eee; color: #333; padding: 10px 25px; border-radius: 50px; border: none; cursor: pointer; font-weight: bold; }

        /* --- ANIMATIONS --- */
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-50px); } to { opacity: 1; transform: translateY(0); } }

        /* --- RESPONSIVE --- */
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 15px; }
            .hero h1 { font-size: 2.5rem; }
            .hero-content { margin-top: 40px; }
            .action-container { flex-direction: column; width: 100%; }
            .btn-card { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <a href="home.php" class="brand">
            <!-- Ganti src dengan file logo asli jika ada -->
            <img src="logo.jpg" alt="Logo Sekolah" class="logo-sekolah" onerror="this.src='https://cdn-icons-png.flaticon.com/512/2997/2997322.png'">
            <span>SMKN 12 MALANG</span>
        </a>
        <div class="nav-links">
            <a href="home.php">Beranda</a>
            <a href="pengaduan.php">Laporan</a>
        </div>
    </nav>

    <!-- KONTEN UTAMA -->
    <section class="hero">
        <div class="hero-content">
            <h1>Sistem Layanan <br><span>Pengaduan Sarana Sekolah</span></h1>
            <p>
                Sampaikan aspirasi dan keluhan fasilitas sekolah dengan mudah, cepat, dan transparan. 
                Bantu kami menciptakan lingkungan belajar yang lebih baik.
            </p>

            <div class="action-container">
                
                <!-- Tombol Buat Pengaduan -->
                <a href="pengaduan.php" class="btn-card btn-primary">
                    <i class="fa-solid fa-pen-to-square"></i> Buat Pengaduan
                </a>

                <?php if($isLoggedIn): ?>
                    
                    <!-- Jika Login: Muncul Tombol Dashboard & Logout -->
                    
                    <a href="admin.php" class="btn-card btn-secondary">
                        <i class="fa-solid fa-user-shield"></i> Dashboard Admin
                    </a>
                    
                    <!-- Tombol Logout (Memicu Modal Custom, Bukan Alert) -->
                    <a href="javascript:void(0)" onclick="showLogoutConfirm()" class="btn-card btn-danger">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                    
                <?php else: ?>
                    
                    <!-- Jika Belum Login: Muncul Tombol Login (Memicu Modal) -->
                    <a href="javascript:void(0)" onclick="document.getElementById('loginModal').style.display='flex';" class="btn-card btn-secondary">
                        <i class="fa-solid fa-lock"></i> Login Admin
                    </a>
                    
                <?php endif; ?>

            </div>
        </div>
    </section>

    <!-- MODAL LOGIN -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span onclick="document.getElementById('loginModal').style.display='none'" class="close-modal">&times;</span>
            <h3 style="margin-bottom:25px; color:var(--primary-dark); font-size: 1.5rem;">Login Admin</h3>
            
            <?php if(isset($loginError)): ?>
                <div class="error-msg" style="display:block;"><?= $loginError ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="login_action" value="true">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn-block">Masuk Sistem</button>
            </form>
        </div>
    </div>

    <!-- MODAL KONFIRMASI LOGOUT -->
    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <i class="fa-solid fa-circle-exclamation" style="font-size: 3rem; color: var(--danger); margin-bottom: 15px;"></i>
            <h3 class="confirm-title">Yakin ingin keluar?</h3>
            <p class="confirm-text">Anda harus login kembali untuk mengakses halaman admin.</p>
            
            <div class="confirm-actions">
                <button onclick="document.getElementById('confirmModal').style.display='none'" class="btn-confirm-no">Batal</button>
                <!-- Link PHP Logout -->
                <a href="?action=logout" class="btn-confirm-yes">Ya, Keluar</a>
            </div>
        </div>
    </div>

    <script>
        // Fungsi Buka Modal Logout
        function showLogoutConfirm() {
            document.getElementById('confirmModal').style.display = 'flex';
        }

        // Tutup Modal jika klik di luar area konten (Background gelap)
        window.onclick = function(event) {
            var loginModal = document.getElementById('loginModal');
            var confirmModal = document.getElementById('confirmModal');

            if (event.target == loginModal) {
                loginModal.style.display = "none";
            }
            if (event.target == confirmModal) {
                confirmModal.style.display = "none";
            }
        }
    </script>
</body>
</html>