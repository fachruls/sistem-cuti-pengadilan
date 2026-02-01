<?php
session_start();
include "../config/database.php";
include "../config/audit_trail.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pimpinan') {
    header("Location: ../auth/login.php");
    exit;
}

$error = $success = '';

// Ambil hanya pengajuan cuti yang statusnya "Menunggu"
$cuti_menunggu = mysqli_query($conn, "SELECT c.*, u.nama AS nama_pegawai, u.nip, u.jabatan, u.email 
    FROM cuti c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.status = 'Menunggu' 
    ORDER BY c.tanggal_usulan ASC");

$jumlah_menunggu = mysqli_num_rows($cuti_menunggu);

// Proses persetujuan/ditolak
if (isset($_POST['aksi'])) {
    $cuti_id = intval($_POST['cuti_id']);
    $aksi = $_POST['aksi'];
    $pimpinan_nama = $_SESSION['nama'];
    
    // Ambil data cuti untuk notifikasi
    $cuti_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT c.*, u.nama AS nama_pegawai, u.email, u.nip, u.jabatan 
        FROM cuti c 
        JOIN users u ON c.user_id = u.id 
        WHERE c.id = $cuti_id"));
    
    if ($aksi == 'setuju') {
        // PERBAIKAN: Gunakan NOW() di dalam query SQL, bukan sebagai fungsi PHP
        $query = "UPDATE cuti SET status='Disetujui', disetujui_oleh='$pimpinan_nama', waktu_disetujui=NOW() WHERE id=$cuti_id";
        $pesan = "Pengajuan cuti berhasil disetujui.";
        
        // === CATAT LOG AKTIVITAS ===
        log_aktivitas($_SESSION['user_id'], 'PERSETUJUAN_CUTI', 
            "Menyetujui cuti $cuti_data[nama_pegawai] (ID: $cuti_id, NIP: $cuti_data[nip]) - $cuti_data[alasan]");
        
        // === NOTIFIKASI EMAIL KE PEGAWAI (DISETUJUI) ===
        if (!empty($cuti_data['email'])) {
            require_once "../config/mailer.php";
            
            $detail = [
                'nama_pegawai' => $cuti_data['nama_pegawai'],
                'nip' => $cuti_data['nip'],
                'jabatan' => $cuti_data['jabatan'],
                'jenis_cuti' => $cuti_data['jenis_cuti'],
                'tanggal' => date('d-m-Y', strtotime($cuti_data['tanggal_mulai'])) . ' s/d ' . date('d-m-Y', strtotime($cuti_data['tanggal_selesai'])),
                'lama' => $cuti_data['lama'] . ' hari',
                'status' => 'Disetujui',
                'disetujui_oleh' => $pimpinan_nama,
                'waktu_disetujui' => date('d-m-Y H:i', strtotime(date('Y-m-d H:i:s')))
            ];
            
            $subject = "[PA SENDAWAR] Cuti Anda Disetujui - " . $cuti_data['nama_pegawai'];
            $body = template_notifikasi(
                "Pengajuan Cuti Disetujui",
                "Yth. Bapak/Ibu " . $cuti_data['nama_pegawai'] . ",<br><br>Alhamdulillah, pengajuan cuti Anda telah <span class='status-disetujui'>Disetujui</span> oleh Bapak/Ibu Pimpinan. Silakan login ke sistem untuk mencetak surat cuti.",
                $cuti_data['nama_pegawai'],
                $detail
            );
            
            kirim_email($cuti_data['email'], $cuti_data['nama_pegawai'], $subject, $body);
        }
    } elseif ($aksi == 'tolak') {
        $alasan_penolakan = mysqli_real_escape_string($conn, $_POST['alasan_penolakan']);
        $query = "UPDATE cuti SET status='Ditolak', alasan='$alasan_penolakan' WHERE id=$cuti_id";
        $pesan = "Pengajuan cuti berhasil ditolak.";
        
        // === CATAT LOG AKTIVITAS ===
        log_aktivitas($_SESSION['user_id'], 'PENOLAKAN_CUTI', 
            "Menolak cuti $cuti_data[nama_pegawai] (ID: $cuti_id, NIP: $cuti_data[nip]) - Alasan: $alasan_penolakan");
        
        // === NOTIFIKASI EMAIL KE PEGAWAI (DITOLAK) ===
        if (!empty($cuti_data['email'])) {
            require_once "../config/mailer.php";
            
            $detail = [
                'nama_pegawai' => $cuti_data['nama_pegawai'],
                'nip' => $cuti_data['nip'],
                'jabatan' => $cuti_data['jabatan'],
                'jenis_cuti' => $cuti_data['jenis_cuti'],
                'tanggal' => date('d-m-Y', strtotime($cuti_data['tanggal_mulai'])) . ' s/d ' . date('d-m-Y', strtotime($cuti_data['tanggal_selesai'])),
                'lama' => $cuti_data['lama'] . ' hari',
                'alasan' => $alasan_penolakan,
                'status' => 'Ditolak'
            ];
            
            $subject = "[PA SENDAWAR] Cuti Anda Ditolak - " . $cuti_data['nama_pegawai'];
            $body = template_notifikasi(
                "Pengajuan Cuti Ditolak",
                "Yth. Bapak/Ibu " . $cuti_data['nama_pegawai'] . ",<br><br>Mohon maaf, pengajuan cuti Anda telah <span class='status-ditolak'>Ditolak</span> oleh Bapak/Ibu Pimpinan dengan alasan:",
                $cuti_data['nama_pegawai'],
                $detail
            );
            
            kirim_email($cuti_data['email'], $cuti_data['nama_pegawai'], $subject, $body);
        }
    }
    
    if (mysqli_query($conn, $query)) {
        $success = $pesan;
        // Refresh data setelah update
        $cuti_menunggu = mysqli_query($conn, "SELECT c.*, u.nama AS nama_pegawai, u.nip, u.jabatan 
            FROM cuti c 
            JOIN users u ON c.user_id = u.id 
            WHERE c.status = 'Menunggu' 
            ORDER BY c.tanggal_usulan ASC");
        $jumlah_menunggu = mysqli_num_rows($cuti_menunggu);
    } else {
        $error = "Terjadi kesalahan: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Persetujuan Cuti - Pengadilan Agama Sendawar</title>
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

        .btn-setuju {
            background: #28a745;
            border: none;
            color: white;
        }
        .btn-setuju:hover {
            background: #218838;
        }

        .btn-tolak {
            background: #dc3545;
            border: none;
            color: white;
        }
        .btn-tolak:hover {
            background: #c82333;
        }

        .modal-content {
            border-radius: var(--border-radius);
        }

        .status-disetujui {
            color: #28a745;
            font-weight: bold;
        }
        .status-ditolak {
            color: #dc3545;
            font-weight: bold;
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
        
        .badge-count {
            position: absolute;
            top: 5px;
            right: 5px;
            background: #ff9800;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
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
                <a class="nav-link active" href="persetujuan.php">
                    <i class="fas fa-check-circle"></i>
                    <span class="link-text">Persetujuan Cuti</span>
                    <?php if ($jumlah_menunggu > 0): ?>
                        <span class="badge-count"><?= $jumlah_menunggu ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="kalender_cuti.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="link-text">Kalender Cuti</span>
                </a>
            </li>
            <li class="nav-item">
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
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="table-container mt-4">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                <h5 class="mb-0">Pengajuan Cuti Menunggu Persetujuan</h5>
                <span class="badge bg-warning"><?= $jumlah_menunggu ?> Pengajuan</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Pegawai</th>
                            <th>NIP</th>
                            <th>Jabatan</th>
                            <th>Jenis Cuti</th>
                            <th>Tanggal</th>
                            <th>Lama</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($jumlah_menunggu > 0): ?>
                            <?php $no = 1; while ($c = mysqli_fetch_assoc($cuti_menunggu)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($c['nama_pegawai']) ?></td>
                                    <td><?= htmlspecialchars($c['nip']) ?></td>
                                    <td><?= htmlspecialchars($c['jabatan']) ?></td>
                                    <td><?= htmlspecialchars($c['jenis_cuti']) ?></td>
                                    <td><?= date('d-m-Y', strtotime($c['tanggal_mulai'])) ?> s/d<br><?= date('d-m-Y', strtotime($c['tanggal_selesai'])) ?></td>
                                    <td><?= $c['lama'] ?> hari</td>
                                    <td>
                                        <button class="btn btn-sm btn-setuju me-1" data-bs-toggle="modal" data-bs-target="#modalSetuju<?= $c['id'] ?>">
                                            <i class="fas fa-check"></i> Setuju
                                        </button>
                                        <button class="btn btn-sm btn-tolak" data-bs-toggle="modal" data-bs-target="#modalTolak<?= $c['id'] ?>">
                                            <i class="fas fa-times"></i> Tolak
                                        </button>
                                    </td>
                                </tr>
                                
                                <!-- Modal Setuju -->
                                <div class="modal fade" id="modalSetuju<?= $c['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Konfirmasi Persetujuan</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p>Anda yakin ingin menyetujui pengajuan cuti untuk <strong><?= htmlspecialchars($c['nama_pegawai']) ?></strong>?</p>
                                                <p class="mb-0"><strong>Jenis Cuti:</strong> <?= htmlspecialchars($c['jenis_cuti']) ?></p>
                                                <p class="mb-0"><strong>Periode:</strong> <?= date('d-m-Y', strtotime($c['tanggal_mulai'])) ?> s/d <?= date('d-m-Y', strtotime($c['tanggal_selesai'])) ?></p>
                                                <p class="mb-0"><strong>Lama:</strong> <?= $c['lama'] ?> hari</p>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="cuti_id" value="<?= $c['id'] ?>">
                                                    <input type="hidden" name="aksi" value="setuju">
                                                    <button type="submit" class="btn btn-success">
                                                        <i class="fas fa-check me-1"></i>Ya, Setujui
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Modal Tolak -->
                                <div class="modal fade" id="modalTolak<?= $c['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Alasan Penolakan</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <p>Mohon berikan alasan penolakan untuk pengajuan cuti <strong><?= htmlspecialchars($c['nama_pegawai']) ?></strong>:</p>
                                                    <div class="mb-3">
                                                        <label for="alasan_penolakan<?= $c['id'] ?>" class="form-label">Alasan Penolakan:</label>
                                                        <textarea class="form-control" id="alasan_penolakan<?= $c['id'] ?>" name="alasan_penolakan" rows="3" required></textarea>
                                                        <input type="hidden" name="cuti_id" value="<?= $c['id'] ?>">
                                                        <input type="hidden" name="aksi" value="tolak">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-danger">
                                                        <i class="fas fa-times me-1"></i>Tolak Pengajuan
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x mb-2"></i>
                                    <p class="mb-0">Tidak ada pengajuan cuti yang menunggu persetujuan</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Petunjuk Persetujuan Cuti:</strong>
                <ul class="mb-0 mt-2">
                    <li>Periksa detail pengajuan cuti sebelum memberikan persetujuan</li>
                    <li>Berikan alasan yang jelas jika menolak pengajuan cuti</li>
                    <li>Setelah disetujui, pegawai akan menerima notifikasi email dan dapat mencetak surat izin cuti</li>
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