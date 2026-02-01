<?php
// File template yang dipakai oleh cetak_surat.php
// Tidak perlu diakses langsung

// Constants for archive number format
const ARCHIVE_PREFIX = 'CUTI/PAS/';
$current_year = date('Y');

// Validate and sanitize cuti_id
$cuti_id = isset($cuti_id) && is_numeric($cuti_id) ? (int)$cuti_id : 0;
?>
<style>
    @page {
        margin: 2cm;
    }
    
    body {
        font-family: 'Times New Roman', Times, serif;
        margin: 40px;
        color: #000;
        line-height: 1.6;
    }
    
    .kop-surat {
        text-align: center;
        border-bottom: 3px double #000;
        padding-bottom: 15px;
        margin-bottom: 25px;
    }
    
    .logo-institusi {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 10px;
        border: 2px solid #0f6b3d;
    }
    
    .logo-institusi img {
        width: 60px;
        height: 60px;
        object-fit: cover;
    }
    
    .nama-institusi {
        font-weight: bold;
        font-size: 18px;
        color: #0f6b3d;
        margin: 5px 0;
    }
    
    .alamat-institusi {
        font-size: 14px;
        margin: 3px 0;
    }
    
    .nomor-surat {
        text-align: left;
        margin: 20px 0 5px;
        font-weight: bold;
    }
    
    .judul-surat {
        text-align: center;
        font-weight: bold;
        font-size: 18px;
        text-decoration: underline;
        margin: 25px 0 20px;
        color: #0f6b3d;
    }
    
    .isi-surat {
        text-align: justify;
        margin: 25px 0;
        text-indent: 30px;
        line-height: 1.8;
    }
    
    .tanda-tangan {
        margin-top: 50px;
        text-align: right;
    }
    
    .nama-pejabat {
        font-weight: bold;
        margin-top: 60px;
    }
    
    .nomor-arsip {
        margin-top: 30px;
        font-style: italic;
        text-align: center;
        color: #666;
    }
</style>

<div class="surat-content" id="surat-content">
    <div class="kop-surat">
        <div class="logo-institusi">
            <?php if (file_exists(__DIR__ . '/../assets/img/logo.png')): ?>
                <img src="file://<?= realpath(__DIR__ . '/../assets/img/logo.png') ?>" alt="Logo">
            <?php else: ?>
                <i class="fas fa-balance-scale" style="font-size: 36px; color: #0f6b3d;"></i>
            <?php endif; ?>
        </div>
        <div class="nama-institusi">PENGADILAN AGAMA SENDAWAR</div>
        <div class="alamat-institusi">Kelas I B</div>
        <div class="alamat-institusi">Jl. Raja Alam No. 17, Sendawar, Kabupaten Mahakam Ulu</div>
        <div class="alamat-institusi">Kalimantan Timur 75765</div>
        <div class="alamat-institusi">Website: pa-sendawar.go.id | Email: info@pa-sendawar.go.id</div>
    </div>
    
    <div class="nomor-surat">Nomor: <?= $nomor_surat ?></div>
    
    <div class="judul-surat">SURAT IZIN CUTI</div>
    
    <div class="isi-surat">
        <p>Yang bertanda tangan di bawah ini:</p>
        
        <table style="width: 100%; margin: 15px 0;">
            <tr>
                <td width="30%">Nama</td>
                <td width="5%">:</td>
                <td width="65%"><strong><?= $cuti['nama_pimpinan'] ?></strong></td>
            </tr>
            <tr>
                <td>Jabatan</td>
                <td>:</td>
                <td><strong><?= $cuti['jabatan_pimpinan'] ?></strong></td>
            </tr>
            <tr>
                <td>NIP</td>
                <td>:</td>
                <td><?= $cuti['nip_pimpinan'] ?></td>
            </tr>
            <tr>
                <td>Unit Kerja</td>
                <td>:</td>
                <td>Pengadilan Agama Sendawar</td>
            </tr>
        </table>
        
        <p>Dengan ini memberikan izin cuti kepada:</p>
        
        <table style="width: 100%; margin: 15px 0;">
            <tr>
                <td width="30%">Nama</td>
                <td width="5%">:</td>
                <td width="65%"><strong><?= $cuti['nama_pegawai'] ?></strong></td>
            </tr>
            <tr>
                <td>NIP</td>
                <td>:</td>
                <td><?= $cuti['nip'] ?></td>
            </tr>
            <tr>
                <td>Jabatan</td>
                <td>:</td>
                <td><?= $cuti['jabatan'] ?></td>
            </tr>
            <tr>
                <td>Golongan</td>
                <td>:</td>
                <td><?= $cuti['golongan'] ?></td>
            </tr>
            <tr>
                <td>Unit Kerja</td>
                <td>:</td>
                <td><?= $cuti['unit_kerja'] ?></td>
            </tr>
        </table>
        
        <p>Berdasarkan permohonan cuti tanggal <strong><?= format_tanggal_indonesia($cuti['tanggal_usulan']) ?></strong>, 
        dengan jenis cuti <strong><?= $cuti['jenis_cuti'] ?></strong>, 
        dan alasan cuti <strong><?= $cuti['alasan'] ?></strong>, 
        memberikan izin cuti selama <strong><?= $cuti['lama'] ?> (<?= terbilang($cuti['lama']) ?>) hari kerja</strong>, 
        terhitung mulai tanggal <strong><?= format_tanggal_indonesia($cuti['tanggal_mulai']) ?></strong> 
        sampai dengan tanggal <strong><?= format_tanggal_indonesia($cuti['tanggal_selesai']) ?></strong>.</p>
        
        <p>Demikian surat izin cuti ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>
    </div>
    
    <div class="tanda-tangan">
        <div style="margin-bottom: 40px;">
            <?php if (file_exists(__DIR__ . '/../assets/img/ttd.png')): ?>
                <img src="file://<?= realpath(__DIR__ . '/../assets/img/ttd.png') ?>" alt="Tanda Tangan" style="width: 200px; height: 80px;">
            <?php endif; ?>
        </div>
        <div class="nama-pejabat" style="text-decoration: underline;">
            <?= $cuti['nama_pimpinan'] ?>
        </div>
        <div class="nip">NIP. <?= $cuti['nip_pimpinan'] ?></div>
    </div>
    
    <div class="tembusan">
        <p>Tembusan:</p>
        <ol>
            <li>Yth. Ketua Pengadilan Tinggi Agama Kalimantan Timur di Samarinda;</li>
            <li>Yth. Ketua Mahkamah Agung RI di Jakarta;</li>
            <li>Yth. Kepala Badan Kepegawaian Negara Republik Indonesia di Jakarta;</li>
            <li> Arsip.</li>
        </ol>
    </div>
    
    <div class="nomor-arsip">Nomor Arsip: <?= ARCHIVE_PREFIX . $current_year . '/' . htmlspecialchars($cuti_id) ?></div>
</div>