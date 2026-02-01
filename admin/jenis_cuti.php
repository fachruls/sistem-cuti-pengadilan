<?php
include "../config/database.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$error = $success = '';

// Ambil semua jenis cuti
$jenis_cuti = mysqli_query($conn, "SELECT * FROM jenis_cuti ORDER BY id ASC");

// Tambah jenis cuti baru
if (isset($_POST['tambah_jenis_cuti'])) {
    $nama_cuti = mysqli_real_escape_string($conn, $_POST['nama_cuti']);
    $max_hari = intval($_POST['max_hari']);
    
    if (empty($nama_cuti) || $max_hari <= 0) {
        $error = "Nama cuti dan maksimal hari harus diisi dengan benar!";
    } else {
        // Cek apakah nama cuti sudah ada
        $check = mysqli_query($conn, "SELECT * FROM jenis_cuti WHERE nama_cuti='$nama_cuti'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Jenis cuti dengan nama '$nama_cuti' sudah ada!";
        } else {
            $query = "INSERT INTO jenis_cuti (nama_cuti, max_hari) VALUES ('$nama_cuti', $max_hari)";
            if (mysqli_query($conn, $query)) {
                $success = "Jenis cuti berhasil ditambahkan!";
                // Refresh data
                $jenis_cuti = mysqli_query($conn, "SELECT * FROM jenis_cuti ORDER BY id ASC");
            } else {
                $error = "Gagal menambahkan jenis cuti: " . mysqli_error($conn);
            }
        }
    }
}

// Edit jenis cuti
if (isset($_POST['edit_jenis_cuti'])) {
    $id = intval($_POST['id']);
    $nama_cuti = mysqli_real_escape_string($conn, $_POST['nama_cuti']);
    $max_hari = intval($_POST['max_hari']);
    
    if (empty($nama_cuti) || $max_hari <= 0) {
        $error = "Nama cuti dan maksimal hari harus diisi dengan benar!";
    } else {
        $query = "UPDATE jenis_cuti SET nama_cuti='$nama_cuti', max_hari=$max_hari WHERE id=$id";
        if (mysqli_query($conn, $query)) {
            $success = "Jenis cuti berhasil diupdate!";
            $jenis_cuti = mysqli_query($conn, "SELECT * FROM jenis_cuti ORDER BY id ASC");
        } else {
            $error = "Gagal mengupdate jenis cuti: " . mysqli_error($conn);
        }
    }
}

// Hapus jenis cuti
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $query = "DELETE FROM jenis_cuti WHERE id=$id";
    if (mysqli_query($conn, $query)) {
        $success = "Jenis cuti berhasil dihapus!";
        $jenis_cuti = mysqli_query($conn, "SELECT * FROM jenis_cuti ORDER BY id ASC");
    } else {
        $error = "Gagal menghapus jenis cuti: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Jenis Cuti - Pengadilan Agama Sendawar</title>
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
                <a class="nav-link active" href="jenis_cuti.php">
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
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <h5 class="card-title mb-3">Tambah Jenis Cuti Baru</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="nama_cuti" class="form-label">Nama Jenis Cuti:</label>
                            <input type="text" class="form-control" id="nama_cuti" name="nama_cuti" placeholder="Contoh: Cuti Tahunan" required>
                        </div>
                        <div class="mb-3">
                            <label for="max_hari" class="form-label">Maksimal Hari:</label>
                            <input type="number" class="form-control" id="max_hari" name="max_hari" placeholder="Contoh: 12" min="1" required>
                            <div class="form-text">Jumlah hari maksimal yang diperbolehkan untuk jenis cuti ini</div>
                        </div>
                        <button type="submit" name="tambah_jenis_cuti" class="btn btn-submit">
                            <i class="fas fa-plus me-1"></i>Tambah Jenis Cuti
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                        <h5 class="mb-0">Daftar Jenis Cuti</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama Cuti</th>
                                    <th>Maksimal Hari</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($jenis_cuti) > 0): ?>
                                    <?php $no = 1; while ($j = mysqli_fetch_assoc($jenis_cuti)): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><?= htmlspecialchars($j['nama_cuti']) ?></td>
                                            <td><?= $j['max_hari'] ?> hari</td>
                                            <td>
                                                <button class="btn btn-sm btn-edit" data-bs-toggle="modal" data-bs-target="#editModal<?= $j['id'] ?>">
                                                    <i class="fas fa-edit me-1"></i>Edit
                                                </button>
                                                <a href="?hapus=<?= $j['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Yakin ingin menghapus jenis cuti <?= htmlspecialchars($j['nama_cuti']) ?>?')">
                                                    <i class="fas fa-trash me-1"></i>Hapus
                                                </a>
                                            </td>
                                        </tr>
                                        
                                        <!-- Edit Modal -->
                                        <div class="modal fade" id="editModal<?= $j['id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Edit Jenis Cuti</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id" value="<?= $j['id'] ?>">
                                                            <div class="mb-3">
                                                                <label for="nama_cuti_edit" class="form-label">Nama Jenis Cuti:</label>
                                                                <input type="text" class="form-control" id="nama_cuti_edit" name="nama_cuti" value="<?= htmlspecialchars($j['nama_cuti']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label for="max_hari_edit" class="form-label">Maksimal Hari:</label>
                                                                <input type="number" class="form-control" id="max_hari_edit" name="max_hari" value="<?= $j['max_hari'] ?>" min="1" required>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" name="edit_jenis_cuti" class="btn btn-submit">
                                                                <i class="fas fa-save me-1"></i>Simpan Perubahan
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            <i class="fas fa-inbox fa-2x mb-2"></i>
                                            <p class="mb-0">Belum ada data jenis cuti</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Catatan Penting:</strong>
                <ul class="mb-0 mt-2">
                    <li>Jenis cuti akan digunakan pada form pengajuan cuti oleh pegawai</li>
                    <li>Maksimal hari adalah batas maksimum pengajuan untuk jenis cuti tersebut</li>
                    <li>Hanya administrator yang dapat mengelola jenis cuti</li>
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