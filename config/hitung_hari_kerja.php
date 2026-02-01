<?php
// File: C:\xampp\htdocs\cuti-pa-sendawar\config\hitung_hari_kerja.php

// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database configuration
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mulai = $_POST['mulai'] ?? '';
    $selesai = $_POST['selesai'] ?? '';
    
    if (empty($mulai) || empty($selesai)) {
        echo json_encode(['success' => false, 'message' => 'Tanggal mulai dan selesai harus diisi']);
        exit;
    }
    
    // Ambil data hari libur dari database
    $tahun_sekarang = date('Y', strtotime($mulai));
    $tahun_depan = date('Y', strtotime($selesai));
    $result_libur = $conn->query("SELECT tanggal, keterangan, tipe FROM hari_libur WHERE YEAR(tanggal) IN ($tahun_sekarang, $tahun_depan) ORDER BY tanggal ASC");
    
    if (!$result_libur) {
        echo json_encode(['success' => false, 'message' => 'Gagal mengambil data hari libur: ' . $conn->error]);
        exit;
    }
    
    $hari_libur = [];
    while ($row = $result_libur->fetch_assoc()) {
        $hari_libur[] = $row;
    }
    
    // Hitung hari kerja
    $start = new DateTime($mulai);
    $end = new DateTime($selesai);
    $end->modify('+1 day'); // +1 hari agar tanggal selesai termasuk dalam perhitungan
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
    
    echo json_encode([
        'success' => true,
        'hari_kerja' => $hari_kerja,
        'detail' => $detail
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

// Tutup koneksi database
$conn->close();
?>