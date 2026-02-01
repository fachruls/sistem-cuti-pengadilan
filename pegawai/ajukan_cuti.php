<?php
session_start();
include "../config/database.php";
include "../config/audit_trail.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pegawai') {
    header("Location: ../auth/login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$user_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
// Ambil jenis cuti
$jenis_cuti = mysqli_query($conn, "SELECT * FROM jenis_cuti");
// Ambil data hari libur nasional untuk tahun ini dan tahun depan
$tahun_sekarang = date('Y');
$tahun_depan = $tahun_sekarang + 1;
$result_libur = mysqli_query($conn, "SELECT tanggal, keterangan, tipe FROM hari_libur WHERE YEAR(tanggal) IN ($tahun_sekarang, $tahun_depan) ORDER BY tanggal ASC");
$hari_libur = [];
while ($row = mysqli_fetch_assoc($result_libur)) {
    $hari_libur[] = $row;
}
$error = '';
$success = false;
$hasil_perhitungan = null;
$email_terkirim = 0;
$detail_perhitungan = [];
$submitted_jenis = $_POST['jenis'] ?? '';
$submitted_jenis_id = $_POST['jenis_id'] ?? '';

// Fungsi untuk menghitung hari kerja
function hitungHariKerja($tanggal_mulai, $tanggal_selesai, $hari_libur) {
    $start = new DateTime($tanggal_mulai);
    $end = new DateTime($tanggal_selesai);
    $end->modify('+1 day');
    $interval = new DateInterval('P1D');
    $daterange = new DatePeriod($start, $interval, $end);
    $hari_kerja = 0;
    $detail = [];
    $libur_dates = array_column($hari_libur, 'tanggal');
    foreach($daterange as $date) {
        $tanggal = $date->format('Y-m-d');
        $hari = $date->format('N'); // 1 (Senin) to 7 (Minggu)
        $nama_hari = $date->format('l');
        $keterangan = '';
        $tipe_libur = '';
        $is_libur = false;
        // Periksa apakah hari Sabtu (6) atau Minggu (7)
        if ($hari == 6 || $hari == 7) {
            $is_libur = true;
            $keterangan = ($hari == 6) ? 'Sabtu' : 'Minggu';
            $tipe_libur = 'akhir_pekan';
        }
        // Periksa apakah hari libur nasional
        elseif (in_array($tanggal, $libur_dates)) {
            $index = array_search($tanggal, $libur_dates);
            $keterangan = $hari_libur[$index]['keterangan'];
            $tipe_libur = $hari_libur[$index]['tipe'];
            $is_libur = true;
        }
        if ($is_libur) {
            $detail[] = [
                'tanggal' => $tanggal,
                'hari' => $nama_hari,
                'status' => 'LIBUR',
                'keterangan' => $keterangan,
                'tipe' => $tipe_libur
            ];
        } else {
            $hari_kerja++;
            $detail[] = [
                'tanggal' => $tanggal,
                'hari' => $nama_hari,
                'status' => 'KERJA',
                'keterangan' => '',
                'tipe' => ''
            ];
        }
    }
    return [
        'hari_kerja' => $hari_kerja,
        'detail' => $detail
    ];
}

if (isset($_POST['simpan'])) {
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis'] ?? '');
    $jenis_id = mysqli_real_escape_string($conn, $_POST['jenis_id'] ?? '');
    $mulai = mysqli_real_escape_string($conn, $_POST['mulai'] ?? '');
    $selesai = mysqli_real_escape_string($conn, $_POST['selesai'] ?? '');
    $alasan = mysqli_real_escape_string($conn, $_POST['alasan'] ?? '');
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat'] ?? '');
    $hp = mysqli_real_escape_string($conn, $_POST['hp'] ?? '');
    $atasan = mysqli_real_escape_string($conn, $_POST['atasan'] ?? '');
    $pejabat = mysqli_real_escape_string($conn, $_POST['pejabat'] ?? '');
    $file_surat = '';

    // Validasi
    if (empty($jenis) || empty($mulai) || empty($selesai) || empty($alasan) || empty($alamat) || empty($hp) || empty($atasan) || empty($pejabat)) {
        $error = "Semua field wajib diisi!";
    } elseif (empty($jenis_id)) {
        $error = "Jenis cuti tidak valid. Silakan pilih jenis cuti dari daftar.";
    } elseif (strtotime($selesai) < strtotime($mulai)) {
        $error = "Tanggal selesai tidak boleh lebih awal dari tanggal mulai!";
    } else {
        // Hitung hari kerja (tanpa hari libur)
        $hasil = hitungHariKerja($mulai, $selesai, $hari_libur);
        $lama = $hasil['hari_kerja'];
        $detail_perhitungan = $hasil['detail'];

        // Batas maksimal cuti - PERBAIKAN UTAMA
        $max_hari_result = mysqli_query($conn, "SELECT max_hari FROM jenis_cuti WHERE id='$jenis_id' AND nama_cuti='$jenis'");
        if (!$max_hari_result || mysqli_num_rows($max_hari_result) == 0) {
            $error = "Jenis cuti tidak ditemukan dalam database. Silakan pilih ulang jenis cuti atau hubungi administrator.";
        } else {
            $max_hari_row = mysqli_fetch_assoc($max_hari_result);
            $max_hari = (int)$max_hari_row['max_hari'];
            
            if ($max_hari <= 0) {
                $error = "Batas maksimal cuti untuk jenis $jenis tidak valid. Silakan hubungi administrator.";
            } elseif ($lama > $max_hari) {
                $error = "Maksimal cuti untuk jenis $jenis adalah $max_hari hari kerja. Pengajuan Anda ($lama hari kerja) melebihi batas.";
            } else {
                // Cek sisa cuti tahunan
                $tahun_ini = date('Y');
                $total_cuti = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(lama) as total FROM cuti WHERE user_id='$user_id' AND YEAR(tanggal_mulai)='$tahun_ini' AND status='Disetujui'"));
                $total_cuti = $total_cuti['total'] ? $total_cuti['total'] : 0;
                $sisa_cuti = $user_data['hak_cuti_tahunan'] - $total_cuti;
                if ($jenis == 'Cuti Tahunan' && $lama > $sisa_cuti) {
                    $error = "Sisa hak cuti tahunan Anda hanya $sisa_cuti hari kerja. Pengajuan Anda ($lama hari kerja) melebihi sisa hak cuti.";
                } else {
                    // Upload file jika ada
                    if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] == 0) {
                        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                        $file_type = $_FILES['file_surat']['type'];
                        if (in_array($file_type, $allowed_types)) {
                            $filename = 'surat_' . $user_id . '_' . time() . '_' . basename($_FILES['file_surat']['name']);
                            $target_dir = '../uploads/surat_cuti/';
                            if (!file_exists($target_dir)) {
                                mkdir($target_dir, 0777, true);
                            }
                            $target_file = $target_dir . $filename;
                            if (move_uploaded_file($_FILES['file_surat']['tmp_name'], $target_file)) {
                                $file_surat = $filename;
                            } else {
                                $error = "Gagal mengupload file pendukung. Silakan coba lagi.";
                            }
                        } else {
                            $error = "Tipe file tidak diizinkan. Hanya PDF, JPG, PNG, dan DOC/DOCX yang diperbolehkan.";
                        }
                    }
                    if (empty($error)) {
                        $usulan = date('Y-m-d');
                        // Simpan ke database
                        $query = "INSERT INTO cuti (user_id, jenis_cuti_id, jenis_cuti, tanggal_mulai, tanggal_selesai, lama, alasan, alamat_selama_cuti, no_hp, atasan_langsung, pejabat_berwenang, tanggal_usulan, file_surat) 
                                  VALUES ('$user_id', '$jenis_id', '$jenis', '$mulai', '$selesai', '$lama', '$alasan', '$alamat', '$hp', '$atasan', '$pejabat', '$usulan', '$file_surat')";
                        if (mysqli_query($conn, $query)) {
                            $cuti_id = mysqli_insert_id($conn);
                            // === CATAT LOG AKTIVITAS ===
                            log_aktivitas($user_id, 'PENGAJUAN_CUTI',
                                "Mengajukan cuti jenis $jenis untuk periode $mulai s/d $selesai ($lama hari kerja), ID Cuti: $cuti_id");
                            // === NOTIFIKASI EMAIL KE PIMPINAN ===
                            require_once "../config/mailer.php";
                            $pimpinans = mysqli_query($conn, "SELECT email, nama FROM users WHERE role='pimpinan' AND email IS NOT NULL AND email != ''");
                            if (mysqli_num_rows($pimpinans) > 0) {
                                while ($p = mysqli_fetch_assoc($pimpinans)) {
                                    if (!empty($p['email'])) {
                                        $detail = [
                                            'nama_pegawai' => $user_data['nama'],
                                            'nip' => $user_data['nip'],
                                            'jabatan' => $user_data['jabatan'],
                                            'jenis_cuti' => $jenis,
                                            'tanggal' => date('d-m-Y', strtotime($mulai)) . ' s/d ' . date('d-m-Y', strtotime($selesai)),
                                            'lama' => $lama . ' hari',
                                            'alasan' => $alasan
                                        ];
                                        $subject = "[PA SENDAWAR] Pengajuan Cuti Baru - " . $user_data['nama'];
                                        $body = template_notifikasi(
                                            "Pengajuan Cuti Baru",
                                            "Yth. Bapak/Ibu Pimpinan,<br><br>Ada pengajuan cuti baru yang membutuhkan persetujuan Anda. Silakan login ke sistem untuk memproses pengajuan ini.",
                                            $p['nama'],
                                            $detail
                                        );
                                        if (kirim_email($p['email'], $p['nama'], $subject, $body)) {
                                            $email_terkirim++;
                                        }
                                    }
                                }
                            }
                            $pesan_email = $email_terkirim > 0 ?
                                "Notifikasi telah dikirim ke $email_terkirim pimpinan." :
                                "Peringatan: Tidak ada pimpinan yang menerima notifikasi email. Silakan hubungi administrator.";
                            $success = true;
                            $hasil_perhitungan = $lama;
                            // Simpan ke session untuk pesan sukses
                            $_SESSION['success_message'] = "Pengajuan cuti berhasil disimpan! $pesan_email";
                            header("Location: riwayat.php");
                            exit;
                        } else {
                            $error = "Gagal menyimpan: " . mysqli_error($conn);
                        }
                    }
                }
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
<title>Ajukan Cuti - Pengadilan Agama Sendawar</title>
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
.btn-outline-calendar {
background: white;
color: var(--primary-color);
border: 1px solid var(--primary-color);
}
.btn-outline-calendar:hover {
background: var(--primary-color);
color: white;
}
.btn-preview {
background: #17a2b8;
color: white;
border: none;
padding: 10px 20px;
font-weight: 600;
border-radius: 8px;
transition: background 0.3s;
}
.btn-preview:hover {
background: #138496;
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
.calculation-detail {
background: #e8f5e9;
border-left: 3px solid var(--primary-color);
padding: 15px;
margin: 15px 0;
border-radius: 0 4px 4px 0;
}
.detail-list {
max-height: 200px;
overflow-y: auto;
font-size: 0.85rem;
}
.detail-list ul {
padding-left: 20px;
margin-bottom: 0;
}
.detail-list li {
margin-bottom: 3px;
}
.libur-hari {
color: #e74c3c;
font-weight: 500;
}
.kerja-hari {
color: #28a745;
font-weight: 500;
}
.file-upload {
border: 2px dashed #ddd;
border-radius: 8px;
padding: 15px;
text-align: center;
margin: 10px 0;
cursor: pointer;
transition: all 0.3s;
}
.file-upload:hover {
border-color: var(--primary-color);
background: #f8f9fa;
}
.file-upload i {
font-size: 2rem;
color: #6c757d;
margin-bottom: 10px;
}
.preview-container {
max-width: 800px;
margin: 20px auto;
padding: 20px;
background: white;
border-radius: 8px;
box-shadow: 0 2px 10px rgba(0,0,0,0.1);
display: none;
}
.preview-header {
border-bottom: 2px solid var(--primary-color);
padding-bottom: 10px;
margin-bottom: 15px;
}
.session-warning {
background: #fff3cd;
border: 1px solid #ffeaa7;
color: #856404;
padding: 10px;
border-radius: 4px;
margin: 15px 0;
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
<a class="nav-link active" href="ajukan_cuti.php">
<i class="fas fa-file-alt"></i>
<span class="link-text">Ajukan Cuti</span>
</a>
</li>
<li class="nav-item">
<a class="nav-link" href="riwayat.php">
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
<h3>E-Cuti Pengadilan Agama Sendawar</h3>
</div>
</div>
<div class="greeting mt-3 mb-4">
<h4><i class="fas fa-user me-2"></i>Halo, <?= htmlspecialchars($_SESSION['nama']) ?>!</h4>
</div>
<div class="session-warning">
<i class="fas fa-clock me-2"></i>
<strong>Sesi Aman:</strong> Sesi Anda akan berakhir dalam 15 menit jika tidak ada aktivitas. Pastikan untuk menyimpan data Anda sebelum sesi berakhir.
</div>
<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
<i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>
<div class="card">
<h5 class="mb-4">Form Pengajuan Cuti</h5>
<form method="POST" class="needs-validation" novalidate enctype="multipart/form-data">
<div class="mb-3">
<label for="jenis" class="form-label">Jenis Cuti:</label>
<select class="form-select" id="jenis" name="jenis" required onchange="setJenisId(this)">
<option value="">--Pilih Jenis Cuti--</option>
<?php
// Reset pointer untuk jenis_cuti
mysqli_data_seek($jenis_cuti, 0);
while ($j = mysqli_fetch_assoc($jenis_cuti)): 
    $selected = ($j['nama_cuti'] == $submitted_jenis) ? 'selected' : '';
?>
<option value="<?=htmlspecialchars($j['nama_cuti'])?>" data-id="<?=$j['id']?>" <?=$selected?>>
<?=htmlspecialchars($j['nama_cuti'])?> (Maks <?=$j['max_hari']?> hari kerja)
</option>
<?php endwhile; ?>
</select>
<input type="hidden" id="jenis_id" name="jenis_id" value="<?=htmlspecialchars($submitted_jenis_id)?>">
<div class="invalid-feedback">Jenis cuti harus dipilih</div>
</div>
<div class="row mb-3">
<div class="col-md-6">
<label for="mulai" class="form-label">Dari Tanggal:</label>
<input type="date" class="form-control" id="mulai" name="mulai" value="<?=htmlspecialchars($_POST['mulai'] ?? '')?>" required onchange="hitungLama()">
<div class="invalid-feedback">Tanggal mulai harus diisi</div>
</div>
<div class="col-md-6">
<label for="selesai" class="form-label">Sampai Tanggal:</label>
<input type="date" class="form-control" id="selesai" name="selesai" value="<?=htmlspecialchars($_POST['selesai'] ?? '')?>" required onchange="hitungLama()">
<div class="invalid-feedback">Tanggal selesai harus diisi</div>
</div>
</div>
<div class="mb-3">
<label for="lama" class="form-label">Lama Cuti (Hari Kerja):</label>
<input type="text" class="form-control" id="lama" name="lama" value="<?=htmlspecialchars($_POST['lama'] ?? '')?>" readonly placeholder="Akan dihitung otomatis">
<div class="form-text text-muted">Hari Sabtu, Minggu, dan hari libur nasional tidak dihitung</div>
</div>
<div class="calculation-detail" id="calculationDetail" style="display: none;">
<h6 class="mb-2">Detail Perhitungan:</h6>
<div class="detail-list">
<ul id="detailList">
<!-- Akan diisi oleh JavaScript -->
</ul>
</div>
<div class="mt-2">
<small class="text-muted">* Hari yang dihitung sebagai hari kerja ditandai dengan warna hijau</small>
</div>
</div>
<div class="mb-3">
<label for="alasan" class="form-label">Alasan Cuti:</label>
<textarea class="form-control" id="alasan" name="alasan" rows="3" required><?=htmlspecialchars($_POST['alasan'] ?? '')?></textarea>
<div class="invalid-feedback">Alasan cuti harus diisi</div>
</div>
<div class="mb-3">
<label for="alamat" class="form-label">Alamat Selama Cuti:</label>
<textarea class="form-control" id="alamat" name="alamat" rows="2" required><?=htmlspecialchars($_POST['alamat'] ?? '')?></textarea>
<div class="invalid-feedback">Alamat selama cuti harus diisi</div>
</div>
<div class="mb-3">
<label for="hp" class="form-label">No. HP:</label>
<input type="text" class="form-control" id="hp" name="hp" value="<?=htmlspecialchars($_POST['hp'] ?? '')?>" required>
<div class="invalid-feedback">Nomor HP harus diisi</div>
</div>
<div class="mb-3">
<label for="file_surat" class="form-label">Dokumen Pendukung (Opsional):</label>
<div class="file-upload" onclick="document.getElementById('file_surat').click()">
<i class="fas fa-file-upload"></i>
<p class="mb-0">Klik di sini untuk upload file pendukung</p>
<small class="text-muted">Format: PDF, JPG, PNG, DOC/DOCX (Max: 5MB)</small>
</div>
<input type="file" class="form-control" id="file_surat" name="file_surat" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="display: none;" onchange="showFileName(this)">
<div id="file_name" class="form-text mt-2" style="display: none;"></div>
</div>
<div class="mb-3">
<label for="atasan" class="form-label">Atasan Langsung:</label>
<input type="text" class="form-control" id="atasan" name="atasan" value="<?=htmlspecialchars($_POST['atasan'] ?? $user_data['atasan_langsung'] ?? $user_data['jabatan'])?>" required>
<div class="invalid-feedback">Atasan langsung harus diisi</div>
</div>
<div class="mb-3">
<label for="pejabat" class="form-label">Pejabat Berwenang:</label>
<input type="text" class="form-control" id="pejabat" name="pejabat" value="<?=htmlspecialchars($_POST['pejabat'] ?? $user_data['pejabat_berwenang'] ?? 'Ketua Pengadilan Agama Sendawar')?>" required>
<div class="invalid-feedback">Pejabat berwenang harus diisi</div>
</div>
<div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
<button type="button" class="btn btn-preview me-md-2" onclick="previewSurat()">
<i class="fas fa-eye me-1"></i>Preview Surat
</button>
<a href="dashboard.php" class="btn btn-outline-secondary me-md-2">
<i class="fas fa-arrow-left me-1"></i>Batal
</a>
<button type="submit" name="simpan" class="btn btn-submit" onclick="return confirm('Pastikan semua data sudah benar sebelum diajukan. Apakah Anda yakin ingin mengajukan cuti ini?')">
<i class="fas fa-paper-plane me-1"></i>Ajukan Cuti
</button>
</div>
</form>
</div>
<div class="preview-container" id="previewSurat">
<div class="preview-header">
<h5 class="mb-0"><i class="fas fa-eye me-2"></i>Preview Surat Cuti</h5>
</div>
<div class="preview-content" id="previewContent">
<!-- Akan diisi oleh JavaScript -->
</div>
<div class="text-end mt-3">
<button class="btn btn-sm btn-outline-secondary" onclick="closePreview()">Tutup Preview</button>
</div>
</div>
<div class="card mt-4">
<div class="alert alert-info mb-0">
<i class="fas fa-info-circle me-2"></i>
<strong>Petunjuk Pengajuan Cuti:</strong>
<ul class="mb-0 mt-2">
<li>Mohon ajukan cuti minimal 3 hari kerja sebelum tanggal mulai cuti</li>
<li>Pastikan alamat dan nomor telepon selama cuti selalu aktif</li>
<li>Setelah disetujui, Anda dapat mencetak surat izin cuti di menu Riwayat Cuti</li>
<li>Untuk cuti sakit, lampirkan surat keterangan dokter sebagai dokumen pendukung</li>
</ul>
</div>
</div>
<script>
// Set jenis_id saat dropdown berubah
function setJenisId(selectElement) {
    document.getElementById('jenis_id').value = selectElement.options[selectElement.selectedIndex].getAttribute('data-id');
}

function hitungLama() {
    const mulai = document.getElementById('mulai');
    const selesai = document.getElementById('selesai');
    const lama = document.getElementById('lama');
    const calculationDetail = document.getElementById('calculationDetail');
    const detailList = document.getElementById('detailList');
    
    if (mulai.value && selesai.value) {
        const startDate = new Date(mulai.value);
        const endDate = new Date(selesai.value);
        
        if (endDate < startDate) {
            alert('Tanggal selesai tidak boleh lebih awal dari tanggal mulai!');
            selesai.value = '';
            lama.value = '';
            calculationDetail.style.display = 'none';
            return;
        }
        
        // Show calculation detail
        calculationDetail.style.display = 'block';
        detailList.innerHTML = '';
        
        // Kirim data via POST (perbaikan utama)
        const formData = new FormData();
        formData.append('mulai', mulai.value);
        formData.append('selesai', selesai.value);
        
        fetch('../config/hitung_hari_kerja.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                lama.value = data.hari_kerja + ' hari';
                
                // Display calculation details
                let html = '';
                data.detail.forEach(item => {
                    const statusClass = item.status === 'KERJA' ? 'kerja-hari' : 'libur-hari';
                    const icon = item.status === 'KERJA' ? '<i class="fas fa-check-circle text-success me-1"></i>' : '<i class="fas fa-times-circle text-danger me-1"></i>';
                    
                    html += `<li class="${statusClass}">${icon} ${item.tanggal} (${item.hari})`;
                    if (item.keterangan) {
                        html += ` - ${item.keterangan}`;
                    }
                    html += `</li>`;
                });
                detailList.innerHTML = html;
            } else {
                calculationDetail.style.display = 'none';
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            calculationDetail.style.display = 'none';
            alert('Terjadi kesalahan saat menghitung hari kerja. Silakan coba lagi.');
        });
    } else {
        calculationDetail.style.display = 'none';
    }
}

function showFileName(input) {
    const fileName = document.getElementById('file_name');
    if (input.files.length > 0) {
        fileName.textContent = 'File terpilih: ' + input.files[0].name;
        fileName.style.display = 'block';
    } else {
        fileName.style.display = 'none';
    }
}

function previewSurat() {
    const jenis = document.getElementById('jenis').value;
    const mulai = document.getElementById('mulai').value;
    const selesai = document.getElementById('selesai').value;
    const lama = document.getElementById('lama').value;
    const alasan = document.getElementById('alasan').value;
    const alamat = document.getElementById('alamat').value;
    const hp = document.getElementById('hp').value;
    const atasan = document.getElementById('atasan').value;
    const pejabat = document.getElementById('pejabat').value;
    
    if (!jenis || !mulai || !selesai || !alasan || !alamat || !hp || !atasan || !pejabat) {
        alert('Silakan lengkapi semua form terlebih dahulu');
        return;
    }
    
    if (!lama || lama.includes('Akan dihitung')) {
        alert('Silakan hitung terlebih dahulu lama cuti Anda');
        return;
    }
    
    const previewContent = document.getElementById('previewContent');
    const previewContainer = document.getElementById('previewSurat');
    
    // Format tanggal Indonesia
    const formatTanggal = (tanggal) => {
        const date = new Date(tanggal);
        const hari = date.getDate();
        const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][date.getMonth()];
        const tahun = date.getFullYear();
        return `${hari} ${bulan} ${tahun}`;
    };
    
    previewContent.innerHTML = `
    <div class="border p-4 mb-4">
        <div class="text-center mb-4">
            <h4 class="fw-bold text-success">PENGADILAN AGAMA SENDAWAR</h4>
            <p class="mb-0">Kelas I B</p>
        </div>
        <p class="mb-3"><strong>Nomor:</strong> [Akan diisi setelah disetujui]</p>
        <h5 class="text-center fw-bold mb-4">SURAT PERMOHONAN CUTI</h5>
        <p class="mb-3">Yang bertanda tangan di bawah ini:</p>
        <table class="table table-borderless mb-4">
            <tr>
                <td width="30%">Nama</td>
                <td width="5%">:</td>
                <td><?= htmlspecialchars($_SESSION['nama']) ?></td>
            </tr>
            <tr>
                <td>NIP</td>
                <td>:</td>
                <td><?= htmlspecialchars($user_data['nip']) ?></td>
            </tr>
            <tr>
                <td>Jabatan</td>
                <td>:</td>
                <td><?= htmlspecialchars($user_data['jabatan']) ?></td>
            </tr>
        </table>
        <p class="mb-3">Dengan ini mengajukan permohonan cuti dengan ketentuan sebagai berikut:</p>
        <table class="table table-borderless mb-4">
            <tr>
                <td width="30%">Jenis Cuti</td>
                <td width="5%">:</td>
                <td>${jenis}</td>
            </tr>
            <tr>
                <td>Periode Cuti</td>
                <td>:</td>
                <td>${formatTanggal(mulai)} s/d ${formatTanggal(selesai)}</td>
            </tr>
            <tr>
                <td>Lama Cuti</td>
                <td>:</td>
                <td>${lama}</td>
            </tr>
            <tr>
                <td>Alasan Cuti</td>
                <td>:</td>
                <td>${alasan}</td>
            </tr>
        </table>
        <p class="mb-3">Alamat selama cuti: ${alamat}</p>
        <p class="mb-3">Nomor telepon yang dapat dihubungi selama cuti: ${hp}</p>
        <p class="mb-3">Demikian permohonan cuti ini diajukan untuk dapat diproses lebih lanjut. Atas perhatian dan persetujuannya, saya ucapkan terima kasih.</p>
        <div class="text-end mt-5">
            <p class="mb-0">Sendawar, ${formatTanggal(new Date().toISOString().split('T')[0])}</p>
            <p class="mb-4">Pemohon,</p>
            <div style="height: 50px; border-bottom: 1px solid #000; width: 200px; margin: 0 auto;"></div>
            <p class="mb-0"><strong><?= htmlspecialchars($_SESSION['nama']) ?></strong></p>
        </div>
    </div>
    <div class="alert alert-warning mb-0">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Perhatian:</strong> Ini adalah preview surat permohonan. Surat resmi akan dibuat setelah pengajuan disetujui oleh pimpinan.
    </div>
    `;
    previewContainer.style.display = 'block';
    previewContainer.scrollIntoView({ behavior: 'smooth' });
}

function closePreview() {
    document.getElementById('previewSurat').style.display = 'none';
}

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
        form.classList.add('was-validated')
    }, false)
})
})()

// Session timeout warning
let sessionTimeout;
function resetSessionTimer() {
    clearTimeout(sessionTimeout);
    sessionTimeout = setTimeout(function() {
        alert('Sesi Anda akan berakhir dalam 1 menit. Silakan simpan data Anda sebelum sesi berakhir.');
    }, 14 * 60 * 1000); // 14 menit
}

// Reset timer saat ada aktivitas
document.addEventListener('mousemove', resetSessionTimer);
document.addEventListener('keypress', resetSessionTimer);
resetSessionTimer();

// Auto-save form data to localStorage
const formFields = ['jenis', 'mulai', 'selesai', 'alasan', 'alamat', 'hp', 'atasan', 'pejabat'];
formFields.forEach(field => {
    const element = document.getElementById(field);
    if (element) {
        element.addEventListener('change', function() {
            localStorage.setItem(`cuti_${field}`, this.value);
        });
        // Load saved data
        const savedValue = localStorage.getItem(`cuti_${field}`);
        if (savedValue && !element.value) {
            element.value = savedValue;
        }
    }
});

// Set jenis_id on page load if needed
document.addEventListener('DOMContentLoaded', function() {
    const jenisSelect = document.getElementById('jenis');
    const jenisIdInput = document.getElementById('jenis_id');
    
    // If jenis_id is empty but jenis is selected, set it from the dropdown
    if (!jenisIdInput.value && jenisSelect.value) {
        const selectedOption = jenisSelect.options[jenisSelect.selectedIndex];
        if (selectedOption && selectedOption.getAttribute('data-id')) {
            jenisIdInput.value = selectedOption.getAttribute('data-id');
        }
    }
});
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