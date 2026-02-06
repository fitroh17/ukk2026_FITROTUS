<?php
session_start();
include 'config.php'; 

// --- 1. LOGIKA PENYIMPANAN (INI YANG HILANG SEBELUMNYA) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_pengaduan'])) {
    $nama = trim($_POST['nama'] ?? '');
    $nis = trim($_POST['nis'] ?? '');
    $kat = $_POST['kategori'] ?? '';
    $isi = trim($_POST['pengaduan'] ?? ''); 
    $lokasi = $_POST['lokasi'] ?? ''; 

    if ($nama && $nis && $kat && $isi && $lokasi) {
        try {
            // Buat ID Unik
            $id_unik = 'ASP-' . time() . substr(md5(rand()), 0, 4);

            // Simpan ke tabel input_aspirasi
            $sqlInput = "INSERT INTO input_aspirasi (id_pelaporan, nama, nis, id_kategori, lokasi, ket) 
                         VALUES (?, ?, ?, ?, ?, ?)";
            $stmtInput = $pdo->prepare($sqlInput);
            $simpan1 = $stmtInput->execute([$id_unik, $nama, $nis, $kat, $lokasi, $isi]);

            // Simpan ke tabel aspirasi (Status)
            $sqlAspirasi = "INSERT INTO aspirasi (id_aspirasi, status, id_kategori, feedback) 
                            VALUES (?, 'Pending', ?, '-')";
            $stmtAspirasi = $pdo->prepare($sqlAspirasi);
            $simpan2 = $stmtAspirasi->execute([$id_unik, $kat]);

            if($simpan1 && $simpan2) {
                $_SESSION['message'] = "Pengaduan berhasil dikirim!";
                $_SESSION['msg_type'] = 'success';
            } else {
                $_SESSION['message'] = "Gagal menyimpan data.";
                $_SESSION['msg_type'] = 'error';
            }

        } catch (PDOException $e) {
            $_SESSION['message'] = "DB Error: " . $e->getMessage();
            $_SESSION['msg_type'] = 'error';
        }
    } else {
        $_SESSION['message'] = "Mohon lengkapi semua kolom.";
        $_SESSION['msg_type'] = 'error';
    }
    
    // Refresh halaman agar data muncul
    header("Location: pengaduan.php");
    exit;
}

// --- 2. LOGOUT ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: home.php");
    exit;
}

// --- 3. LOGIN ---
$message = "";
$msgType = "";
if (isset($_POST['login_action'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if ($username === 'admin' && $password === '123') {
        $_SESSION['user'] = 'admin';
        header("Location: admin.php");
        exit;
    } else {
        $message = "Username atau Password salah!";
        $msgType = 'error';
    }
}

// --- 4. AMBIL DATA UNTUK TABEL RIWAYAT BERDASARKAN NIS ---
$data = [];
$filterNIS = '';

// Cek apakah ada filter NIS dari form
if (isset($_POST['filter_nis']) || isset($_GET['nis'])) {
    $filterNIS = trim($_POST['cari_nis'] ?? $_GET['nis'] ?? '');
    
    if ($filterNIS) {
        $sql = "SELECT input_aspirasi.*, aspirasi.status 
                FROM input_aspirasi 
                LEFT JOIN aspirasi ON input_aspirasi.id_pelaporan = aspirasi.id_aspirasi 
                WHERE input_aspirasi.nis = ?
                ORDER BY input_aspirasi.id_pelaporan DESC";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$filterNIS]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $data = []; 
        }
    }
}

$categoryMap = [
    '1' => 'Kelistrikan',
    '2' => 'Meubelair',
    '3' => 'Kebersihan',
    '4' => 'Bangunan',
    '5' => 'Lainnya'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan Pengaduan Sekolah SMKN 12 MALANG</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0056b3; 
            --secondary-color: #004494;
            --accent-bg: #f0f9ff; 
            --body-gradient: linear-gradient(135deg, #e0f7fa 0%, #e1efff 100%); 
            --text-color: #333;
            --card-bg: #ffffff;
            --status-pending: #ffc107; 
            --status-proses: #17a2b8;  
            --status-selesai: #28a745; 
            --danger: #dc3545;
            /* Warna Lokasi */
            --loc-class: #6c757d;    /* Abu-abu untuk Kelas */
            --loc-lab: #0dcaf0;      /* Biru Muda untuk Lab */
            --loc-facility: #fd7e14; /* Oranye untuk Fasilitas Umum */
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }

        body { background: var(--body-gradient); min-height: 100vh; color: var(--text-color); padding-bottom: 50px; }

        header { background-color: var(--primary-color); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        
        .header-brand { display: flex; align-items: center; gap: 15px; }
        .logo-sekolah { width: 60px; height: auto; border-radius: 50%; background: white; padding: 2px; }
        .text-brand h1 { font-size: 1.8rem; margin-bottom: 0px; line-height: 1.2; }
        .text-brand p { font-size: 0.9rem; opacity: 0.9; margin-top: 2px; }
        
        .btn-login { background-color: rgba(255, 255, 255, 0.2); color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; border: 1px solid rgba(255, 255, 255, 0.4); font-weight: 600; transition: 0.3s; cursor: pointer; }
        .btn-login:hover { background-color: white; color: var(--primary-color); }

        .container { max-width: 1200px; margin: 2rem auto; padding: 0 1rem; display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; }
        
        .card { background: var(--card-bg); border-radius: 12px; padding: 2rem; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .card-title { margin-bottom: 1.5rem; color: var(--primary-color); font-size: 1.25rem; border-bottom: 2px solid var(--accent-bg); padding-bottom: 0.5rem; font-weight: 700; }
        
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; font-size: 0.9rem; color: #555; }
        .form-control { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 1rem; transition: 0.3s; }
        .form-control:focus { border-color: var(--primary-color); outline: none; box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.1); }
        
        .btn-submit { background-color: var(--primary-color); color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer; width: 100%; font-size: 1rem; font-weight: bold; transition: 0.3s; }
        .btn-submit:hover { background-color: var(--secondary-color); transform: translateY(-2px); }

        /* Filter Search Box */
        .filter-box { background: var(--accent-bg); padding: 1.5rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .filter-form { display: flex; gap: 10px; align-items: flex-end; }
        .filter-form .form-group { margin-bottom: 0; flex: 1; }
        .btn-filter { background-color: var(--primary-color); color: white; border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-size: 1rem; font-weight: bold; transition: 0.3s; white-space: nowrap; }
        .btn-filter:hover { background-color: var(--secondary-color); }
        .btn-reset { background-color: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-size: 1rem; font-weight: bold; transition: 0.3s; white-space: nowrap; }
        .btn-reset:hover { background-color: #5a6268; }

        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        th { background-color: var(--accent-bg); color: var(--primary-color); font-weight: 700; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; }
        tr:hover { background-color: #f8fafc; }

        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; color: white; display: inline-block; }
        .bg-pending { background-color: var(--status-pending); color: #333; }
        .bg-proses { background-color: var(--status-proses); }
        .bg-selesai { background-color: var(--status-selesai); }

        /* Warna Badge Lokasi */
        .loc-class { background-color: var(--loc-class); }
        .loc-lab { background-color: var(--loc-lab); color: #000; }
        .loc-facility { background-color: var(--loc-facility); }

        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(4px); }
        .modal-content { background-color: #fff; margin: 10% auto; padding: 30px; border: none; width: 350px; border-radius: 12px; box-shadow: 0 20px 50px rgba(0,0,0,0.2); text-align: center; position: relative; }
        .close { position: absolute; right: 20px; top: 10px; color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: var(--danger); }

        .toast { position: fixed; bottom: 20px; right: 20px; padding: 15px 25px; background: white; border-left: 5px solid var(--primary-color); box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-radius: 4px; display: flex; align-items: center; z-index: 2000; animation: slideIn 0.3s ease-out; }
        .toast.error { border-left-color: var(--danger); }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        .info-message { background: #e3f2fd; border-left: 4px solid #2196f3; padding: 12px 16px; border-radius: 4px; margin-bottom: 1rem; font-size: 0.9rem; color: #1565c0; }

        @media (max-width: 768px) {
            .container { grid-template-columns: 1fr; }
            header { flex-direction: column; text-align: center; gap: 15px; }
            .header-brand { flex-direction: column; gap: 5px; }
            .filter-form { flex-direction: column; }
            .btn-filter, .btn-reset { width: 100%; }
        }
    </style>
</head>
<body>

    <header>
        <div class="header-brand">
            <img src="logo.jpg" alt="Logo Sekolah" class="logo-sekolah">
            <div class="text-brand">
                <h1>SMKN 12 MALANG</h1>
                <p>Sistem Layanan Pengaduan & Aspirasi</p>
            </div>
        </div>
        <button onclick="document.getElementById('id01').style.display='block'" class="btn-login">Login Admin</button>
    </header>

    <div id="id01" class="modal">
        <div class="modal-content">
            <span onclick="document.getElementById('id01').style.display='none'" class="close">&times;</span>
            <h3 style="margin-bottom:20px; color:var(--primary-color);">Login Admin</h3>
            <?php if($message): ?>
                <div style="color: red; margin-bottom: 10px; font-size: 0.9rem;"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="login_action" value="true">
                <div class="form-group"><input type="text" name="username" class="form-control" placeholder="Username (admin)" required></div>
                <div class="form-group"><input type="password" name="password" class="form-control" placeholder="Password (123)" required></div>
                <button type="submit" class="btn-submit">Masuk Dashboard</button>
            </form>
        </div>
    </div>

    <main class="container">
        <!-- FORMULIR -->
        <section class="card">
            <div class="card-title">Formulir Pengaduan</div>
            
            <form action="" method="POST">
                <input type="hidden" name="kirim_pengaduan" value="true">
                
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Nama Siswa" required>
                </div>
                <div class="form-group">
                    <label for="nis">NIS</label>
                    <input type="number" name="nis" class="form-control" placeholder="Nomor Induk Siswa" required>
                </div>

                <!-- INPUT LOKASI -->
                <div class="form-group">
                    <label for="lokasi">Lokasi Ruangan</label>
                    <select name="lokasi" class="form-control" required>
                        <option value="">-- Pilih Lokasi --</option>
                        <optgroup label="Area Kelas">
                            <option value="Kelas X">Kelas X</option>
                            <option value="Kelas XI">Kelas XI</option>
                            <option value="Kelas XII">Kelas XII</option>
                        </optgroup>
                        <optgroup label="Laboratorium">
                            <option value="Lab Komputer">Lab Komputer</option>
                            <option value="Lab Bahasa">Lab Bahasa</option>
                            <option value="Lab TKJ">Lab TKJ</option>
                        </optgroup>
                        <optgroup label="Fasilitas Umum">
                            <option value="Kantin">Kantin</option>
                            <option value="Toilet Siswa">Toilet Siswa</option>
                            <option value="Perpustakaan">Perpustakaan</option>
                        </optgroup>
                    </select>
                </div>

                <div class="form-group">
                    <label for="kategori">Kategori</label>
                    <select name="kategori" class="form-control" required>
                        <option value="">-- Pilih Kategori --</option>
                        <option value="1">Kelistrikan</option>
                        <option value="2">Meubelair</option>
                        <option value="3">Kebersihan</option>
                        <option value="4">Bangunan</option>
                        <option value="5">Lainnya</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="pengaduan">Detail Pengaduan</label>
                    <textarea name="pengaduan" class="form-control" rows="4" placeholder="Jelaskan detail keluhan..." required></textarea>
                </div>

                <button type="submit" class="btn-submit">Kirim Laporan</button>
            </form>
        </section>

        <!-- RIWAYAT LAPORAN DENGAN FILTER NIS -->
        <section class="card">
            <div class="card-title">Riwayat Laporan Saya</div>
            
            <!-- FILTER BOX -->
            <div class="filter-box">
                <form method="POST" class="filter-form">
                    <input type="hidden" name="filter_nis" value="true">
                    <div class="form-group">
                        <label for="cari_nis">Masukkan NIS Anda</label>
                        <input type="number" name="cari_nis" class="form-control" placeholder="Contoh: 12345" value="<?= htmlspecialchars($filterNIS) ?>" required>
                    </div>
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Cari Laporan</button>
                    <?php if($filterNIS): ?>
                        <a href="pengaduan.php" class="btn-reset" style="text-decoration: none; display: inline-block; text-align: center;"><i class="fas fa-redo"></i> Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if($filterNIS && count($data) > 0): ?>
                <div class="info-message">
                    <i class="fas fa-info-circle"></i> Menampilkan <strong><?= count($data) ?></strong> laporan untuk NIS: <strong><?= htmlspecialchars($filterNIS) ?></strong>
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Lokasi</th>
                            <th>Kategori</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($filterNIS && count($data) > 0): ?>
                            <?php foreach($data as $row): 
                                // Logika Status
                                $badgeClass = 'bg-pending';
                                $displayStatus = 'Pending';
                                $statusDB = $row['status'] ?? 'Pending';
                                
                                if($statusDB == 'Diproses') { $badgeClass = 'bg-proses'; $displayStatus = 'Diproses'; }
                                if($statusDB == 'Selesai') { $badgeClass = 'bg-selesai'; $displayStatus = 'Selesai'; }

                                $namaKategori = $categoryMap[$row['id_kategori']] ?? 'Lainnya';
                                
                                // Logika Warna Lokasi
                                $locValue = $row['lokasi'] ?? 'Lainnya';
                                $locBadge = 'loc-facility'; // Default
                                if (stripos($locValue, 'Kelas') !== false) {
                                    $locBadge = 'loc-class';
                                } elseif (stripos($locValue, 'Lab') !== false) {
                                    $locBadge = 'loc-lab';
                                }
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row['id_pelaporan']) ?></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                
                                <!-- TAMPILAN LOKASI -->
                                <td>
                                    <span class="badge <?= $locBadge ?>">
                                        <?= htmlspecialchars($locValue) ?>
                                    </span>
                                </td>

                                <td><?= $namaKategori ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= $displayStatus ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php elseif($filterNIS && count($data) == 0): ?>
                            <tr><td colspan="5" style="text-align:center; color: #888; padding: 20px;">Tidak ada laporan ditemukan untuk NIS: <strong><?= htmlspecialchars($filterNIS) ?></strong></td></tr>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; color: #888; padding: 20px;"><i class="fas fa-search"></i> Masukkan NIS Anda untuk melihat riwayat laporan</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <?php if(isset($_SESSION['message'])): ?>
        <?php 
            $msg = $_SESSION['message']; $type = $_SESSION['msg_type'];
            unset($_SESSION['message']); unset($_SESSION['msg_type']);
        ?>
        <div class="toast <?= $type ?>"><span><?= $msg ?></span></div>
        <script>setTimeout(() => { const t = document.querySelector('.toast'); if(t) { t.style.opacity = '0'; t.style.transform = 'translateY(10px)'; t.style.transition = 'all 0.5s'; setTimeout(()=>t.remove(), 500); } }, 3000);</script>
    <?php endif; ?>

</body>
</html>