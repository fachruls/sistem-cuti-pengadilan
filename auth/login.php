<?php
include "../config/database.php";

if (isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: ../admin/dashboard.php");
            break;
        case 'pegawai':
            header("Location: ../pegawai/dashboard.php");
            break;
        case 'pimpinan':
            header("Location: ../pimpinan/dashboard.php");
            break;
    }
    exit;
}

$error = false;
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5(mysqli_real_escape_string($conn, $_POST['password']));
    
    $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['nip'] = $user['nip'];
        
        // Log aktivitas
        $user_id = $user['id'];
        $aksi = "Login ke sistem";
        mysqli_query($conn, "INSERT INTO logs (user_id, aksi) VALUES ('$user_id', '$aksi')");
        
        switch ($user['role']) {
            case 'admin':
                header("Location: ../admin/dashboard.php");
                break;
            case 'pegawai':
                header("Location: ../pegawai/dashboard.php");
                break;
            case 'pimpinan':
                header("Location: ../pimpinan/dashboard.php");
                break;
        }
        exit;
    } else {
        $error = true;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Cuti PA Sendawar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0f6b3d;
            --secondary-color: #1a3a2d;
            --accent-color: #c69c6d;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --shadow-color: rgba(0, 0, 0, 0.15);
            --border-radius: 12px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" fill="%23f5f7fa"/><path d="M0 50 L100 50 M50 0 L50 100" stroke="%23e9ecef" stroke-width="0.5" opacity="0.3"/></svg>');
            z-index: -1;
        }

        .login-container {
            display: flex;
            max-width: 1000px;
            width: 100%;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0 15px 40px var(--shadow-color);
            overflow: hidden;
            position: relative;
        }

        /* Sisi Kiri - Informasi */
        .login-info {
            flex: 1;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .login-info::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            z-index: 1;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            z-index: 2;
        }

        .login-logo img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            border: 3px solid rgba(255,255,255,0.3);
            padding: 5px;
            object-fit: cover;
        }

        .login-title {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-align: center;
            position: relative;
            z-index: 2;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .login-subtitle {
            font-size: 1.1rem;
            margin-bottom: 25px;
            text-align: center;
            opacity: 0.9;
            position: relative;
            z-index: 2;
            line-height: 1.6;
        }

        .institution-info {
            background: rgba(255,255,255,0.15);
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            position: relative;
            z-index: 2;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .institution-info h4 {
            margin-bottom: 15px;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .institution-info ul {
            list-style: none;
            padding-left: 10px;
        }

        .institution-info li {
            margin-bottom: 8px;
            padding-left: 20px;
            position: relative;
            line-height: 1.5;
        }

        .institution-info li::before {
            content: "•";
            position: absolute;
            left: 0;
            color: var(--accent-color);
            font-size: 1.2rem;
            line-height: 1;
        }

        /* Sisi Kanan - Form Login */
        .login-form-container {
            flex: 1;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark-color);
        }

        .form-subtitle {
            color: #6c757d;
            margin-bottom: 35px;
            font-size: 1.05rem;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 14px 20px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(15, 107, 61, 0.25);
            background: white;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 42px;
            color: #6c757d;
            font-size: 1.1rem;
            z-index: 2;
        }

        .form-control.icon-input {
            padding-left: 45px;
        }

        .btn-login {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 14px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(15, 107, 61, 0.4);
        }

        .btn-login:hover {
            background: #0d5b34;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(15, 107, 61, 0.5);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .forgot-password {
            text-align: right;
            margin-top: 15px;
        }

        .forgot-password a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-password a:hover {
            color: #0d5b34;
            text-decoration: underline;
        }

        .error-message {
            background: #fff8f8;
            border: 1px solid #ffccd5;
            color: #d32f2f;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .error-message i {
            font-size: 1.2rem;
        }

        .footer-note {
            text-align: center;
            margin-top: 30px;
            color: #6c757d;
            font-size: 0.9rem;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .login-container {
                flex-direction: column;
                max-width: 500px;
            }
            
            .login-info {
                padding: 30px;
            }
            
            .login-logo img {
                width: 80px;
                height: 80px;
            }
            
            .login-title {
                font-size: 1.8rem;
            }
            
            .login-form-container {
                padding: 40px 30px;
            }
        }

        @media (max-width: 768px) {
            .login-logo img {
                width: 70px;
                height: 70px;
            }
            
            .login-title {
                font-size: 1.6rem;
            }
            
            .form-title {
                font-size: 1.5rem;
            }
            
            .login-container {
                margin: 10px;
            }
        }

        /* Animasi */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .login-logo img {
            animation: float 3s ease-in-out infinite;
        }

        .form-control {
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Badges and decorative elements */
        .badge-official {
            background: var(--accent-color);
            color: white;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            margin-top: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .decorative-line {
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--accent-color), transparent);
            margin: 25px 0;
            width: 80%;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Sisi Kiri - Informasi -->
        <div class="login-info">
            <div class="login-logo">
                <?php if (file_exists('../assets/img/logo.png')): ?>
                    <img src="../assets/img/logo.png" alt="Logo Pengadilan Agama Sendawar">
                <?php else: ?>
                    <div style="width: 100px; height: 100px; background: #0a4d2a; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem; border-radius: 50%;">
                        <i class="fas fa-scale-balanced"></i>
                    </div>
                <?php endif; ?>
            </div>
            
            <h1 class="login-title">E-CUTI Pengadilan Agama Sendawar</h1>
            <p class="login-subtitle">Sistem Pengajuan dan Manajemen Cuti Pegawai</p>
            
            <div class="institution-info">
                <h4><i class="fas fa-landmark me-2"></i>Profil Instansi</h4>
                <ul>
                    <li>Kelas: II</li>
                    <li>Wilayah Hukum: Kabupaten Kutai Barat dan Kabupaten Mahakam Ulu</li>
                    <li>Jalan Paulus Doy Lambeng, Komplek Perkantoran Pemkab Kutai Barat, Sendawar
                    <li>Kalimantan Timur75777</li>
                </ul>
            </div>
            
            <div class="badge-official mt-3">
                <i class="fas fa-shield-alt me-1"></i> Sistem Resmi Pengadilan Agama
            </div>
        </div>
        
        <!-- Sisi Kanan - Form Login -->
        <div class="login-form-container">
            <h2 class="form-title">Selamat Datang</h2>
            <p class="form-subtitle">Silakan masukkan kredensial Anda untuk mengakses sistem</p>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Autentikasi Gagal!</strong><br>
                        Username atau password yang Anda masukkan tidak valid. Silakan coba lagi.
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="needs-validation" novalidate>
                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <input type="text" class="form-control icon-input" id="username" name="username" placeholder="Masukkan username Anda" required autofocus>
                    <div class="invalid-feedback">
                        Username harus diisi
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <input type="password" class="form-control icon-input" id="password" name="password" placeholder="Masukkan password Anda" required>
                    <div class="invalid-feedback">
                        Password harus diisi
                    </div>
                </div>
                
                <div class="forgot-password">
                    <a href="#" title="Hubungi administrator untuk reset password">
                        <i class="fas fa-question-circle me-1"></i>Lupa Password?
                    </a>
                </div>
                
                <button type="submit" name="login" class="btn-login">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </button>
            </form>
            
            <div class="decorative-line"></div>
            
            <div class="footer-note">
                <p>
                    <i class="fas fa-copyright me-1"></i> 2026 Pengadilan Agama Sendawar<br>
                    <small>Sistem Cuti Terintegrasi - Mahkamah Agung RI</small>
                </p>
            </div>
        </div>
    </div>

    <script>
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
                        form.classList.add('was-validated')
                    }, false)
                })
        })()
        
        // Password visibility toggle
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const togglePassword = document.createElement('button');
            togglePassword.type = 'button';
            togglePassword.innerHTML = '<i class="fas fa-eye"></i>';
            togglePassword.className = 'btn btn-outline-secondary position-absolute end-0 top-50 translate-middle-y me-3';
            togglePassword.style.zIndex = '2';
            
            passwordInput.parentNode.insertBefore(togglePassword, passwordInput.nextSibling);
            
            togglePassword.addEventListener('click', function() {
                const icon = this.querySelector('i');
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.replace('fa-eye-slash', 'fa-eye');
                }
            });
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>