<?php
session_start();
include "../config/database.php";

// Cek apakah user sudah login dan memiliki role pegawai
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pegawai') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$user_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));

// Ambil riwayat cuti
$query = "SELECT c.*, u.nama as nama_pegawai, u.nip, u.jabatan, u.golongan, u.unit_kerja 
          FROM cuti c 
          JOIN users u ON c.user_id = u.id 
          WHERE c.user_id = '$user_id' 
          ORDER BY c.tanggal_usulan DESC";
$cuti = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Riwayat Cuti - Pengadilan Agama Sendawar</title>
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

        .greeting {
            margin: 20px 0;
        }

        .table-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .table-header {
            background: var(--primary-color);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-submit {
            background: var(--primary-color);
            border: none;
            padding: 8px 16px;
            font-weight: 600;
            border-radius: 6px;
            color: white;
            transition: background 0.3s;
        }

        .btn-submit:hover {
            background: #0a4d2a;
        }

        .badge-status {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-menunggu {
            background: #ffc107;
            color: #000;
        }

        .status-disetujui {
            background: #28a745;
            color: white;
        }

        .status-ditolak {
            background: #dc3545;
            color: white;
        }

        .btn-cetak {
            background: #0f6b3d;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .btn-cetak:hover {
            background: #0a4d2a;
        }

        .btn-action {
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 0.85rem;
        }

        .btn-action.ditolak {
            background: #dc3545;
            color: white;
        }

        .btn-action.ditolak:hover {
            background: #c82333;
        }

        .btn-action.menunggu {
            background: #ffc107;
            color: #000;
        }

        .btn-action.menunggu:hover {
            background: #e0a800;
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

        .alert-info {
            background: #e8f5e9;
            border-color: #c8e6c9;
            color: #2e7d32;
        }

        .alert-warning {
            background: #fff8e1;
            border-color: #ffecb3;
            color: #f57f17;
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
            <div class="sidebar-title">
                <i class="fas fa-user me-2"></i><?= htmlspecialchars($_SESSION['nama']) ?>
            </div>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-home"></i>
                    <span class="link-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="ajukan_cuti.php">
                    <i class="fas fa-file-alt"></i>
                    <span class="link-text">Ajukan Cuti</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="riwayat.php">
                    <i class="fas fa-history"></i>
                    <span class="link-text">Riwayat Cuti</span>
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
        <!-- Header with logo and institution name -->
        <div class="header">
            <div class="header-content">
                <?php if (file_exists('../assets/img/logo.png')): ?>
                    <div class="header-logo">
                        <img src="../assets/img/logo.png" alt="Logo">
                    </div>
                <?php endif; ?>
                <h3>Pengadilan Agama Sendawar</h3>
            </div>
        </div>
        
        <div class="greeting">
            <h4><i class="fas fa-user me-2"></i>Halo, <?= htmlspecialchars($_SESSION['nama']) ?>!</h4>
        </div>
        
        <div class="table-container mt-4">
            <div class="table-header">
                <h5>Riwayat Pengajuan Cuti</h5>
                <a href="ajukan_cuti.php" class="btn btn-submit btn-sm">
                    <i class="fas fa-plus-circle me-1"></i> Ajukan Cuti
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Jenis Cuti</th>
                            <th>Tanggal</th>
                            <th>Lama</th>
                            <th>Alasan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($cuti) > 0): ?>
                            <?php $no = 1; while ($c = mysqli_fetch_assoc($cuti)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($c['jenis_cuti']) ?></td>
                                    <td>
                                        <?php
                                        $start_date = strtotime($c['tanggal_mulai']) ? date('d-m-Y', strtotime($c['tanggal_mulai'])) : 'Invalid Date';
                                        $end_date = strtotime($c['tanggal_selesai']) ? date('d-m-Y', strtotime($c['tanggal_selesai'])) : 'Invalid Date';
                                        echo $start_date . ' s/d<br>' . $end_date;
                                        ?>
                                    </td>
                                    <td><?= is_numeric($c['lama']) ? $c['lama'] . ' hari' : 'Invalid' ?></td>
                                    <td><?= htmlspecialchars($c['alasan'] ?? '') ?></td>
                                    <td>
                                        <span class="badge badge-status 
                                            <?= $c['status'] == 'Menunggu' ? 'status-menunggu' : 
                                               ($c['status'] == 'Disetujui' ? 'status-disetujui' : 'status-ditolak') ?>">
                                            <?= htmlspecialchars($c['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($c['status'] == 'Disetujui'): ?>
                                            <a href="../surat/download_surat_.php?id=<?= $c['id'] ?>" class="btn btn-cetak" target="_blank">>
                                                 <i class="fas fa-print"></i> Cetak
                                            </a>
                                        <?php elseif ($c['status'] == 'Menunggu'): ?>
                                            <button class="btn btn-action menunggu" disabled>
                                                <i class="fas fa-clock me-1"></i> Menunggu
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-action ditolak" disabled>
                                                <i class="fas fa-times-circle me-1"></i> Ditolak
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x mb-2"></i>
                                    <p class="mb-0">Belum ada riwayat pengajuan cuti</p>
                                    <a href="ajukan_cuti.php" class="btn btn-submit mt-2">
                                        Ajukan Cuti Pertama Anda
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Catatan:</strong>
                <ul class="mb-0 mt-2">
                    <li>Status "Menunggu" berarti pengajuan Anda sedang diproses oleh pimpinan</li>
                    <li>Status "Disetujui" berarti pengajuan Anda telah disetujui dan bisa dicetak</li>
                    <li>Status "Ditolak" berarti pengajuan Anda ditolak dengan alasan tertentu</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.getElementById('menuToggle');
            const overlay = document.getElementById('overlay');
            const mainContent = document.getElementById('mainContent');
            
            // Pastikan elemen ada
            if (!sidebar || !menuToggle) return;
            
            function openSidebar() {
                sidebar.classList.add('show');
                mainContent.classList.add('shifted');
                overlay.style.display = 'block';
            }
            
            function closeSidebar() {
                sidebar.classList.remove('show');
                mainContent.classList.remove('shifted');
                overlay.style.display = 'none';
            }
            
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
            
            document.addEventListener('click', function(e) {
                if (window.innerWidth < 992 && sidebar.classList.contains('show')) {
                    if (!sidebar.contains(e.target) && e.target !== menuToggle) {
                        closeSidebar();
                    }
                }
            });
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>