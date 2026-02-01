<?php
include "../config/database.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Cek apakah pegawai ini memiliki data cuti
    $cuti_check = mysqli_query($conn, "SELECT COUNT(*) as total FROM cuti WHERE user_id = $id");
    $result = mysqli_fetch_assoc($cuti_check);
    
    if ($result['total'] > 0) {
        // Jika memiliki data cuti, berikan pesan error
        $_SESSION['error_message'] = "Pegawai ini tidak dapat dihapus karena memiliki data cuti yang terkait.";
        header("Location: data_pegawai.php");
        exit;
    }
    
    // Hapus data pegawai
    $query = "DELETE FROM users WHERE id = $id AND role IN ('pegawai', 'pimpinan')";
    $result = mysqli_query($conn, "$query");
    
    if ($result && mysqli_affected_rows($conn) > 0) {
        $_SESSION['success_message'] = "Data pegawai berhasil dihapus!";
    } else {
        $_SESSION['error_message'] = "Gagal menghapus data pegawai atau data tidak ditemukan.";
    }
    
    header("Location: data_pegawai.php");
    exit;
} else {
    header("Location: data_pegawai.php");
    exit;
}
?>