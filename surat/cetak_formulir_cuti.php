<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Cek apakah user sudah login dan memiliki role pegawai
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pegawai') {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil data pegawai dari session
$user_id = $_SESSION['user_id'];
$sql_pegawai = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql_pegawai);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$pegawai = $result->fetch_assoc();

// Default values jika data tidak ditemukan
$nama = $pegawai['nama'] ?? 'NAMA PEGAWAI';
$nip = $pegawai['nip'] ?? 'NIP PEGAWAI';
$jabatan = $pegawai['jabatan'] ?? 'JABATAN PEGAWAI';
$gol_ruang = $pegawai['golongan'] ?? 'GOL/RUANG';
$unit_kerja = "PENGADILAN AGAMA SENDAWAR";
$masa_kerja = $pegawai['masa_kerja'] ?? '0 tahun 0 bulan';

$tanggal_sekarang = date('d F Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Permintaan dan Pemberian Cuti - Lampiran II SEMA No. 13 Tahun 2019</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style_formulir.css">
</head>
<body class="surat-resmi">
    <div class="container">
        <div class="header">
            <div class="logo">
                <span style="font-weight: bold; font-size: 18px;">MA</span>
            </div>
            <h1>SURAT EDARAN SEKRETARIS MAHKAMAH AGUNG</h1>
            <h2>REPUBLIK INDONESIA</h2>
            <h3>NOMOR 13 TAHUN 2019</h3>
            <p>Tentang</p>
            <p>PETUNJUK PELAKSANAAN PERATURAN PEMERINTAH NOMOR 11 TAHUN 2021</p>
            <p>TENTANG MANAJEMEN PNS DAN PERATURAN PEMERINTAH NOMOR 12 TAHUN 2021</p>
            <p>TENTANG JENIS-JENIS CUTI PEGAWAI NEGERI SIPIL</p>
        </div>
        
        <div class="date-location">
            Sendawar, <?= htmlspecialchars($tanggal_sekarang) ?>
        </div>
        
        <div class="recipient">
            <p><strong>Yth.</strong></p>
            <p><strong>Ketua Pengadilan Agama Sendawar</strong></p>
            <p><strong>di -</strong></p>
            <p><strong>Sendawar</strong></p>
        </div>
        
        <div class="form-number">NOMOR : &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/KPA.W17-A12/KP.05.3/XI/2025</div>
        
        <div class="form-title">FORMULIR PERMINTAAN DAN PEMBERIAN CUTI</div>
        
        <div class="section-title">I. DATA PEGAWAI</div>
        <table>
            <tr>
                <th>NAMA</th>
                <td colspan="3"><input type="text" class="form-control" value="<?= htmlspecialchars($nama) ?>" readonly></td>
            </tr>
            <tr>
                <th>NIP</th>
                <td colspan="3"><input type="text" class="form-control" value="<?= htmlspecialchars($nip) ?>" readonly></td>
            </tr>
            <tr>
                <th>JABATAN</th>
                <td colspan="3"><input type="text" class="form-control" value="<?= htmlspecialchars($jabatan) ?>" readonly></td>
            </tr>
            <tr>
                <th>GOL. RUANG</th>
                <td colspan="3"><input type="text" class="form-control" value="<?= htmlspecialchars($gol_ruang) ?>" readonly></td>
            </tr>
            <tr>
                <th>UNIT KERJA</th>
                <td colspan="3"><?= htmlspecialchars($unit_kerja) ?></td>
            </tr>
            <tr>
                <th>MASA KERJA</th>
                <td colspan="3"><input type="text" class="form-control" value="<?= htmlspecialchars($masa_kerja) ?>" readonly></td>
            </tr>
        </table>
        
        <div class="section-title">II. JENIS CUTI YANG DIAMBIL**</div>
        <table>
            <tr>
                <td width="5%">1.</td>
                <td width="40%">CUTI TAHUNAN</td>
                <td width="5%"><input type="checkbox" name="jenis_cuti" value="tahunan"></td>
                <td width="5%">2.</td>
                <td width="40%">CUTI BESAR</td>
                <td width="5%"><input type="checkbox" name="jenis_cuti" value="besar"></td>
            </tr>
            <tr>
                <td>3.</td>
                <td>CUTI SAKIT</td>
                <td><input type="checkbox" name="jenis_cuti" value="sakit"></td>
                <td>4.</td>
                <td>CUTI MELAHIRKAN</td>
                <td><input type="checkbox" name="jenis_cuti" value="melahirkan"></td>
            </tr>
            <tr>
                <td>5.</td>
                <td>CUTI KARENA ALASAN PENTING</td>
                <td><input type="checkbox" name="jenis_cuti" value="alasan_penting"></td>
                <td>6.</td>
                <td>CUTI DI LUAR TANGGUNGAN NEGARA</td>
                <td><input type="checkbox" name="jenis_cuti" value="luar_tanggungan"></td>
            </tr>
        </table>
        
        <div class="section-title">III. ALASAN CUTI</div>
        <textarea class="form-control" rows="3" readonly></textarea>
        
        <div class="section-title">IV. LAMANYA CUTI</div>
        <div style="margin-bottom: 10px;">
            <label>Selama</label>
            <input type="text" class="form-control" style="display: inline-block; width: 200px;" readonly> 
            <span style="margin-left: 10px;">Hari/Bulan/Tahun*</span>
        </div>
        <div>
            <label>Mulai Tanggal</label>
            <div style="display: flex; gap: 10px; margin-top: 5px;">
                <input type="text" class="form-control" style="width: 45%;" readonly>
                <span style="align-self: center;">s.d.</span>
                <input type="text" class="form-control" style="width: 45%;" readonly>
            </div>
        </div>
        
        <div class="section-title">V. CATATAN CUTI</div>
        <table>
            <tr>
                <th width="5%">NO</th>
                <th width="25%">JENIS CUTI</th>
                <th width="10%">TAHUN</th>
                <th width="10%">SISA</th>
                <th width="30%">KETERANGAN</th>
                <th width="20%">PARAF PETUGAS CUTI</th>
            </tr>
            <tr>
                <td>1.</td>
                <td>CUTI TAHUNAN</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>2.</td>
                <td>CUTI BESAR</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>3.</td>
                <td>CUTI SAKIT</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>4.</td>
                <td>CUTI MELAHIRKAN</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>5.</td>
                <td>CUTI KARENA ALASAN PENTING</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>6.</td>
                <td>CUTI DI LUAR TANGGUNGAN NEGARA</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        </table>
        
        <div class="section-title">VI. ALAMAT SELAMA MENJALANKAN CUTI</div>
        <textarea class="form-control" rows="2" readonly></textarea>
        
        <div class="signature-area">
            <p><strong>Hormat saya,</strong></p>
            <div class="signature-box">
                <div class="signature-title">Pegawai,</div>
            </div>
            <div class="signature-name"><?= htmlspecialchars($nama) ?></div>
            <div class="signature-nip">NIP. <?= htmlspecialchars($nip) ?></div>
        </div>
        
        <div class="section-title">VII. PERTIMBANGAN ATASAN LANGSUNG**</div>
        <div style="margin-bottom: 15px;">
            <label class="radio-group"><input type="radio" name="pertimbangan_atasan" value="disetujui" disabled> DISETUJUI</label>
            <label class="radio-group"><input type="radio" name="pertimbangan_atasan" value="perubahan" disabled> PERUBAHAN ****</label>
            <label class="radio-group"><input type="radio" name="pertimbangan_atasan" value="ditangguhkan" disabled> DITANGGUHKAN ****</label>
            <label class="radio-group"><input type="radio" name="pertimbangan_atasan" value="tidak_disetujui" disabled> TIDAK DISETUJUI ****</label>
        </div>
        <div class="signature-area">
            <div class="signature-box">
                <div class="signature-title">Atasan Langsung,</div>
            </div>
            <div class="signature-name">ERIK ASWANDI, S.H.I.</div>
            <div class="signature-nip">NIP. 197904142008051001</div>
        </div>
        
        <div class="section-title">VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI**</div>
        <div style="margin-bottom: 15px;">
            <label class="radio-group"><input type="radio" name="keputusan_pejabat" value="disetujui" disabled> DISETUJUI</label>
            <label class="radio-group"><input type="radio" name="keputusan_pejabat" value="perubahan" disabled> PERUBAHAN ****</label>
            <label class="radio-group"><input type="radio" name="keputusan_pejabat" value="ditangguhkan" disabled> DITANGGUHKAN ****</label>
            <label class="radio-group"><input type="radio" name="keputusan_pejabat" value="tidak_disetujui" disabled> TIDAK DISETUJUI ****</label>
        </div>
        <div class="signature-area">
            <div class="signature-box">
                <div class="signature-title">Ketua PA Sendawar,</div>
            </div>
            <div class="signature-name">ERIK ASWANDI, S.H.I.</div>
            <div class="signature-nip">NIP. 197904142008051001</div>
        </div>
        
        <div class="notes">
            <p><strong>Catatan :</strong></p>
            <p>* Coret yang tidak perlu</p>
            <p>** Pilih salah satu dengan memberi tanda centang (✓)</p>
            <p>*** diisi oleh pejabat yang menangani bidang kepegawaian sebelum PNS mengajukan Cuti</p>
            <p>**** diberi tanda centang dan alasannya</p>
        </div>
        
        <div class="form-footer">
            <p>Lampiran II Surat Edaran Sekretaris Mahkamah Agung RI Nomor 13 Tahun 2019</p>
            <p>Tanggal 6 Desember 2019</p>
        </div>
        
        <div class="btn-container no-print">
            <a href="download_surat_cuti.php?user_id=<?= $_SESSION['user_id'] ?>" class="btn btn-success" target="_blank">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Cetak Formulir
            </button>
            <a href="../pegawai/dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Hanya satu jenis cuti yang bisa dipilih
            const jenisCutiCheckboxes = document.querySelectorAll('input[name="jenis_cuti"]');
            jenisCutiCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    if (this.checked) {
                        jenisCutiCheckboxes.forEach(other => {
                            if (other !== this) {
                                other.checked = false;
                            }
                        });
                    }
                });
            });
            
            // Validasi form sederhana
            const inputs = document.querySelectorAll('input, textarea');
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.value.trim() === '' && this.hasAttribute('required')) {
                        this.style.borderColor = 'red';
                    } else {
                        this.style.borderColor = '#999';
                    }
                });
            });
        });
    </script>
</body>
</html>