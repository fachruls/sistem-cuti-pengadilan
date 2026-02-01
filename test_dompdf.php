<?php
// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Pastikan path ke vendor benar
$vendorPath = __DIR__ . '/vendor/autoload.php';
if (!file_exists($vendorPath)) {
    die('<h1>Error: Vendor tidak ditemukan!</h1>
        <p>Harap jalankan perintah berikut di folder proyek:</p>
        <pre>composer require dompdf/dompdf</pre>
        <p>Atau unduh manual dari <a href="https://github.com/dompdf/dompdf/releases">dompdf GitHub</a></p>');
}

require_once $vendorPath;

use Dompdf\Dompdf;
use Dompdf\Options;

// Konfigurasi DOMPDF
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('chroot', __DIR__);
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');

// Buat instance DOMPDF
$dompdf = new Dompdf($options);
$dompdf->setPaper('A4', 'portrait');

// Define variables for dynamic content
$dompdf_version = defined('DOMPDF_VERSION') ? DOMPDF_VERSION : 'Tidak terdeteksi';
$php_version = phpversion();
$server_software = $_SERVER['SERVER_SOFTWARE'];
$document_root = $_SERVER['DOCUMENT_ROOT'];
$current_date = date('d-m-Y H:i:s');
$current_year = date('Y');

// Gunakan HEREDOC untuk HTML (menghindari masalah escaping)
$html = <<<EOT
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            margin: 40px;
            line-height: 1.6;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .logo {
            width: 80px;
            height: 80px;
            border: 2px solid #0f6b3d;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
        }
        .logo i {
            font-size: 48px;
            color: #0f6b3d;
        }
        .title {
            font-size: 22px;
            font-weight: bold;
            color: #0f6b3d;
            margin: 10px 0;
        }
        .subtitle {
            font-size: 16px;
            margin: 5px 0;
        }
        .content {
            margin: 30px 0;
        }
        .success {
            color: #28a745;
            font-weight: bold;
            font-size: 24px;
            text-align: center;
            margin: 40px 0;
        }
        .info {
            background: #e7f3ff;
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin: 20px 0;
            border-radius: 0 4px 4px 0;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            font-style: italic;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <i class="fas fa-balance-scale"></i>
        </div>
        <div class="title">PENGADILAN AGAMA SENDAWAR</div>
        <div class="subtitle">Kelas I B</div>
        <div class="subtitle">Jl. Raja Alam No. 17, Sendawar</div>
    </div>
    
    <div class="content">
        <h1 style="text-align: center; color: #0f6b3d; text-decoration: underline;">DOMPDF TEST BERHASIL</h1>
        
        <div class="success">
            ✅ DOMPDF BERHASIL DIINSTAL DAN DIKONFIGURASI!
        </div>
        
        <div class="info">
            <strong>Informasi Sistem:</strong>
            <ul>
                <li><strong>DOMPDF Version:</strong> $dompdf_version
                </li>
                <li><strong>PHP Version:</strong> $php_version
                </li>
                <li><strong>Server Software:</strong> $server_software
                </li>
                <li><strong>Document Root:</strong> $document_root
                </li>
            </ul>
        </div>
        
        <p style="text-align: justify;">
            Jika Anda melihat teks ini dalam format PDF, berarti instalasi DOMPDF telah berhasil. 
            Sistem Cuti Pengadilan Agama Sendawar siap untuk menggenerate surat cuti dalam format PDF.
        </p>
        
        <p style="text-align: justify;">
            <strong>Ceklist Instalasi DOMPDF:</strong>
            <ul>
                <li>✓ Composer telah menginstal package dompdf/dompdf</li>
                <li>✓ File autoload tersedia di vendor/autoload.php</li>
                <li>✓ Ekstensi PHP yang diperlukan telah aktif (gd, mbstring, dll)</li>
                <li>✓ Permission folder fonts sudah diatur dengan benar</li>
            </ul>
        </p>
    </div>
    
    <div class="footer">
        Dibuat pada: $current_date
        <br>
        Sistem Cuti Pengadilan Agama Sendawar © $current_year
    </div>
</body>
</html>
EOT;

// Load HTML ke DOMPDF
$dompdf->loadHtml($html);

// Render PDF
$dompdf->render();

// Output hasil
$filename = "test_dompdf_" . date('Ymd_His') . ".pdf";
$dompdf->stream($filename, array('Attachment' => false));
?>