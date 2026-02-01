<?php
include "../config/database.php";
include "../config/audit_trail.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Default filters
$filters = [
    'tanggal_awal' => date('Y-m-01'), // Awal bulan ini
    'tanggal_akhir' => date('Y-m-d'), // Hari ini
    'user_id' => '',
    'action' => ''
];

// Terapkan filter dari form
if (isset($_POST['filter'])) {
    $filters['tanggal_awal'] = $_POST['tanggal_awal'] ?? date('Y-m-01');
    $filters['tanggal_akhir'] = $_POST['tanggal_akhir'] ?? date('Y-m-d');
    $filters['user_id'] = $_POST['user_id'] ?? '';
    $filters['action'] = $_POST['action'] ?? '';
}

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Ambil data logs
$logs = get_audit_logs($filters, $limit, $offset);
$total_logs = get_total_logs($filters);
$total_pages = ceil($total_logs / $limit);

// Ambil daftar pegawai untuk filter
$users = mysqli_query($conn, "SELECT id, nama, role FROM users ORDER BY role DESC, nama ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Audit Trail - Pengadilan Agama Sendawar</title>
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
            position: sticky;
            top: 0;
        }
        .table th, .table td {
            vertical-align: middle;
            padding: 12px 15px;
            white-space: nowrap;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(15, 107, 61, 0.05);
        }

        .filter-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: var(--card-shadow);
        }

        .role-admin { 
            background: #e7f3ff; 
            color: #0d6efd; 
            font-weight: 500; 
        }
        .role-pimpinan { 
            background: #d4edda; 
            color: #1e7e34; 
            font-weight: 500; 
        }
        .role-pegawai { 
            background: #f8d7da; 
            color: #721c24; 
            font-weight: 500; 
        }

        .btn-export {
            background: #6f42c1;
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 8px;
            transition: background 0.3s;
            color: white;
        }
        .btn-export:hover {
            background: #5a339e;
        }

        .export-buttons {
            display: flex;
            gap: 10px;
            margin: 15px 0;
        }

        .pagination .page-item.active .page-link {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .log-detail {
            font-size: 0.9rem;
            color: #6c757d;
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
            
            .table-responsive {
                font-size: 0.85rem;
            }
            
            .table td, .table th {
                padding: 8px 10px;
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
                <a class="nav-link" href="data_pegawai.php">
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
            <li class="nav-item">
                <a class="nav-link" href="hari_libur.php">
                    <i class="fas fa-calendar-day"></i>
                    <span class="link-text">Hari Libur Nasional</span>
                </a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="audit_trail.php">
                    <i class="fas fa-history"></i>
                    <span class="link-text">Audit Trail</span>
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
        
        <div class="filter-section">
            <h5 class="mb-4"><i class="fas fa-filter me-2"></i>Filter Log Aktivitas</h5>
            
            <form method="POST" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Tanggal Awal:</label>
                    <input type="date" class="form-control" name="tanggal_awal" value="<?= htmlspecialchars($filters['tanggal_awal']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Akhir:</label>
                    <input type="date" class="form-control" name="tanggal_akhir" value="<?= htmlspecialchars($filters['tanggal_akhir']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Pengguna:</label>
                    <select class="form-select" name="user_id">
                        <option value="">-- Semua Pengguna --</option>
                        <?php while ($u = mysqli_fetch_assoc($users)): ?>
                            <option value="<?= $u['id'] ?>" <?= $filters['user_id'] == $u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nama']) ?> (<?= ucfirst($u['role']) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jenis Aktivitas:</label>
                    <select class="form-select" name="action">
                        <option value="">-- Semua Aktivitas --</option>
                        <option value="LOGIN" <?= $filters['action'] == 'LOGIN' ? 'selected' : '' ?>>Login</option>
                        <option value="PENGAJUAN_CUTI" <?= $filters['action'] == 'PENGAJUAN_CUTI' ? 'selected' : '' ?>>Pengajuan Cuti</option>
                        <option value="PERSETUJUAN_CUTI" <?= $filters['action'] == 'PERSETUJUAN_CUTI' ? 'selected' : '' ?>>Persetujuan Cuti</option>
                        <option value="PENOLAKAN_CUTI" <?= $filters['action'] == 'PENOLAKAN_CUTI' ? 'selected' : '' ?>>Penolakan Cuti</option>
                        <option value="EDIT_PEGAWAI" <?= $filters['action'] == 'EDIT_PEGAWAI' ? 'selected' : '' ?>>Edit Pegawai</option>
                        <option value="HAPUS_PEGAWAI" <?= $filters['action'] == 'HAPUS_PEGAWAI' ? 'selected' : '' ?>>Hapus Pegawai</option>
                        <option value="TAMBAH_PEGAWAI" <?= $filters['action'] == 'TAMBAH_PEGAWAI' ? 'selected' : '' ?>>Tambah Pegawai</option>
                        <option value="UBAH_PASSWORD" <?= $filters['action'] == 'UBAH_PASSWORD' ? 'selected' : '' ?>>Ubah Password</option>
                        <option value="PRINT_SURAT" <?= $filters['action'] == 'PRINT_SURAT' ? 'selected' : '' ?>>Cetak Surat</option>
                        <option value="DOWNLOAD_PDF" <?= $filters['action'] == 'DOWNLOAD_PDF' ? 'selected' : '' ?>>Download PDF</option>
                    </select>
                </div>
                <div class="col-md-12">
                    <button type="submit" name="filter" class="btn btn-primary">
                        <i class="fas fa-search me-1"></i> Terapkan Filter
                    </button>
                    <a href="audit_trail.php" class="btn btn-outline-secondary ms-2">
                        <i class="fas fa-undo me-1"></i> Reset Filter
                    </a>
                </div>
            </form>
        </div>
        
        <div class="export-buttons">
            <form method="POST" class="d-inline">
                <input type="hidden" name="tanggal_awal" value="<?= htmlspecialchars($filters['tanggal_awal']) ?>">
                <input type="hidden" name="tanggal_akhir" value="<?= htmlspecialchars($filters['tanggal_akhir']) ?>">
                <input type="hidden" name="user_id" value="<?= htmlspecialchars($filters['user_id']) ?>">
                <input type="hidden" name="action" value="<?= htmlspecialchars($filters['action']) ?>">
                <input type="hidden" name="export_csv" value="1">
                <button type="submit" class="btn btn-export">
                    <i class="fas fa-file-csv me-1"></i> Export CSV
                </button>
            </form>
            <form method="POST" class="d-inline">
                <input type="hidden" name="tanggal_awal" value="<?= htmlspecialchars($filters['tanggal_awal']) ?>">
                <input type="hidden" name="tanggal_akhir" value="<?= htmlspecialchars($filters['tanggal_akhir']) ?>">
                <input type="hidden" name="user_id" value="<?= htmlspecialchars($filters['user_id']) ?>">
                <input type="hidden" name="action" value="<?= htmlspecialchars($filters['action']) ?>">
                <input type="hidden" name="export_pdf" value="1">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-file-pdf me-1"></i> Export PDF
                </button>
            </form>
        </div>
        
        <div class="table-container mt-4">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                <h5 class="mb-0">Log Aktivitas Sistem</h5>
                <span class="badge bg-info"><?= $total_logs ?> Total Log</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tanggal & Waktu</th>
                            <th>Nama Pengguna</th>
                            <th>NIP</th>
                            <th>Role</th>
                            <th>Aktivitas</th>
                            <th>Deskripsi</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($logs) > 0): ?>
                            <?php $no = ($page - 1) * $limit + 1; while ($log = mysqli_fetch_assoc($logs)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= date('d-m-Y H:i:s', strtotime($log['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($log['username']) ?></td>
                                    <td><?= $log['nip'] ? htmlspecialchars($log['nip']) : '-' ?></td>
                                    <td>
                                        <span class="badge <?= $log['role'] == 'admin' ? 'role-admin' : ($log['role'] == 'pimpinan' ? 'role-pimpinan' : 'role-pegawai') ?>">
                                            <?= ucfirst($log['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">
                                            <?= str_replace('_', ' ', ucfirst(strtolower($log['action']))) ?>
                                        </span>
                                    </td>
                                    <td class="log-detail">
                                        <?= htmlspecialchars(substr($log['description'], 0, 100)) ?>
                                        <?= strlen($log['description']) > 100 ? '...' : '' ?>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($log['ip_address']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x mb-2"></i>
                                    <p class="mb-0">Tidak ada log aktivitas yang ditemukan</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="px-3 py-3 border-top d-flex justify-content-between align-items-center">
                <p class="mb-0">Menampilkan <?= min(($page - 1) * $limit + 1, $total_logs) ?>-<?= min($page * $limit, $total_logs) ?> dari <?= $total_logs ?> log</p>
                <nav>
                    <ul class="pagination mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page - 1 ?>" tabindex="-1" aria-disabled="true">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($page + 2, $total_pages); $i++): ?>
                            <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page + 1 ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Catatan Penting:</strong>
                <ul class="mb-0 mt-2">
                    <li>Log aktivitas disimpan selama 2 tahun sesuai ketentuan arsip</li>
                    <li>Data log tidak dapat diubah atau dihapus untuk kepentingan audit</li>
                    <li>Ekspor CSV/PDF berisi data log sesuai filter yang dipilih</li>
                    <li>Log aktivitas ini dapat digunakan sebagai bukti audit eksternal</li>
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

<?php
// Export CSV jika tombol export ditekan
if (isset($_POST['export_csv'])) {
    export_logs_to_csv($filters);
    exit;
}

// Export PDF jika tombol export ditekan (versi sederhana)
if (isset($_POST['export_pdf'])) {
    // Ini contoh sederhana, untuk implementasi penuh gunakan dompdf
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="audit_trail_' . date('Ymd_His') . '.pdf"');
    
    echo "<h1 style='color: #0f6b3d; text-align: center;'>AUDIT TRAIL SISTEM CUTI</h1>";
    echo "<h2 style='text-align: center;'>PENGADILAN AGAMA SENDAWAR</h2>";
    echo "<p style='text-align: center;'>Periode: " . date('d-m-Y', strtotime($filters['tanggal_awal'])) . " s/d " . date('d-m-Y', strtotime($filters['tanggal_akhir'])) . "</p>";
    echo "<hr>";
    
    $logs = get_audit_logs($filters, 1000, 0);
    echo "<table border='1' style='width: 100%; border-collapse: collapse;'>";
    echo "<tr><th>No</th><th>Tanggal</th><th>Pengguna</th><th>Aktivitas</th><th>Deskripsi</th></tr>";
    
    $no = 1;
    while ($log = mysqli_fetch_assoc($logs)) {
        echo "<tr>";
        echo "<td>" . $no++ . "</td>";
        echo "<td>" . date('d-m-Y H:i:s', strtotime($log['created_at'])) . "</td>";
        echo "<td>" . htmlspecialchars($log['username']) . "</td>";
        echo "<td>" . htmlspecialchars($log['action']) . "</td>";
        echo "<td>" . htmlspecialchars(substr($log['description'], 0, 50)) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    echo "<p style='text-align: center; margin-top: 30px;'>Dibuat pada: " . date('d-m-Y H:i:s') . "</p>";
    echo "<p style='text-align: center;'>Sistem Cuti Pengadilan Agama Sendawar</p>";
    
    exit;
}
?>