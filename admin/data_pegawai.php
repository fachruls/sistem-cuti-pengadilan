<?php
include "../config/database.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$search = $_GET['cari'] ?? '';
if ($search) {
    $pegawai = mysqli_query($conn, "
        SELECT * FROM users 
        WHERE role IN ('pegawai', 'pimpinan')
          AND (nip LIKE '%$search%' OR nama LIKE '%$search%')
        ORDER BY role DESC, nama ASC
    ");
} else {
    $pegawai = mysqli_query($conn, "SELECT * FROM users WHERE role IN ('pegawai', 'pimpinan') ORDER BY role DESC, nama ASC");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Data Pegawai - Pengadilan Agama Sendawar</title>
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

        .card {
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 20px;
            margin-bottom: 20px;
        }

        .table-container {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            margin: 20px 0;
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

        .badge-role { 
            font-size: 0.85em; 
            padding: 4px 8px; 
            border-radius: 12px; 
        }
        .role-pegawai { 
            background: #e9ecef; 
            color: #495057; 
        }
        .role-pimpinan { 
            background: #28a745; 
            color: white; 
        }

        .btn-submit {
            background: var(--primary-color);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 8px;
            transition: background 0.3s;
            color: white;
        }
        .btn-submit:hover {
            background: #0a4d2a;
        }

        .btn-edit {
            background: #ffc107;
            color: #212529;
            border: none;
            padding: 5px 10px;
            font-weight: 500;
            border-radius: 4px;
            transition: background 0.3s;
        }
        .btn-edit:hover {
            background: #e0a800;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            font-weight: 500;
            border-radius: 4px;
            transition: background 0.3s;
        }
        .btn-delete:hover {
            background: #c82333;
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
                <a class="nav-link active" href="data_pegawai.php">
                    <i class="fas fa-users"></i>
                    <span class="link-text">Data Pegawai</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="tambah_pegawai.php">
                    <i class="fas fa-user-plus"></i>
                    <span class="link-text">Tambah Pegawai</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="kalender_cuti.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="link-text">Kalender Cuti</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="jenis_cuti.php">
                    <i class="fas fa-list-alt"></i>
                    <span class="link-text">Jenis Cuti</span>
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
        
        <div class="greeting mt-3 mb-4">
            <h4><i class="fas fa-user me-2"></i>Halo, <?= htmlspecialchars($_SESSION['nama']) ?>!</h4>
        </div>
        
        <?php if (isset($_GET['hapus'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Data pengguna berhasil dihapus!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="table-container mt-4">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                <h5 class="mb-0">Daftar Pegawai & Pimpinan</h5>
                <a href="tambah_pegawai.php" class="btn btn-submit btn-sm">+ Tambah Pengguna</a>
            </div>
            <div class="p-3">
                <form method="GET" class="mb-3">
                    <div class="input-group">
                        <input type="text" name="cari" class="form-control" placeholder="Cari NIP atau Nama..." value="<?= htmlspecialchars($_GET['cari'] ?? '') ?>">
                        <button class="btn btn-outline-secondary" type="submit">Cari</button>
                        <?php if (isset($_GET['cari'])): ?>
                            <a href="data_pegawai.php" class="btn btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>NIP</th>
                            <th>NAMA</th>
                            <th>JABATAN</th>
                            <th>ROLE</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($p = mysqli_fetch_assoc($pegawai)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($p['nip']) ?></td>
                            <td><?= htmlspecialchars($p['nama']) ?></td>
                            <td><?= htmlspecialchars($p['jabatan'] ?? 'Belum diisi') ?></td>
                            <td>
                                <?php if ($p['role'] == 'pimpinan'): ?>
                                    <span class="badge-role role-pimpinan">Pimpinan</span>
                                <?php else: ?>
                                    <span class="badge-role role-pegawai">Pegawai</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="edit_pegawai.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-edit">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </a>
                                <a href="hapus_pegawai.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Yakin ingin menghapus pengguna <?= htmlspecialchars($p['nama']) ?>?')">
                                    <i class="fas fa-trash me-1"></i>Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (mysqli_num_rows($pegawai) == 0): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-2x mb-2"></i>
                    <p class="mb-0">Tidak ada data pengguna ditemukan.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card mt-4">
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Petunjuk Pengelolaan Data Pegawai:</strong>
                <ul class="mb-0 mt-2">
                    <li>Klik tombol "+ Tambah Pengguna" untuk menambahkan pegawai atau pimpinan baru</li>
                    <li>Gunakan kolom pencarian untuk mencari pegawai berdasarkan NIP atau nama</li>
                    <li>Data pegawai yang sudah terdaftar dapat di-edit atau dihapus jika diperlukan</li>
                </ul>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const sidebar = document.getElementById('sidebar');
                const menuToggle = document.getElementById('menuToggle');
                const overlay = document.getElementById('overlay');
                const mainContent = document.getElementById('mainContent');
                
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
    </div>
</body>
</html>