<?php
include "../config/database.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$error = '';
$success = false;
$pegawai = null;

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $result = mysqli_query($conn, "SELECT * FROM users WHERE id = $id AND role IN ('pegawai', 'pimpinan')");
    if (mysqli_num_rows($result) > 0) {
        $pegawai = mysqli_fetch_assoc($result);
    } else {
        header("Location: data_pegawai.php");
        exit;
    }
} else {
    header("Location: data_pegawai.php");
    exit;
}

if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $tmt_jabatan = mysqli_real_escape_string($conn, $_POST['tmt_jabatan']);
    $golongan = mysqli_real_escape_string($conn, $_POST['golongan']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $hak_cuti = mysqli_real_escape_string($conn, $_POST['hak_cuti']);
    
    // Validasi
    if (empty($nama) || empty($nip) || empty($username) || empty($role)) {
        $error = "Nama, NIP, username, dan role harus diisi!";
    } else {
        // Cek username sudah ada (kecuali untuk username saat ini)
        $check_user = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND id != $id");
        if (mysqli_num_rows($check_user) > 0) {
            $error = "Username sudah digunakan! Silakan pilih username lain.";
        } else {
            // Update data
            $query = "UPDATE users SET 
                nama = '$nama',
                nip = '$nip',
                username = '$username',
                role = '$role',
                jabatan = '$jabatan',
                tmt_jabatan = '$tmt_jabatan',
                golongan = '$golongan',
                email = '$email',
                hak_cuti_tahunan = '$hak_cuti'
                WHERE id = $id";
            
            if (mysqli_query($conn, $query)) {
                $success = true;
            } else {
                $error = "Gagal mengupdate data: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Edit Pegawai - Pengadilan Agama Sendawar</title>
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

        .form-label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 10px;
            transition: border-color 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(15, 107, 61, 0.25);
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

        .btn-secondary {
            background: #6c757d;
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 8px;
            transition: background 0.3s;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-danger {
            background: #dc3545;
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 8px;
            transition: background 0.3s;
            color: white;
        }
        .btn-danger:hover {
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
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Data pegawai berhasil diupdate!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <div class="d-flex gap-3 mt-3">
                <a href="data_pegawai.php" class="btn btn-submit">
                    <i class="fas fa-list me-1"></i>Lihat Data Pegawai
                </a>
                <a href="edit_pegawai.php?id=<?= $pegawai['id'] ?>" class="btn btn-secondary">
                    <i class="fas fa-edit me-1"></i>Edit Lagi
                </a>
            </div>
        <?php else: ?>
            <?php if ($pegawai): ?>
                <div class="card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">Edit Data Pegawai</h5>
                        <span class="badge <?= $pegawai['role'] == 'pimpinan' ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $pegawai['role'] == 'pimpinan' ? 'Pimpinan' : 'Pegawai' ?>
                        </span>
                    </div>
                    
                    <form method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="id" value="<?= $pegawai['id'] ?>">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="nama" class="form-label">Nama Lengkap:</label>
                                <input type="text" class="form-control" id="nama" name="nama" value="<?= htmlspecialchars($pegawai['nama']) ?>" required>
                                <div class="invalid-feedback">Nama harus diisi</div>
                            </div>
                            <div class="col-md-6">
                                <label for="nip" class="form-label">NIP:</label>
                                <input type="text" class="form-control" id="nip" name="nip" value="<?= htmlspecialchars($pegawai['nip']) ?>" required>
                                <div class="invalid-feedback">NIP harus diisi</div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="username" class="form-label">Username:</label>
                                <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($pegawai['username']) ?>" required>
                                <div class="invalid-feedback">Username harus diisi</div>
                            </div>
                            <div class="col-md-6">
                                <label for="role" class="form-label">Role:</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="pegawai" <?= $pegawai['role'] == 'pegawai' ? 'selected' : '' ?>>Pegawai</option>
                                    <option value="pimpinan" <?= $pegawai['role'] == 'pimpinan' ? 'selected' : '' ?>>Pimpinan</option>
                                </select>
                                <div class="invalid-feedback">Role harus dipilih</div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="jabatan" class="form-label">Jabatan:</label>
                                <input type="text" class="form-control" id="jabatan" name="jabatan" value="<?= htmlspecialchars($pegawai['jabatan']) ?>" required>
                                <div class="invalid-feedback">Jabatan harus diisi</div>
                            </div>
                            <div class="col-md-6">
                                <label for="tmt_jabatan" class="form-label">TMT Jabatan:</label>
                                <input type="date" class="form-control" id="tmt_jabatan" name="tmt_jabatan" value="<?= $pegawai['tmt_jabatan'] ?>" required>
                                <div class="invalid-feedback">TMT Jabatan harus diisi</div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="golongan" class="form-label">Golongan:</label>
                                <select class="form-select" id="golongan" name="golongan" required>
                                    <option value="">--Pilih Golongan--</option>
                                    <option value="I/a" <?= $pegawai['golongan'] == 'I/a' ? 'selected' : '' ?>>I/a</option>
                                    <option value="I/b" <?= $pegawai['golongan'] == 'I/b' ? 'selected' : '' ?>>I/b</option>
                                    <option value="I/c" <?= $pegawai['golongan'] == 'I/c' ? 'selected' : '' ?>>I/c</option>
                                    <option value="I/d" <?= $pegawai['golongan'] == 'I/d' ? 'selected' : '' ?>>I/d</option>
                                    <option value="II/a" <?= $pegawai['golongan'] == 'II/a' ? 'selected' : '' ?>>II/a</option>
                                    <option value="II/b" <?= $pegawai['golongan'] == 'II/b' ? 'selected' : '' ?>>II/b</option>
                                    <option value="II/c" <?= $pegawai['golongan'] == 'II/c' ? 'selected' : '' ?>>II/c</option>
                                    <option value="II/d" <?= $pegawai['golongan'] == 'II/d' ? 'selected' : '' ?>>II/d</option>
                                    <option value="III/a" <?= $pegawai['golongan'] == 'III/a' ? 'selected' : '' ?>>III/a</option>
                                    <option value="III/b" <?= $pegawai['golongan'] == 'III/b' ? 'selected' : '' ?>>III/b</option>
                                    <option value="III/c" <?= $pegawai['golongan'] == 'III/c' ? 'selected' : '' ?>>III/c</option>
                                    <option value="III/d" <?= $pegawai['golongan'] == 'III/d' ? 'selected' : '' ?>>III/d</option>
                                    <option value="IV/a" <?= $pegawai['golongan'] == 'IV/a' ? 'selected' : '' ?>>IV/a</option>
                                    <option value="IV/b" <?= $pegawai['golongan'] == 'IV/b' ? 'selected' : '' ?>>IV/b</option>
                                    <option value="IV/c" <?= $pegawai['golongan'] == 'IV/c' ? 'selected' : '' ?>>IV/c</option>
                                    <option value="IV/d" <?= $pegawai['golongan'] == 'IV/d' ? 'selected' : '' ?>>IV/d</option>
                                    <option value="IV/e" <?= $pegawai['golongan'] == 'IV/e' ? 'selected' : '' ?>>IV/e</option>
                                </select>
                                <div class="invalid-feedback">Golongan harus dipilih</div>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email:</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($pegawai['email']) ?>">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="hak_cuti" class="form-label">Hak Cuti Tahunan (Hari):</label>
                                <input type="number" class="form-control" id="hak_cuti" name="hak_cuti" value="<?= $pegawai['hak_cuti_tahunan'] ?>" required min="0">
                                <div class="invalid-feedback">Hak cuti harus diisi</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password:</label>
                                <div class="alert alert-info mb-0">
                                    <i class="fas fa-info-circle me-1"></i>Untuk keamanan, password tidak ditampilkan. Kosongkan jika tidak ingin mengubah password.
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="password_baru" class="form-label">Password Baru (Opsional):</label>
                                <input type="password" class="form-control" id="password_baru" name="password_baru" placeholder="Kosongkan jika tidak diubah">
                            </div>
                            <div class="col-md-6">
                                <label for="password_konfirmasi" class="form-label">Konfirmasi Password:</label>
                                <input type="password" class="form-control" id="password_konfirmasi" name="password_konfirmasi" placeholder="Konfirmasi password baru">
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <a href="data_pegawai.php" class="btn btn-secondary me-md-2">
                                <i class="fas fa-arrow-left me-1"></i>Batal
                            </a>
                            <button type="submit" name="update" class="btn btn-submit">
                                <i class="fas fa-save me-1"></i>Update Data
                            </button>
                            <a href="hapus_pegawai.php?id=<?= $pegawai['id'] ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus pegawai <?= htmlspecialchars($pegawai['nama']) ?>? Data cuti terkait akan hilang!')">
                                <i class="fas fa-trash me-1"></i>Hapus Pegawai
                            </a>
                        </div>
                    </form>
                </div>
                
                <div class="card mt-4">
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Peringatan Penting:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Menghapus pegawai akan menghapus semua data cuti terkait pegawai tersebut</li>
                            <li>Data yang sudah dihapus tidak dapat dikembalikan</li>
                            <li>Disarankan untuk menonaktifkan akun alih-alih menghapus jika masih diperlukan</li>
                        </ul>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>Data pegawai tidak ditemukan!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <a href="data_pegawai.php" class="btn btn-secondary mt-3">
                    <i class="fas fa-arrow-left me-1"></i>Kembali ke Data Pegawai
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <script>
            // Form validation
            (function () {
                'use strict'
                const forms = document.querySelectorAll('.needs-validation')
                Array.from(forms).forEach(form => {
                    form.addEventListener('submit', event => {
                        if (!form.checkValidity()) {
                            event.preventDefault()
                            event.stopPropagation()
                        }
                        
                        // Cek password baru dan konfirmasi
                        const passwordBaru = document.getElementById('password_baru');
                        const passwordKonfirmasi = document.getElementById('password_konfirmasi');
                        
                        if (passwordBaru.value || passwordKonfirmasi.value) {
                            if (passwordBaru.value.length < 6) {
                                alert('Password minimal 6 karakter!');
                                event.preventDefault();
                                return;
                            }
                            
                            if (passwordBaru.value !== passwordKonfirmasi.value) {
                                alert('Password baru dan konfirmasi tidak cocok!');
                                event.preventDefault();
                                return;
                            }
                        }
                        
                        form.classList.add('was-validated')
                    }, false)
                })
            })()
        </script>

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