<?php
session_start();
// Load autoloader Composer
require_once __DIR__ . '/../vendor/autoload.php';

// Include database configuration
require_once __DIR__ . '/../config/database.php';

// Cek login
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pegawai') {
    die("<h3 style='text-align:center;color:#dc3545;'>Akses ditolak.</h3>");
}

// Validasi ID cuti
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("<h3 style='text-align:center;color:#dc3545;'>ID cuti tidak valid!</h3>");
}
$cuti_id = (int)$_GET['id'];

// Ambil data cuti + pegawai
$sql = "SELECT c.*, u.nama, u.nip, u.jabatan, u.golongan, u.unit_kerja 
        FROM cuti c 
        JOIN users u ON c.user_id = u.id 
        WHERE c.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $cuti_id);
$stmt->execute();
$result = $stmt->get_result();
$cuti = $result->fetch_assoc();

if (!$cuti) {
    die("<h3 style='text-align:center;color:#dc3545;'>Data cuti tidak ditemukan!</h3>");
}

if ($cuti['user_id'] != $_SESSION['user_id']) {
    die("<h3 style='text-align:center;color:#dc3545;'>Anda tidak berhak mengakses surat ini.</h3>");
}

if ($cuti['status'] !== 'Disetujui') {
    die("<h3 style='text-align:center;color:#dc3545;'>Surat hanya bisa dicetak setelah disetujui.</h3>");
}

// Format tanggal Indonesia
function format_tanggal_indonesia($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $tgl = strtotime($tanggal);
    return date('d', $tgl) . ' ' . $bulan[date('n', $tgl)] . ' ' . date('Y', $tgl);
}

// Generate HTML untuk PDF
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 3px double #000; padding-bottom: 15px; }
        .header h1 { font-size: 14px; font-weight: bold; margin: 3px 0; }
        .header h2 { font-size: 16px; font-weight: bold; margin: 3px 0; text-transform: uppercase; }
        .header h3 { font-size: 14px; font-weight: bold; margin: 3px 0; }
        .form-number { text-align: left; font-weight: bold; margin: 15px 0; }
        .form-title { text-align: center; font-weight: bold; font-size: 16px; margin: 15px 0; text-decoration: underline; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        table th, table td { border: 1px solid #000; padding: 5px 8px; text-align: left; vertical-align: top; }
        table th { font-weight: bold; background-color: #f5f5f5; }
        .section-title { font-weight: bold; margin: 15px 0 8px; font-size: 14px; }
        .signature-area { margin-top: 25px; text-align: center; }
        .signature-box { border: 1px solid #000; min-height: 60px; margin-top: 10px; position: relative; }
        .signature-title { position: absolute; top: 5px; left: 10px; font-weight: bold; font-size: 13px; }
        .notes { margin-top: 20px; font-size: 12px; border-top: 1px solid #000; padding-top: 10px; }
        .notes p { margin: 3px 0; }
        .date-location { text-align: right; font-weight: bold; margin: 10px 0; }
        .recipient { margin: 15px 0; }
        .recipient p { margin: 3px 0; }
    </style>
</head>
<body>
    <!-- Konten HTML formulir cuti seperti sebelumnya -->
    <div class="container">
        <div class="header">
            <h1>SURAT EDARAN SEKRETARIS MAHKAMAH AGUNG</h1>
            <h2>REPUBLIK INDONESIA</h2>
            <h3>NOMOR 13 TAHUN 2019</h3>
            <p>Tentang</p>
            <p>PETUNJUK PELAKSANAAN PERATURAN PEMERINTAH NOMOR 11 TAHUN 2021</p>
            <p>TENTANG MANAJEMEN PNS DAN PERATURAN PEMERINTAH NOMOR 12 TAHUN 2021</p>
            <p>TENTANG JENIS-JENIS CUTI PEGAWAI NEGERI SIPIL</p>
        </div>
        
        <div class="date-location">Sendawar, <?= format_tanggal_indonesia(date('Y-m-d')) ?></div>
        
        <div class="recipient">
            <p><strong>Yth.</strong></p>
            <p><strong>Ketua Pengadilan Agama Sendawar</strong></p>
            <p><strong>di -</strong></p>
            <p><strong>Sendawar</strong></p>
        </div>
        
        <div class="form-number">NOMOR : &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/KPA.W17-A12/KP.05.3/XI/2025</div>
        
        <div class="form-title">FORMULIR PERMINTAAN DAN PEMBERIAN CUTI</div>
        
        <!-- Sisa konten formulir... -->
        <div class="section-title">I. DATA PEGAWAI</div>
        <table>
            <tr><th>NAMA</th><td colspan="3"><?= htmlspecialchars($cuti['nama']) ?></td></tr>
            <tr><th>NIP</th><td colspan="3"><?= htmlspecialchars($cuti['nip']) ?></td></tr>
            <tr><th>JABATAN</th><td colspan="3"><?= htmlspecialchars($cuti['jabatan']) ?></td></tr>
            <tr><th>GOL. RUANG</th><td colspan="3"><?= htmlspecialchars($cuti['golongan']) ?></td></tr>
            <tr><th>UNIT KERJA</th><td colspan="3">PENGADILAN AGAMA SENDAWAR</td></tr>
            <tr><th>MASA KERJA</th><td colspan="3"><?= htmlspecialchars($cuti['masa_kerja'] ?? '0 tahun 0 bulan') ?></td></tr>
        </table>
        
        <!-- Lanjutkan sisa tabel formulir... -->
        <div class="section-title">II. JENIS CUTI YANG DIAMBIL**</div>
        <table>
            <tr><td width="5%">1.</td><td width="40%">CUTI TAHUNAN</td><td width="5%">&nbsp;</td><td width="5%">2.</td><td width="40%">CUTI BESAR</td><td width="5%">&nbsp;</td></tr>
            <tr><td>3.</td><td>CUTI SAKIT</td><td>&nbsp;</td><td>4.</td><td>CUTI MELAHIRKAN</td><td>&nbsp;</td></tr>
            <tr><td>5.</td><td>CUTI KARENA ALASAN PENTING</td><td>&nbsp;</td><td>6.</td><td>CUTI DI LUAR TANGGUNGAN NEGARA</td><td>&nbsp;</td></tr>
        </table>
        
        <div class="section-title">III. ALASAN CUTI</div>
        <div style="height: 40px; border: 1px solid #000; margin: 10px 0;"></div>
        
        <div class="section-title">IV. LAMANYA CUTI</div>
        <div style="margin-bottom: 10px;">
            <label>Selama</label>
            <div style="display: inline-block; width: 200px; height: 20px; border: 1px solid #000; margin-left: 10px;"></div> 
            <span style="margin-left: 10px;">Hari/Bulan/Tahun*</span>
        </div>
        <div>
            <label>Mulai Tanggal</label>
            <div style="display: flex; gap: 10px; margin-top: 5px;">
                <div style="width: 45%; height: 20px; border: 1px solid #000;"></div>
                <span style="align-self: center;">s.d.</span>
                <div style="width: 45%; height: 20px; border: 1px solid #000;"></div>
            </div>
        </div>
        
        <div class="section-title">V. CATATAN CUTI</div>
        <table>
            <tr><th width="5%">NO</th><th width="25%">JENIS CUTI</th><th width="10%">TAHUN</th><th width="10%">SISA</th><th width="30%">KETERANGAN</th><th width="20%">PARAF PETUGAS CUTI</th></tr>
            <tr><td>1.</td><td>CUTI TAHUNAN</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>2.</td><td>CUTI BESAR</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>3.</td><td>CUTI SAKIT</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>4.</td><td>CUTI MELAHIRKAN</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>5.</td><td>CUTI KARENA ALASAN PENTING</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>6.</td><td>CUTI DI LUAR TANGGUNGAN NEGARA</td><td></td><td></td><td></td><td></td></tr>
        </table>
        
        <div class="section-title">VI. ALAMAT SELAMA MENJALANKAN CUTI</div>
        <div style="height: 40px; border: 1px solid #000; margin: 10px 0;"></div>
        
        <div class="signature-area">
            <p><strong>Hormat saya,</strong></p>
            <div class="signature-box"><div class="signature-title">Pegawai,</div></div>
            <div><?= htmlspecialchars($cuti['nama']) ?></div>
            <div>NIP. <?= htmlspecialchars($cuti['nip']) ?></div>
        </div>
        
        <div class="section-title">VII. PERTIMBANGAN ATASAN LANGSUNG**</div>
        <div style="margin-bottom: 15px;">
            <span style="margin-right: 15px;">□ DISETUJUI</span>
            <span style="margin-right: 15px;">□ PERUBAHAN ****</span>
            <span style="margin-right: 15px;">□ DITANGGUHKAN ****</span>
            <span>□ TIDAK DISETUJUI ****</span>
        </div>
        <div class="signature-area">
            <div class="signature-box"><div class="signature-title">Atasan Langsung,</div></div>
            <div>ERIK ASWANDI, S.H.I.</div>
            <div>NIP. 197904142008051001</div>
        </div>
        
        <div class="section-title">VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI**</div>
        <div style="margin-bottom: 15px;">
            <span style="margin-right: 15px;">□ DISETUJUI</span>
            <span style="margin-right: 15px;">□ PERUBAHAN ****</span>
            <span style="margin-right: 15px;">□ DITANGGUHKAN ****</span>
            <span>□ TIDAK DISETUJUI ****</span>
        </div>
        <div class="signature-area">
            <div class="signature-box"><div class="signature-title">Ketua PA Sendawar,</div></div>
            <div>ERIK ASWANDI, S.H.I.</div>
            <div>NIP. 197904142008051001</div>
        </div>
        
        <div class="notes">
            <p><strong>Catatan :</strong></p>
            <p>* Coret yang tidak perlu</p>
            <p>** Pilih salah satu dengan memberi tanda centang (✓)</p>
            <p>*** diisi oleh pejabat yang menangani bidang kepegawaian sebelum PNS mengajukan Cuti</p>
            <p>**** diberi tanda centang dan alasannya</p>
        </div>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();

// Konfigurasi DOMPDF (INI YANG DIPERBAIKI)
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'Arial');

$dompdf = new Dompdf($options);
$dompdf->setPaper('A4', 'portrait');
$dompdf->loadHtml($html);
$dompdf->render();

$filename = "Formulir_Cuti_" . $cuti['nip'] . "_" . date('Ymd') . ".pdf";
$dompdf->stream($filename, ['Attachment' => true]);

$conn->close();
exit;
?>