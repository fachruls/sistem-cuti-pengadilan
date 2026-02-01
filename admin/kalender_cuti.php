<?php
include "../config/database.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Get current month and year
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : date('m');
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');

// Get all cuti for the current month
$first_day = date('Y-m-d', strtotime("$tahun-$bulan-01"));
$last_day = date('Y-m-d', strtotime("last day of $tahun-$bulan"));

$cuti_bulan = mysqli_query($conn, "SELECT c.*, u.nama AS nama_pegawai, u.nip, u.jabatan, u.golongan
    FROM cuti c
    JOIN users u ON c.user_id = u.id
    WHERE (
        (c.tanggal_mulai BETWEEN '$first_day' AND '$last_day') OR
        (c.tanggal_selesai BETWEEN '$first_day' AND '$last_day') OR
        (c.tanggal_mulai <= '$first_day' AND c.tanggal_selesai >= '$last_day')
    )
    ORDER BY c.tanggal_mulai ASC");

// Get all holidays
$hari_libur = mysqli_query($conn, "SELECT * FROM hari_libur WHERE MONTH(tanggal) = $bulan AND YEAR(tanggal) = $tahun ORDER BY tanggal ASC");

// Get days in month
$days_in_month = date('t', strtotime("$tahun-$bulan-01"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Kalender Cuti - Pengadilan Agama Sendawar</title>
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

        .calendar-container {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            margin: 20px 0;
        }

        .calendar-header {
            background: var(--primary-color);
            color: white;
            padding: 15px;
            text-align: center;
            position: relative;
        }

        .calendar-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 100%;
            display: flex;
            justify-content: space-between;
            padding: 0 15px;
        }

        .calendar-nav button {
            background: rgba(255,255,255,0.2);
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            color: white;
            cursor: pointer;
            transition: background 0.3s;
        }

        .calendar-nav button:hover {
            background: rgba(255,255,255,0.4);
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: #e9ecef;
        }

        .calendar-day-header {
            background: #f8f9fa;
            padding: 10px 0;
            text-align: center;
            font-weight: bold;
            color: #495057;
        }

        .calendar-day {
            background: white;
            min-height: 100px;
            padding: 5px;
            position: relative;
            border-bottom: 1px solid #e9ecef;
            border-right: 1px solid #e9ecef;
        }

        .calendar-day:last-child {
            border-right: none;
        }

        .calendar-day-number {
            position: absolute;
            top: 5px;
            right: 5px;
            font-weight: bold;
            color: #495057;
        }

        .calendar-day.weekend {
            background: #f8f9fa;
        }

        .calendar-day.today {
            background: #e3f2fd;
            border: 1px solid #2196f3;
        }

        .calendar-day.holiday {
            background: #fff8e1;
        }

        .cuti-item {
            display: block;
            padding: 2px 5px;
            margin-bottom: 2px;
            border-radius: 3px;
            font-size: 0.85rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: pointer;
        }

        .cuti-menunggu {
            background: #fff3cd;
            border-left: 3px solid #ffc107;
        }

        .cuti-disetujui {
            background: #d4edda;
            border-left: 3px solid #28a745;
        }

        .cuti-ditolak {
            background: #f8d7da;
            border-left: 3px solid #dc3545;
        }

        .holiday-marker {
            position: absolute;
            bottom: 3px;
            left: 5px;
            font-size: 0.7rem;
            color: #e74c3c;
            font-weight: bold;
        }

        .modal-content {
            border-radius: var(--border-radius);
        }

        .cuti-detail {
            font-size: 0.9rem;
        }

        .cuti-detail .badge {
            font-size: 0.8rem;
            padding: 3px 6px;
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
            
            .calendar-day {
                min-height: 80px;
                font-size: 0.9rem;
            }
            
            .cuti-item {
                font-size: 0.8rem;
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
                <a class="nav-link active" href="kalender_cuti.php">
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
        
        <div class="calendar-container">
            <div class="calendar-header">
                <div class="calendar-nav">
                    <a href="?bulan=<?= $bulan == 1 ? 12 : $bulan - 1 ?>&tahun=<?= $bulan == 1 ? $tahun - 1 : $tahun ?>" class="btn">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <h5 class="mb-0"><?= date('F Y', strtotime("$tahun-$bulan-01")) ?></h5>
                    <a href="?bulan=<?= $bulan == 12 ? 1 : $bulan + 1 ?>&tahun=<?= $bulan == 12 ? $tahun + 1 : $tahun ?>" class="btn">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="calendar-grid">
                <!-- Day headers -->
                <div class="calendar-day-header">Senin</div>
                <div class="calendar-day-header">Selasa</div>
                <div class="calendar-day-header">Rabu</div>
                <div class="calendar-day-header">Kamis</div>
                <div class="calendar-day-header">Jumat</div>
                <div class="calendar-day-header">Sabtu</div>
                <div class="calendar-day-header">Minggu</div>
                
                <?php
                // Get the day of the week for the first day of the month (1 = Monday, 7 = Sunday)
                $first_day_week = date('N', strtotime("$tahun-$bulan-01"));
                
                // Add empty cells for days before the first day of the month
                for ($i = 1; $i < $first_day_week; $i++) {
                    echo '<div class="calendar-day"></div>';
                }
                
                // Add days of the month
                $today = date('Y-m-d');
                $libur_dates = [];
                
                // Store holiday dates for quick lookup
                while ($libur = mysqli_fetch_assoc($hari_libur)) {
                    $libur_dates[$libur['tanggal']] = $libur['keterangan'];
                }
                
                // Reset pointer for cuti_bulan
                mysqli_data_seek($cuti_bulan, 0);
                
                for ($day = 1; $day <= $days_in_month; $day++) {
                    $date = date('Y-m-d', strtotime("$tahun-$bulan-$day"));
                    $day_of_week = date('N', strtotime($date));
                    
                    $classes = ['calendar-day'];
                    if ($day_of_week == 6 || $day_of_week == 7) { // Saturday or Sunday
                        $classes[] = 'weekend';
                    }
                    if ($date == $today) {
                        $classes[] = 'today';
                    }
                    if (isset($libur_dates[$date])) {
                        $classes[] = 'holiday';
                    }
                    
                    echo '<div class="' . implode(' ', $classes) . '">';
                    echo '<div class="calendar-day-number">' . $day . '</div>';
                    
                    // Show holiday marker
                    if (isset($libur_dates[$date])) {
                        echo '<div class="holiday-marker"><i class="fas fa-star"></i></div>';
                    }
                    
                    // Show cuti items for this date
                    mysqli_data_seek($cuti_bulan, 0);
                    $has_cuti = false;
                    
                    while ($cuti = mysqli_fetch_assoc($cuti_bulan)) {
                        // Check if this cuti falls on the current date
                        $mulai = strtotime($cuti['tanggal_mulai']);
                        $selesai = strtotime($cuti['tanggal_selesai']);
                        $current = strtotime($date);
                        
                        if ($current >= $mulai && $current <= $selesai) {
                            $has_cuti = true;
                            $status_class = $cuti['status'] == 'Menunggu' ? 'cuti-menunggu' : 
                                          ($cuti['status'] == 'Disetujui' ? 'cuti-disetujui' : 'cuti-ditolak');
                            $status_icon = $cuti['status'] == 'Menunggu' ? '<i class="fas fa-clock me-1"></i>' : 
                                         ($cuti['status'] == 'Disetujui' ? '<i class="fas fa-check me-1"></i>' : '<i class="fas fa-times me-1"></i>');
                            
                            echo '<span class="cuti-item ' . $status_class . '" data-bs-toggle="modal" data-bs-target="#detailModal" ';
                            echo 'data-nama="' . htmlspecialchars($cuti['nama_pegawai']) . '" ';
                            echo 'data-nip="' . htmlspecialchars($cuti['nip']) . '" ';
                            echo 'data-jabatan="' . htmlspecialchars($cuti['jabatan']) . '" ';
                            echo 'data-golongan="' . htmlspecialchars($cuti['golongan']) . '" ';
                            echo 'data-jenis="' . htmlspecialchars($cuti['jenis_cuti']) . '" ';
                            echo 'data-tanggal="' . date('d-m-Y', strtotime($cuti['tanggal_mulai'])) . ' s/d ' . date('d-m-Y', strtotime($cuti['tanggal_selesai'])) . '" ';
                            echo 'data-lama="' . $cuti['lama'] . ' hari" ';
                            echo 'data-status="' . $cuti['status'] . '" ';
                            echo 'data-alasan="' . htmlspecialchars($cuti['alasan']) . '">';
                            echo $status_icon . htmlspecialchars($cuti['nama_pegawai']);
                            echo '</span>';
                        }
                    }
                    
                    // Show empty state if no cuti
                    if (!$has_cuti) {
                        echo '<div class="text-center text-muted mt-2">-</div>';
                    }
                    
                    echo '</div>';
                }
                ?>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Keterangan</h5>
                <a href="data_pegawai.php" class="btn btn-submit btn-sm">Kelola Pegawai</a>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-warning me-2" style="width: 20px; height: 20px; border-radius: 3px;"></div>
                        <span>Menunggu Persetujuan</span>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-success me-2" style="width: 20px; height: 20px; border-radius: 3px;"></div>
                        <span>Disetujui</span>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-danger me-2" style="width: 20px; height: 20px; border-radius: 3px;"></div>
                        <span>Ditolak</span>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-dark me-2" style="width: 20px; height: 20px; border-radius: 3px;"></div>
                        <span>Akhir Pekan</span>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-warning me-2" style="width: 20px; height: 20px; border-radius: 3px;"></div>
                        <span><i class="fas fa-star me-1"></i>Hari Libur</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Modal -->
        <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detail Pengajuan Cuti</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="cuti-detail">
                            <div class="mb-3">
                                <label class="form-label mb-1">Nama Pegawai:</label>
                                <div class="fw-bold" id="modal-nama">-</div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label mb-1">NIP:</label>
                                    <div id="modal-nip">-</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label mb-1">Golongan:</label>
                                    <div id="modal-golongan">-</div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label mb-1">Jabatan:</label>
                                <div id="modal-jabatan">-</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label mb-1">Jenis Cuti:</label>
                                <div class="fw-bold" id="modal-jenis">-</div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label mb-1">Tanggal:</label>
                                    <div id="modal-tanggal">-</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label mb-1">Lama:</label>
                                    <div id="modal-lama">-</div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label mb-1">Status:</label>
                                <div class="fw-bold" id="modal-status">-</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label mb-1">Alasan Cuti:</label>
                                <div id="modal-alasan">-</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-primary">Setujui</button>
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
                
                // Modal functionality
                const detailModal = document.getElementById('detailModal');
                if (detailModal) {
                    detailModal.addEventListener('show.bs.modal', function(event) {
                        const button = event.relatedTarget;
                        const nama = button.getAttribute('data-nama');
                        const nip = button.getAttribute('data-nip');
                        const jabatan = button.getAttribute('data-jabatan');
                        const golongan = button.getAttribute('data-golongan');
                        const jenis = button.getAttribute('data-jenis');
                        const tanggal = button.getAttribute('data-tanggal');
                        const lama = button.getAttribute('data-lama');
                        const status = button.getAttribute('data-status');
                        const alasan = button.getAttribute('data-alasan');
                        
                        document.getElementById('modal-nama').textContent = nama;
                        document.getElementById('modal-nip').textContent = nip;
                        document.getElementById('modal-jabatan').textContent = jabatan;
                        document.getElementById('modal-golongan').textContent = golongan;
                        document.getElementById('modal-jenis').textContent = jenis;
                        document.getElementById('modal-tanggal').textContent = tanggal;
                        document.getElementById('modal-lama').textContent = lama;
                        document.getElementById('modal-status').textContent = status;
                        document.getElementById('modal-alasan').textContent = alasan;
                    });
                }
            });
        </script>
        
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </div>
</body>
</html>