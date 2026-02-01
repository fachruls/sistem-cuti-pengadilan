<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['role']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = $success = '';

if (isset($_POST['ubah_password'])) {
    $password_lama = mysqli_real_escape_string($conn, $_POST['password_lama']);
    $password_baru = mysqli_real_escape_string($conn, $_POST['password_baru']);
    $konfirmasi_password = mysqli_real_escape_string($conn, $_POST['konfirmasi_password']);
    
    // Validasi
    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
        $error = "Semua field wajib diisi!";
    } elseif (strlen($password_baru) < 8) {
        $error = "Password baru minimal 8 karakter!";
    } elseif ($password_baru !== $konfirmasi_password) {
        $error = "Password baru dan konfirmasi password tidak cocok!";
    } else {
        // Ambil password lama dari database
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT password FROM users WHERE id = $user_id"));
        
        if ($user && md5($password_lama) === $user['password']) {
            // Update password baru
            $password_hashed = md5($password_baru);
            $query = "UPDATE users SET password = '$password_hashed' WHERE id = $user_id";
            
            // === CATAT LOG AKTIVITAS ===
            include "../config/audit_trail.php";
            log_aktivitas($user_id, 'UBAH_PASSWORD', 'User mengubah password');
            
            if (mysqli_query($conn, $query)) {
                $success = "Password berhasil diubah! Silakan login ulang dengan password baru.";
                // Hapus session setelah ubah password
                session_unset();
                session_destroy();
                // Redirect ke halaman login setelah 3 detik
                header("refresh:3;url=../auth/login.php");
                exit;
            } else {
                $error = "Gagal mengubah password: " . mysqli_error($conn);
            }
        } else {
            $error = "Password lama tidak valid!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Ubah Password - Pengadilan Agama Sendawar</title>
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
            padding: 25px;
            margin-bottom: 25px;
            background: white;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        .form-control {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 12px 15px;
            transition: border-color 0.3s;
            font-size: 1rem;
        }
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(15, 107, 61, 0.25);
        }

        .btn-submit {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 25px;
            font-size: 1.05rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-submit:hover {
            background: #0a4d2a;
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 25px;
            font-size: 1.05rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .password-strength {
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            margin: 12px 0;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            border-radius: 3px;
            transition: width 0.3s ease, background-color 0.3s ease;
        }

        .strength-weak { background: #dc3545; width: 25%; }
        .strength-medium { background: #ffc107; width: 50%; }
        .strength-strong { background: #28a745; width: 75%; }
        .strength-very-strong { background: #28a745; width: 100%; }

        .password-strength-label {
            text-align: right;
            font-size: 0.85rem;
            font-weight: 500;
            color: #6c757d;
            margin-top: 4px;
        }

        .toggle-password {
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            margin-left: -30px;
            position: relative;
            z-index: 2;
        }
        .toggle-password:hover {
            color: var(--primary-color);
        }

        .password-requirements {
            background: #e8f5e9;
            border-left: 3px solid var(--primary-color);
            padding: 15px;
            border-radius: 0 8px 8px 0;
            margin: 20px 0;
            font-size: 0.95rem;
        }

        .password-requirements ul {
            margin-left: 20px;
            margin-top: 8px;
            line-height: 1.6;
        }

        .password-requirements li {
            margin-bottom: 5px;
        }

        .session-info {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            font-size: 0.95rem;
        }

        .session-info p {
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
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

        .alert {
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 20px;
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
            <?php if ($_SESSION['role'] == 'pegawai'): ?>
            <li class="nav-item">
                <a class="nav-link" href="../pegawai/dashboard.php">
                    <i class="fas fa-home"></i>
                    <span class="link-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../pegawai/ajukan_cuti.php">
                    <i class="fas fa-file-alt"></i>
                    <span class="link-text">Ajukan Cuti</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../pegawai/riwayat.php">
                    <i class="fas fa-history"></i>
                    <span class="link-text">Riwayat Cuti</span>
                </a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="ubah_password.php">
                    <i class="fas fa-lock"></i>
                    <span class="link-text">Ubah Password</span>
                </a>
            </li>
            <?php elseif ($_SESSION['role'] == 'pimpinan'): ?>
            <li class="nav-item">
                <a class="nav-link" href="../pimpinan/dashboard.php">
                    <i class="fas fa-home"></i>
                    <span class="link-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../pimpinan/persetujuan.php">
                    <i class="fas fa-check-circle"></i>
                    <span class="link-text">Persetujuan Cuti</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../pimpinan/kalender_cuti.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="link-text">Kalender Cuti</span>
                </a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="ubah_password.php">
                    <i class="fas fa-lock"></i>
                    <span class="link-text">Ubah Password</span>
                </a>
            </li>
            <?php elseif ($_SESSION['role'] == 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="../admin/dashboard.php">
                    <i class="fas fa-home"></i>
                    <span class="link-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../admin/data_pegawai.php">
                    <i class="fas fa-users"></i>
                    <span class="link-text">Data Pegawai</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../admin/audit_trail.php">
                    <i class="fas fa-history"></i>
                    <span class="link-text">Audit Trail</span>
                </a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="ubah_password.php">
                    <i class="fas fa-lock"></i>
                    <span class="link-text">Ubah Password</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item mt-4">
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
        <?php else: ?>
            <div class="card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="mb-0"><i class="fas fa-lock me-2"></i>Ubah Password</h4>
                    <span class="badge bg-warning">Wajib Diisi</span>
                </div>
                
                <form method="POST" class="needs-validation" novalidate>
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="session-info">
                                <p><i class="fas fa-user me-2"></i><strong>Nama:</strong> <?= htmlspecialchars($_SESSION['nama']) ?></p>
                                <p><i class="fas fa-user-tag me-2"></i><strong>Role:</strong> <?= ucfirst($_SESSION['role']) ?></p>
                                <p><i class="fas fa-fingerprint me-2"></i><strong>User ID:</strong> <?= $_SESSION['user_id'] ?></p>
                                <p class="text-muted mb-0"><i class="fas fa-info-circle me-2"></i>Setelah mengubah password, Anda akan otomatis logout dan harus login ulang</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password_lama" class="form-label">Password Lama:</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password_lama" name="password_lama" placeholder="Masukkan password lama Anda" required>
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password_lama">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">
                            Password lama harus diisi
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password_baru" class="form-label">Password Baru:</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password_baru" name="password_baru" placeholder="Masukkan password baru Anda" required oninput="checkPasswordStrength()">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password_baru">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength mt-2">
                            <div class="password-strength-bar" id="strengthBar"></div>
                        </div>
                        <div class="password-strength-label" id="strengthLabel">Kekuatan: Lemah</div>
                        <div class="form-text text-muted">Minimal 8 karakter dengan kombinasi huruf, angka, dan simbol</div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="konfirmasi_password" class="form-label">Konfirmasi Password Baru:</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi password baru Anda" required>
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="konfirmasi_password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">
                            Konfirmasi password harus diisi dan sesuai dengan password baru
                        </div>
                    </div>
                    
                    <div class="password-requirements">
                        <strong><i class="fas fa-shield-alt me-2"></i>Persyaratan Password:</strong>
                        <ul class="mb-0">
                            <li>Minimal 8 karakter</li>
                            <li>Minimal 1 huruf besar (A-Z)</li>
                            <li>Minimal 1 huruf kecil (a-z)</li>
                            <li>Minimal 1 angka (0-9)</li>
                            <li>Minimal 1 karakter simbol (!, @, #, $, dll)</li>
                        </ul>
                    </div>
                    
                    <div class="d-grid gap-3 mt-4">
                        <button type="submit" name="ubah_password" class="btn btn-submit">
                            <i class="fas fa-sync-alt me-2"></i>Ubah Password
                        </button>
                        <a href="<?= ($_SESSION['role'] === 'pegawai') ? '../pegawai/dashboard.php' : (($_SESSION['role'] === 'pimpinan') ? '../pimpinan/dashboard.php' : '../admin/dashboard.php') ?>" class="btn btn-cancel">
                            <i class="fas fa-arrow-left me-2"></i>Batal / Kembali ke Dashboard
                        </a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <script>
            // Toggle password visibility
            document.querySelectorAll('.toggle-password').forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const target = document.getElementById(targetId);
                    const icon = this.querySelector('i');
                    
                    if (target.type === 'password') {
                        target.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        target.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });
            
            // Check password strength
            function checkPasswordStrength() {
                const password = document.getElementById('password_baru').value;
                const strengthBar = document.getElementById('strengthBar');
                const strengthLabel = document.getElementById('strengthLabel');
                
                if (!password) {
                    strengthBar.className = 'password-strength-bar';
                    strengthLabel.textContent = 'Kekuatan: Lemah';
                    strengthLabel.style.color = '#6c757d';
                    return;
                }
                
                // Hitung skor kekuatan password
                let score = 0;
                
                // Panjang minimal 8 karakter
                if (password.length >= 8) score += 25;
                
                // Huruf besar
                if (/[A-Z]/.test(password)) score += 25;
                
                // Huruf kecil
                if (/[a-z]/.test(password)) score += 25;
                
                // Angka atau simbol
                if (/[0-9!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)) score += 25;
                
                // Update tampilan
                if (score <= 25) {
                    strengthBar.className = 'password-strength-bar strength-weak';
                    strengthLabel.textContent = 'Kekuatan: Lemah';
                    strengthLabel.style.color = '#dc3545';
                } else if (score <= 50) {
                    strengthBar.className = 'password-strength-bar strength-medium';
                    strengthLabel.textContent = 'Kekuatan: Sedang';
                    strengthLabel.style.color = '#ffc107';
                } else if (score <= 75) {
                    strengthBar.className = 'password-strength-bar strength-strong';
                    strengthLabel.textContent = 'Kekuatan: Kuat';
                    strengthLabel.style.color = '#28a745';
                } else {
                    strengthBar.className = 'password-strength-bar strength-very-strong';
                    strengthLabel.textContent = 'Kekuatan: Sangat Kuat';
                    strengthLabel.style.color = '#28a745';
                }
            }
            
            // Form validation
            (function() {
                'use strict'
                const forms = document.querySelectorAll('.needs-validation')
                Array.prototype.slice.call(forms)
                    .forEach(function(form) {
                        form.addEventListener('submit', function(event) {
                            if (!form.checkValidity()) {
                                event.preventDefault()
                                event.stopPropagation()
                            }
                            
                            // Validasi custom: password baru dan konfirmasi harus sama
                            const passwordBaru = document.getElementById('password_baru').value;
                            const konfirmasiPassword = document.getElementById('konfirmasi_password').value;
                            
                            if (passwordBaru && konfirmasiPassword && passwordBaru !== konfirmasiPassword) {
                                event.preventDefault()
                                event.stopPropagation()
                                document.getElementById('konfirmasi_password').classList.add('is-invalid');
                                document.querySelector('#konfirmasi_password + .invalid-feedback').textContent = 'Password baru dan konfirmasi tidak cocok!';
                            } else {
                                document.getElementById('konfirmasi_password').classList.remove('is-invalid');
                            }
                            
                            form.classList.add('was-validated')
                        }, false)
                    })
            })()
            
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