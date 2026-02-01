<?php
include "../config/database.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pegawai') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));

// Hitung hak cuti tahunan
$hak_cuti = $user['hak_cuti_tahunan'];

// Hitung total cuti tahun ini
$tahun_ini = date('Y');
$total_cuti = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(lama) as total FROM cuti WHERE user_id='$user_id' AND YEAR(tanggal_mulai)='$tahun_ini' AND status='Disetujui'"));
$total_cuti = $total_cuti['total'] ? $total_cuti['total'] : 0;

// Sisa cuti
$sisa_cuti = $hak_cuti - $total_cuti;
if ($sisa_cuti < 0) $sisa_cuti = 0;

// Cuti menunggu
$menunggu = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM cuti WHERE user_id='$user_id' AND status='Menunggu'"));

// Ambil cuti mendatang
$cuti_mendatang = mysqli_query($conn, "SELECT * FROM cuti WHERE user_id='$user_id' AND tanggal_mulai >= CURDATE() AND status='Disetujui' ORDER BY tanggal_mulai ASC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Dashboard Pegawai - Pengadilan Agama Sendawar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0f6b3d;
            --sidebar-dark: #222;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --border-radius: 12px;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .header {
            background: var(--primary-color);
            color: white;
            padding: 15px 20px;
            text-align: center;
            font-weight: bold;
            font-size: 1.3rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .header-content {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-logo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #333;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .header-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .sidebar {
            background: var(--sidebar-dark);
            min-height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: -250px;
            z-index: 1000;
            transition: left 0.3s ease;
            padding-top: 20px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.3);
            overflow-y: auto;
        }

        .sidebar.show {
            left: 0;
        }

        .sidebar-header {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .sidebar-title {
            color: white;
            font-weight: 600;
            flex: 1;
            display: flex;
            align-items: center;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 12px 25px;
            margin: 5px 10px;
            border-radius: 8px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
        }

        .sidebar .nav-link i {
            width: 24px;
            margin-right: 10px;
            font-size: 18px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.15);
            color: white;
            text-decoration: none;
        }

        .sidebar .nav-link.active {
            background: rgba(15, 107, 61, 0.3);
            border-left: 3px solid #4ade80;
        }

        .main-content {
            margin-left: 0;
            padding: 20px;
            transition: margin-left 0.3s ease;
        }

        .main-content.shifted {
            margin-left: 250px;
        }

        .stat-box {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin: 20px 0;
        }

        .stat-card {
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 20px;
            color: white;
            flex: 1;
            min-width: 200px;
            text-align: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h4 {
            margin: 0 0 10px 0;
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .stat-card h1 {
            font-size: 2.5rem;
            margin: 5px 0;
            font-weight: bold;
        }

        .stat-card span {
            font-size: 0.9rem;
            opacity: 0.85;
        }

        .green { background: #2196F3; }
        .blue { background: #4CAF50; }
        .orange { background: #FF9800; }
        .red { background: #F44336; }

        .card {
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 20px;
            margin-bottom: 20px;
        }

        .table th { 
            background: var(--primary-color); 
            color: white; 
        }
        .table th, .table td {
            vertical-align: middle;
            padding: 12px 15px;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(15, 107, 61, 0.05);
        }

        /* Toggle button for mobile */
        .menu-btn {
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1002;
            background: var(--primary-color);
            color: white;
            border: none;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.3s;
            padding: 5px;
        }

        .menu-btn:hover {
            background: #0a4d2a;
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }

        /* Responsive design */
        @media (max-width: 991.98px) {
            .menu-btn {
                display: flex !important;
            }
            
            .main-content {
                margin-left: 0;
                padding-top: 60px;
            }
            
            .sidebar {
                left: -250px;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .main-content.shifted {
                margin-left: 250px;
            }
            
            .overlay.show {
                display: block;
            }
        }

        /* Desktop specific */
        @media (min-width: 992px) {
            .menu-btn {
                display: none !important;
            }
            
            .sidebar {
                left: 0;
                width: 250px;
                position: fixed;
            }
            
            .main-content {
                margin-left: 250px;
            }
        }
        
        .btn-guide {
            background: #0f6b3d;
            color: white;
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 8px;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
        }
        .btn-guide:hover {
            background: #0a4d2a;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <!-- Menu Toggle Button (Only on Mobile) -->
    <button class="menu-btn" id="menuToggle">
        <i class="fas fa-bars" style="font-size: 22px;"></i>
    </button>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <!-- Perubahan: Hanya nama pengguna dengan ikon di sidebar -->
            <div class="sidebar-title">
                <i class="fas fa-user me-2"></i><?= htmlspecialchars($_SESSION['nama']) ?>
            </div>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-home"></i>
                    <span class="link-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="ajukan_cuti.php">
                    <i class="fas fa-file-alt"></i>
                    <span class="link-text">Ajukan Cuti</span>
                    <?php if ($menunggu > 0): ?>
                        <span class="badge bg-warning ms-2"><?=$menunggu?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="riwayat.php">
                    <i class="fas fa-history"></i>
                    <span class="link-text">Riwayat Cuti</span>
                </a>
            </li>
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link" href="../auth/ubah_password.php">
                    <i class="fas fa-lock"></i>
                    <span class="link-text">Ubah Password</span>
                </a>
            </li>
            <li class="nav-item mt-2">
                <a class="nav-link" href="../auth/logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="link-text">Logout</span>
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Overlay for sidebar mobile -->
    <div class="overlay" id="overlay"></div>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Perubahan: Logo PA Sendawar di header -->
        <div class="header">
            <div class="header-content">
                <?php if (file_exists('../assets/img/logo.png')): ?>
                    <div class="header-logo">
                        <img src="../assets/img/logo.png" alt="Logo">
                    </div>
                <?php endif; ?>
                <h3>E-Cuti Pengadilan Agama Sendawar</h3>
            </div>
        </div>
        
        <!-- Tambahkan greeting di bawah header -->
        <div class="greeting mt-3 mb-4">
            <h4><i class="fas fa-user me-2"></i>Halo, <?= htmlspecialchars($_SESSION['nama']) ?>!</h4>
        </div>
        
        <div class="stat-box">
            <div class="stat-card blue">
                <h4>Hak Cuti 2026</h4>
                <h1><?= $hak_cuti ?></h1>
                <span>Hari</span>
            </div>
            <div class="stat-card green">
                <h4>Jumlah Cuti</h4>
                <h1><?= $total_cuti ?></h1>
                <span>Hari</span>
            </div>
            <div class="stat-card orange">
                <h4>Sisa Cuti</h4>
                <h1><?= $sisa_cuti ?></h1>
                <span>Hari</span>
            </div>
            <div class="stat-card red">
                <h4>Cuti Menunggu</h4>
                <h1><?= $menunggu ?></h1>
                <span>Pengajuan</span>
            </div>
        </div>
        
        <!-- Tambahkan konten tambahan di sini -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <h5 class="card-title mb-3">Pengumuman</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-bell me-2 text-warning"></i>Perhatian untuk Pengajuan Cuti Tahunan</span>
                        </li>
                        <li class="list-group-item">
                            Mohon ajukan cuti minimal 3 hari sebelum tanggal mulai cuti
                        </li>
                        <li class="list-group-item">
                            Pastikan alamat dan nomor telepon selama cuti selalu aktif
                        </li>
                    </ul>
                </div>
                
                <!-- Tambahkan card panduan formulir cuti -->
                <div class="card mt-4">
                    <h5 class="card-title mb-3">Formulir Cuti Resmi</h5>
                    <p class="mb-3">Sesuai dengan Surat Edaran Sekretaris Mahkamah Agung RI Nomor 13 Tahun 2019 tentang Petunjuk Pelaksanaan Peraturan Pemerintah Nomor 11 Tahun 2021 dan Peraturan Pemerintah Nomor 12 Tahun 2021.</p>
                    <a href="../surat/cetak_formulir_cuti.php" class="btn-guide">
                        <i class="fas fa-file-alt me-2"></i>Lihat Formulir Resmi
                    </a>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0">Cuti Mendatang</h5>
                        <a href="riwayat.php" class="text-decoration-none small">Lihat Semua</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($cuti_mendatang) > 0): ?>
                                    <?php while ($c = mysqli_fetch_assoc($cuti_mendatang)): ?>
                                        <tr>
                                            <td><?=date('d-m-Y', strtotime($c['tanggal_mulai']))?></td>
                                            <td><?=htmlspecialchars($c['jenis_cuti'])?></td>
                                            <td>
                                                <span class="badge bg-success">Disetujui</span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">Tidak ada cuti mendatang</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.getElementById('menuToggle');
            const overlay = document.getElementById('overlay');
            const mainContent = document.getElementById('mainContent');
            
            // Pastikan semua elemen ada
            if (!sidebar || !menuToggle) {
                console.error("Elemen sidebar atau menuToggle tidak ditemukan");
                return;
            }
            
            // Fungsi untuk membuka sidebar
            function openSidebar() {
                sidebar.classList.add('show');
                mainContent.classList.add('shifted');
                overlay.style.display = 'block';
            }
            
            // Fungsi untuk menutup sidebar
            function closeSidebar() {
                sidebar.classList.remove('show');
                mainContent.classList.remove('shifted');
                overlay.style.display = 'none';
            }
            
            // Event handlers
            menuToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                e.preventDefault();
                openSidebar();
            });
            
            menuToggle.addEventListener('touchstart', function(e) {
                e.stopPropagation();
                e.preventDefault();
                openSidebar();
            });
            
            overlay.addEventListener('click', function() {
                closeSidebar();
            });
            
            // Tutup sidebar saat klik di luar di mobile
            document.addEventListener('click', function(e) {
                if (window.innerWidth < 992 && sidebar.classList.contains('show')) {
                    if (!sidebar.contains(e.target) && e.target !== menuToggle) {
                        closeSidebar();
                    }
                }
            });
            
            // Pastikan tidak ada event listener ganda
            console.log("Sidebar functionality initialized");
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>