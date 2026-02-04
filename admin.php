<?php
session_start();
include 'config.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: pengaduan.php");
    exit;
}

if (!isset($_SESSION['user']) || $_SESSION['user'] !== 'admin') {
    header("Location: login.php");
    exit;
}

 $message = "";
 $msgType = "success"; 

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $pdo->prepare("DELETE FROM aspirasi WHERE id_aspirasi = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM input_aspirasi WHERE id_pelaporan = ?")->execute([$id]);
        $message = "Data berhasil dihapus!";
        $msgType = "success";
    } catch (PDOException $e) {
        $message = "Gagal menghapus: " . $e->getMessage();
        $msgType = "error";
    }
}

if (isset($_POST['update_status'])) {
    $id = $_POST['id_laporan'];
    $status = $_POST['status'];
    
    $newFeedback = '-';
    if ($status == 'Diproses') $newFeedback = 'Laporan diterima, teknisi akan segera menuju lokasi.';
    if ($status == 'Selesai') $newFeedback = 'Perbaikan selesai. Terima kasih atas laporannya.';

    try {
        $upd = $pdo->prepare("UPDATE aspirasi SET status = ?, feedback = ? WHERE id_aspirasi = ?");
        $upd->execute([$status, $newFeedback, $id]);
        $message = "Status diperbarui menjadi: $status";
        $msgType = "success";
    } catch (PDOException $e) {
        $message = "Error update status: " . $e->getMessage();
        $msgType = "error";
    }
}

if (isset($_POST['edit_data'])) {
    $id = $_POST['id_edit'];
    $nama_baru = $_POST['nama_edit'];
    $nis_baru = $_POST['nis_edit'];
    $lokasi_baru = $_POST['lokasi_edit'];
    $kategori_baru = $_POST['kategori_edit'];
    $isi_baru = $_POST['isi_edit'];

    try {
        $sql = "UPDATE input_aspirasi 
                SET nama = ?, nis = ?, lokasi = ?, id_kategori = ?, ket = ? 
                WHERE id_pelaporan = ?";
        $pdo->prepare($sql)->execute([$nama_baru, $nis_baru, $lokasi_baru, $kategori_baru, $isi_baru, $id]);
        
        $message = "Data laporan berhasil diperbarui!";
        $msgType = "success";
    } catch (PDOException $e) {
        $message = "Error edit data: " . $e->getMessage();
        $msgType = "error";
    }
}

 $sql = "SELECT input_aspirasi.*, aspirasi.status 
        FROM input_aspirasi 
        LEFT JOIN aspirasi ON input_aspirasi.id_pelaporan = aspirasi.id_aspirasi 
        WHERE 1=1";

 $filterTextDate = "Semua Data";
 $filterTextCat = "Semua Kategori";

if (isset($_GET['filter_kategori']) && !empty($_GET['filter_kategori'])) {
    $catId = $_GET['filter_kategori'];
    $sql .= " AND input_aspirasi.id_kategori = '$catId'";
    $filterTextCat = $categoryMap[$catId] ?? 'Lainnya';
}

if (isset($_GET['start_date']) && !empty($_GET['start_date']) && isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $start = $_GET['start_date'];
    $end = $_GET['end_date'];
    // ID Format: ASP-timestamp. Ambil timestamp, convert ke date, lalu bandingkan.
    $sql .= " AND DATE(FROM_UNIXTIME(SUBSTRING(input_aspirasi.id_pelaporan, 5))) BETWEEN '$start' AND '$end'";
    $filterTextDate = date('d-m-Y', strtotime($start)) . " s/d " . date('d-m-Y', strtotime($end));
}
// Jika pilih tombol "Hari Ini"
elseif (isset($_GET['filter']) && $_GET['filter'] == 'today') {
    $sql .= " AND DATE(FROM_UNIXTIME(SUBSTRING(input_aspirasi.id_pelaporan, 5))) = CURDATE()";
    $filterTextDate = date('d-m-Y');
}

 $sql .= " ORDER BY input_aspirasi.id_pelaporan DESC";

 $stmt = $pdo->query($sql);
 $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

 $categoryMap = [
    '1' => 'Kelistrikan', '2' => 'Meubelair', '3' => 'Kebersihan',
    '4' => 'Bangunan', '5' => 'Lainnya'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SMKN 12 MALANG</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0056b3;
            --secondary-color: #004494;
            --danger: #dc3545;
            --success: #28a745;
            --warning: #ffc107;
            --bg-body: #f4f6f9;
            --text-color: #333;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        
        body { background: var(--bg-body); display: flex; min-height: 100vh; }
        
        .sidebar {
            width: 260px; background: #1e3a8a; color: white; padding: 20px;
            position: fixed; height: 100%; display: flex; flex-direction: column;
        }
        .sidebar h2 { font-size: 1.5rem; margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.2); padding-bottom: 15px; }
        .menu-item {
            display: block; padding: 12px 15px; color: rgba(255,255,255,0.8); 
            text-decoration: none; border-radius: 6px; margin-bottom: 5px;
        }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.2); color: white; }
        
        .logout-btn { margin-top: auto; background: rgba(220,53,69,0.2); border: 1px solid rgba(220,53,69,0.5); }
        .logout-btn:hover { background: var(--danger); color: white; border-color: var(--danger); }

        .main-content { margin-left: 260px; padding: 2rem; width: 100%; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        
        /* CARD UTAMA */
        .stat-card { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-left: 5px solid var(--primary-color); display: flex; flex-direction: column; justify-content: center;}
        .stat-card h3 { font-size: 1rem; color: #666; margin-bottom: 5px; }
        .stat-card h1 { font-size: 2.5rem; margin: 0; }
        
        /* FILTER & CONTROL CARD */
        .control-card {
            background: white; padding: 1.5rem;
            border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border-left: 5px solid #6c757d; 
            display: flex; flex-direction: column; gap: 10px;
        }
        
        .filter-row { display: flex; gap: 10px; align-items: center; }
        .filter-row label { font-size: 0.85rem; font-weight: 600; color: #555; white-space: nowrap; }
        
        .form-control-sm { width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.9rem; }
        
        .btn-action { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.85rem; font-weight: 600; text-align: center; text-decoration: none; display: inline-block; transition: 0.2s; }
        .btn-action:hover { opacity: 0.9; }
        .btn-primary { background: var(--primary-color); color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-success { background: var(--success); color: white; }
        .btn-outline { background: transparent; border: 1px solid #999; color: #555; }
        
        .table-container { background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; vertical-align: top; } 
        th { background: #f8fafc; color: #555; font-weight: 600; }
        
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; color: white; }
        .bg-pending { background: var(--warning); color: #333; }
        .bg-proses { background: #17a2b8; }
        .bg-selesai { background: var(--success); }
        
        /* Action Buttons in Table */
        .action-container { display: flex; flex-direction: column; gap: 12px; min-width: 150px; }
        .status-wrapper { display: flex; flex-direction: column; gap: 6px; }
        .status-wrapper label { font-size: 0.75rem; font-weight: 600; color: #666; }
        .status-wrapper select { width: 100%; padding: 6px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.85rem; background: #fff; }
        .button-wrapper { display: flex; gap: 8px; }
        .btn-table { padding: 5px 8px; border: none; border-radius: 3px; cursor: pointer; font-size: 0.75rem; font-weight: 600; text-align: center; flex: 1; transition: 0.2s; text-decoration: none; display: block; }
        .btn-ok { background-color: var(--primary-color); color: white; width: 100%; }
        .btn-ok:hover { background-color: var(--secondary-color); }
        .btn-edit { background-color: #ffc107; color: #333; }
        .btn-edit:hover { background-color: #e0a800; }
        .btn-delete { background-color: var(--danger); color: white; }
        .btn-delete:hover { background-color: #c82333; }

        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 5% auto; padding: 30px; width: 500px; border-radius: 10px; position: relative; }
        .close { float: right; font-size: 28px; cursor: pointer; font-weight: bold; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom:5px; font-weight: 600; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }

        .alert { padding: 15px; margin-bottom: 20px; border-radius: 6px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }

        @media (max-width: 768px) {
            .sidebar { width: 70px; padding: 10px; }
            .sidebar h2 { display: none; }
            .main-content { margin-left: 70px; }
            .action-container { min-width: 150px; }
            .filter-row { flex-wrap: wrap; }
        }

        /* --- CSS KHUSUS PRINT --- */
        @media print {
            .sidebar, .stats-grid, .alert, .no-print { display: none !important; }
            .action-container, .status-wrapper, .button-wrapper, .btn-table { display: none !important; }
            body { background: white; display: block; }
            .main-content { margin: 0; padding: 0; width: 100%; position: static; }
            .table-container { box-shadow: none; padding: 0; margin-top: 20px; }
            table { border:1px solid #000; width: 100%; }
            th, td { border:1px solid #000; padding: 8px; color: black; }
            th { background: #eee !important; -webkit-print-color-adjust: exact; }
            .badge { background: none !important; color: black !important; border: none; font-weight: bold; text-decoration: underline; }
            
            .print-header { display: block !important; text-align: center; margin-bottom: 20px; border-bottom: 3px solid black; padding-bottom: 10px; }
            .print-header h2 { margin: 0; font-size: 24px; text-transform: uppercase; }
            .print-header p { margin: 5px 0; font-size: 14px; }

            .col-id { display: none; } 
            .col-date-print { display: table-cell !important; }
        }
        .col-date-print { display: none; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h2>Admin SMKN 12</h2>
        <a href="admin.php" class="menu-item active">Dashboard</a>
        <a href="?logout=true" class="menu-item logout-btn" onclick="return confirm('Yakin ingin keluar?')">
            <i class="fa-solid fa-sign-out-alt"></i> Logout
        </a>
    </aside>

    <main class="main-content">
        
        <!-- HEADER -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;" class="no-print">
            <h1>Daftar Pengaduan</h1>
            <a href="home.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 15px; font-size: 0.9rem; background: #6c757d; color: white; border-radius: 6px; text-decoration: none;">
                <i class="fa-solid fa-house-chimney"></i> Lihat Home
            </a>
        </div>

        <?php if($message): ?>
            <div class="alert <?= $msgType == 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <!-- Kartu Total -->
            <div class="stat-card">
                <h3>Total Laporan</h3>
                <h1><?= count($data) ?></h1>
            </div>
            
            <!-- KARTU FILTER (DIPERBARUI) -->
            <div class="control-card no-print">
                <!-- Filter 1: Pencarian Nama -->
                <div class="filter-row">
                    <input type="text" id="searchInput" placeholder="Cari Nama / NIS..." class="form-control-sm" onkeyup="filterTable()">
                    <button class="btn-action btn-primary" onclick="filterTable()" style="width:auto;">Cari</button>
                </div>

                <hr style="border:0; border-top:1px solid #eee; margin: 5px 0;">

                <!-- Filter 2: Kategori -->
                <div class="filter-row">
                    <label>Kategori:</label>
                    <select id="filterKategori" class="form-control-sm">
                        <option value="">-- Semua --</option>
                        <option value="1">Kelistrikan</option>
                        <option value="2">Meubelair</option>
                        <option value="3">Kebersihan</option>
                        <option value="4">Bangunan</option>
                        <option value="5">Lainnya</option>
                    </select>
                </div>

                <!-- Filter 3: Rentang Tanggal -->
                <div class="filter-row">
                    <label>Tanggal:</label>
                    <input type="date" id="startDate" class="form-control-sm">
                    <span>s/d</span>
                    <input type="date" id="endDate" class="form-control-sm">
                </div>

                <!-- Tombol Aksi Filter -->
                <div class="filter-row" style="margin-top:5px;">
                    <button onclick="applyFilters()" class="btn-action btn-success" style="flex:1;">Terapkan Filter</button>
                    <button onclick="window.print()" class="btn-action btn-secondary" style="flex:1;"><i class="fa-solid fa-print"></i> Cetak PDF</button>
                    <a href="admin.php" class="btn-action btn-outline" style="flex:0 0 auto;" title="Reset"><i class="fa-solid fa-rotate-right"></i></a>
                </div>
            </div>
        </div>

        <!-- HEADER PRINT -->
        <div class="print-header">
            <h2>Laporan Pengaduan Sekolah</h2>
            <p>SMKN 12 MALANG</p>
            <p><strong>Periode: <?= $filterTextDate ?></strong></p>
            <p><strong>Kategori: <?= $filterTextCat ?></strong></p>
        </div>

        <div class="table-container">
            <table id="dataTable">
                <thead>
                    <tr>
                        <th class="col-id">ID</th>
                        <th class="col-date-print">Tanggal</th>
                        <th>Siswa</th>
                        <th>Lokasi</th>
                        <th>Kategori</th>
                        <th>Isi Laporan</th>
                        <th>Status</th>
                        <th width="200px" class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($data) > 0): ?>
                        <?php foreach($data as $row): 
                            $status = $row['status'] ?? 'Pending';
                            $kategori = $categoryMap[$row['id_kategori']] ?? 'Lainnya';
                            
                            // Ambil timestamp
                            $timestamp = substr($row['id_pelaporan'], 4, 10);
                            $tanggal_laporan = date('d-m-Y', $timestamp);
                        ?>
                        <tr>
                            <td class="col-id"><?= htmlspecialchars($row['id_pelaporan']) ?></td>
                            <td class="col-date-print"><?= $tanggal_laporan ?></td>
                            
                            <td>
                                <?= htmlspecialchars($row['nama']) ?><br>
                                <small><?= htmlspecialchars($row['nis']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($row['lokasi']) ?></td>
                            <td><?= $kategori ?></td>
                            <td><?= htmlspecialchars(substr($row['ket'], 0, 30)) ?>...</td>
                            <td>
                                <span class="badge 
                                    <?= $status == 'Selesai' ? 'bg-selesai' : ($status == 'Diproses' ? 'bg-proses' : 'bg-pending') ?>">
                                    <?= $status ?>
                                </span>
                            </td>
                            <td class="no-print">
                                <div class="action-container">
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="id_laporan" value="<?= $row['id_pelaporan'] ?>">
                                        <input type="hidden" name="update_status" value="true">
                                        <div class="status-wrapper">
                                            <label>Status:</label>
                                            <select name="status" onchange="this.form.submit()">
                                                <option value="Pending" <?= $status=='Pending'?'selected':'' ?>>Pending</option>
                                                <option value="Diproses" <?= $status=='Diproses'?'selected':'' ?>>Proses</option>
                                                <option value="Selesai" <?= $status=='Selesai'?'selected':'' ?>>Selesai</option>
                                            </select>
                                            <button type="submit" class="btn-table btn-ok">OK</button>
                                        </div>
                                    </form>
                                    <div class="button-wrapper">
                                        <button onclick="openEditModal('<?= $row['id_pelaporan'] ?>', '<?= htmlspecialchars($row['nama'], ENT_QUOTES) ?>', '<?= $row['nis'] ?>', '<?= htmlspecialchars($row['lokasi'], ENT_QUOTES) ?>', '<?= $row['id_kategori'] ?>', '<?= htmlspecialchars($row['ket'], ENT_QUOTES) ?>')" class="btn-table btn-edit">
                                            Edit
                                        </button>
                                        <a href="?action=delete&id=<?= $row['id_pelaporan'] ?>" onclick="return confirm('Yakin ingin menghapus laporan ini?')" class="btn-table btn-delete">
                                            Hapus
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8" style="text-align:center;">Tidak ada data sesuai filter.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Modal Edit -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 style="margin-bottom: 20px;">Edit Data Laporan</h3>
            <form method="POST">
                <input type="hidden" name="id_edit" id="edit_id">
                <div class="form-group"><label>Nama Siswa</label><input type="text" name="nama_edit" id="edit_nama" class="form-control" required></div>
                <div class="form-group"><label>NIS</label><input type="number" name="nis_edit" id="edit_nis" class="form-control" required></div>
                <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi_edit" id="edit_lokasi" class="form-control" placeholder="Contoh: Lab Komputer" required></div>
                <div class="form-group"><label>Kategori</label><select name="kategori_edit" id="edit_kategori" class="form-control"><option value="1">Kelistrikan</option><option value="2">Meubelair</option><option value="3">Kebersihan</option><option value="4">Bangunan</option><option value="5">Lainnya</option></select></div>
                <div class="form-group"><label>Isi Laporan</label><textarea name="isi_edit" id="edit_isi" class="form-control" rows="3" required></textarea></div>
                <button type="submit" name="edit_data" class="btn-table btn-ok">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, nama, nis, lokasi, kat, isi) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_nis').value = nis;
            document.getElementById('edit_lokasi').value = lokasi;
            document.getElementById('edit_kategori').value = kat;
            document.getElementById('edit_isi').value = isi;
            document.getElementById('editModal').style.display = 'block';
        }
        function closeModal() { document.getElementById('editModal').style.display = 'none'; }

        // Fungsi Filter Tabel (Nama)
        function filterTable() {
            var input, filter, table, tr, td, i, txtValue;
            input = document.getElementById("searchInput");
            if(input) {
                filter = input.value.toUpperCase();
                table = document.getElementById("dataTable");
                tr = table.getElementsByTagName("tr");
                for (i = 1; i < tr.length; i++) {
                    tdName = tr[i].getElementsByTagName("td")[2]; // Kolom Siswa
                    if (tdName) {
                        txtValue = tdName.textContent || tdName.innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) { tr[i].style.display = ""; } 
                        else { tr[i].style.display = "none"; }
                    }       
                }
            }
        }

        // Fungsi Apply Filters (Kategori & Tanggal) -> Reload Halaman dengan Query String
        function applyFilters() {
            var cat = document.getElementById('filterKategori').value;
            var start = document.getElementById('startDate').value;
            var end = document.getElementById('endDate').value;
            
            // Bangun URL
            var url = "admin.php?";
            if(cat) url += "filter_kategori=" + cat + "&";
            if(start && end) url += "start_date=" + start + "&end_date=" + end + "&";
            
            // Hapus '&' terakhir jika ada
            if(url.endsWith('&')) url = url.slice(0, -1);
            
            window.location.href = url;
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('editModal')) closeModal();
        }
    </script>
</body>
</html>