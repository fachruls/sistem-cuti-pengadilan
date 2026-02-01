<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';

function kirim_email($to, $name, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';     // Ganti dengan SMTP server Anda
        $mail->SMTPAuth   = true;
        $mail->Username   = 'notifikasi.pa.sendawar@gmail.com';
        $mail->Password   = 'eupz ptdi ticp qqqz';            
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('notifikasi@pa-sendawar.go.id', 'Sistem Cuti PA Sendawar');
        $mail->addAddress($to, $name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        error_log("Email gagal dikirim ke: $to, Subjek: $subject");
        return false;
    }
}

function template_notifikasi($judul, $pesan, $nama_penerima, $detail = []) {
    $today = date('d-m-Y H:i');
    
    $detail_html = '';
    if (!empty($detail)) {
        $detail_html = '<div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0;">
            <h4 style="color: #0f6b3d; margin-bottom: 10px;">Detail Pengajuan:</h4>
            <ul style="margin: 0; padding-left: 20px;">
                <li style="margin-bottom: 5px;"><strong>Nama Pegawai:</strong> ' . htmlspecialchars($detail['nama_pegawai']) . '</li>
                <li style="margin-bottom: 5px;"><strong>NIP:</strong> ' . htmlspecialchars($detail['nip']) . '</li>
                <li style="margin-bottom: 5px;"><strong>Jabatan:</strong> ' . htmlspecialchars($detail['jabatan']) . '</li>
                <li style="margin-bottom: 5px;"><strong>Jenis Cuti:</strong> ' . htmlspecialchars($detail['jenis_cuti']) . '</li>
                <li style="margin-bottom: 5px;"><strong>Tanggal:</strong> ' . htmlspecialchars($detail['tanggal']) . '</li>
                <li style="margin-bottom: 5px;"><strong>Lama:</strong> ' . htmlspecialchars($detail['lama']) . ' hari</li>';
                
        if (!empty($detail['alasan'])) {
            $detail_html .= '<li style="margin-bottom: 5px;"><strong>Alasan:</strong> ' . nl2br(htmlspecialchars($detail['alasan'])) . '</li>';
        }
        
        if (!empty($detail['status'])) {
            $status_color = $detail['status'] == 'Disetujui' ? '#28a745' : '#dc3545';
            $detail_html .= '<li style="margin-bottom: 5px;"><strong>Status:</strong> <span style="color: ' . $status_color . '; font-weight: bold;">' . htmlspecialchars($detail['status']) . '</span></li>';
        }
        
        $detail_html .= '</ul>
        </div>';
    }
    
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body {
                font-family: Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                max-width: 600px;
                margin: 0 auto;
                padding: 20px;
            }
            .header {
                background: #0f6b3d;
                color: white;
                padding: 20px;
                text-align: center;
                border-radius: 8px 8px 0 0;
            }
            .content {
                background: white;
                padding: 25px;
                border: 1px solid #e9ecef;
                border-top: none;
                border-radius: 0 0 8px 8px;
            }
            .footer {
                text-align: center;
                margin-top: 20px;
                color: #6c757d;
                font-size: 12px;
            }
            .btn {
                display: inline-block;
                background: #0f6b3d;
                color: white;
                text-decoration: none;
                padding: 10px 20px;
                border-radius: 4px;
                margin: 15px 0;
            }
            .status-disetujui {
                color: #28a745;
                font-weight: bold;
            }
            .status-ditolak {
                color: #dc3545;
                font-weight: bold;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h2>Pengadilan Agama Sendawar</h2>
            <p>Sistem Pengajuan Cuti Pegawai</p>
        </div>
        
        <div class="content">
            <h3>Halo, ' . htmlspecialchars($nama_penerima) . '</h3>
            <h2 style="color: #0f6b3d; border-bottom: 2px solid #0f6b3d; padding-bottom: 5px;">' . $judul . '</h2>
            <p>' . $pesan . '</p>
            
            ' . $detail_html . '
            
            <div style="margin-top: 25px; padding-top: 15px; border-top: 1px solid #e9ecef;">
                <p>Untuk informasi lebih lanjut, silakan login ke sistem cuti:</p>
                <a href="http://localhost/cuti-pa-sendawar" class="btn">Login ke Sistem Cuti</a>
            </div>
        </div>
        
        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem. Mohon tidak membalas email ini.</p>
            <p>&copy; ' . date('Y') . ' Pengadilan Agama Sendawar - Mahkamah Agung RI</p>
            <p>Dikirim pada: ' . $today . '</p>
        </div>
    </body>
    </html>
    ';
}
?>