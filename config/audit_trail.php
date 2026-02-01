<?php
/**
 * Fungsi untuk mencatat aktivitas sistem
 * @param int $user_id ID user yang melakukan aktivitas
 * @param string $action Jenis aktivitas (LOGIN, PENGAJUAN_CUTI, dll)
 * @param string $description Deskripsi detail aktivitas
 * @param mysqli $conn Koneksi database (opsional)
 */
function log_aktivitas($user_id, $action, $description, $conn = null) {
    global $conn;
    
    if (empty($user_id) || empty($action) || empty($description)) {
        return false;
    }
    
    // Jika koneksi tidak disediakan, gunakan global
    $connection = $conn ?: $GLOBALS['conn'];
    
    $username = $_SESSION['nama'] ?? 'Sistem';
    $role = $_SESSION['role'] ?? 'system';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    // Escape input untuk keamanan
    $username = mysqli_real_escape_string($connection, $username);
    $role = mysqli_real_escape_string($connection, $role);
    $action = mysqli_real_escape_string($connection, $action);
    $description = mysqli_real_escape_string($connection, $description);
    $ip_address = mysqli_real_escape_string($connection, $ip_address);
    $user_agent = mysqli_real_escape_string($connection, $user_agent);
    
    // Pastikan tabel logs ada
    $check_table = mysqli_query($connection, "SHOW TABLES LIKE 'logs'");
    if (mysqli_num_rows($check_table) == 0) {
        // Buat tabel jika belum ada
        $create_sql = "
        CREATE TABLE logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            username VARCHAR(100) NOT NULL,
            role ENUM('admin', 'pegawai', 'pimpinan') NOT NULL,
            action VARCHAR(50) NOT NULL,
            description TEXT NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        
        mysqli_query($connection, $create_sql);
    }
    
    // Simpan data
    $query = "INSERT INTO logs (user_id, username, role, action, description, ip_address, user_agent) 
              VALUES ('$user_id', '$username', '$role', '$action', '$description', '$ip_address', '$user_agent')";
    
    return mysqli_query($connection, $query);
}

/**
 * Fungsi untuk mendapatkan log aktivitas dengan filter
 * @param array $filters Filter (tanggal_awal, tanggal_akhir, user_id, action)
 * @param int $limit Batas hasil
 * @param int $offset Offset untuk pagination
 * @return mysqli_result
 */
function get_audit_logs($filters = [], $limit = 10, $offset = 0, $conn = null) {
    global $conn;
    
    $connection = $conn ?: $GLOBALS['conn'];
    $where = [];
    
    if (!empty($filters['tanggal_awal'])) {
        $where[] = "DATE(created_at) >= '" . mysqli_real_escape_string($connection, $filters['tanggal_awal']) . "'";
    }
    
    if (!empty($filters['tanggal_akhir'])) {
        $where[] = "DATE(created_at) <= '" . mysqli_real_escape_string($connection, $filters['tanggal_akhir']) . "'";
    }
    
    if (!empty($filters['user_id'])) {
        $where[] = "user_id = " . intval($filters['user_id']);
    }
    
    if (!empty($filters['action'])) {
        $where[] = "action = '" . mysqli_real_escape_string($connection, $filters['action']) . "'";
    }
    
    $where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    $query = "SELECT l.*, u.nip FROM logs l 
              LEFT JOIN users u ON l.user_id = u.id 
              $where_clause 
              ORDER BY l.created_at DESC 
              LIMIT $limit OFFSET $offset";
    
    return mysqli_query($connection, $query);
}

/**
 * Fungsi untuk mendapatkan jumlah total log dengan filter
 * @param array $filters Filter yang sama dengan get_audit_logs
 * @return int
 */
function get_total_logs($filters = [], $conn = null) {
    global $conn;
    
    $connection = $conn ?: $GLOBALS['conn'];
    $where = [];
    
    if (!empty($filters['tanggal_awal'])) {
        $where[] = "DATE(created_at) >= '" . mysqli_real_escape_string($connection, $filters['tanggal_awal']) . "'";
    }
    
    if (!empty($filters['tanggal_akhir'])) {
        $where[] = "DATE(created_at) <= '" . mysqli_real_escape_string($connection, $filters['tanggal_akhir']) . "'";
    }
    
    if (!empty($filters['user_id'])) {
        $where[] = "user_id = " . intval($filters['user_id']);
    }
    
    if (!empty($filters['action'])) {
        $where[] = "action = '" . mysqli_real_escape_string($connection, $filters['action']) . "'";
    }
    
    $where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    $query = "SELECT COUNT(*) as total FROM logs $where_clause";
    $result = mysqli_query($connection, $query);
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        return $row['total'];
    }
    
    return 0;
}

/**
 * Fungsi untuk mengekspor log ke format CSV
 * @param array $filters Filter yang sama dengan get_audit_logs
 * @return bool
 */
function export_logs_to_csv($filters = [], $conn = null) {
    global $conn;
    
    $connection = $conn ?: $GLOBALS['conn'];
    $result = get_audit_logs($filters, 10000, 0, $connection); // Batas maksimal
    
    if (!$result) {
        return false;
    }
    
    $filename = "audit_trail_" . date('Ymd_His') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Header CSV
    fputcsv($output, [
        'No',
        'Tanggal & Waktu',
        'Nama Pengguna',
        'NIP',
        'Role',
        'Aktivitas',
        'Deskripsi',
        'IP Address'
    ]);
    
    $no = 1;
    while ($row = mysqli_fetch_assoc($result)) {
        fputcsv($output, [
            $no++,
            date('d-m-Y H:i:s', strtotime($row['created_at'])),
            $row['username'],
            $row['nip'] ?? '-',
            ucfirst($row['role']),
            $row['action'],
            $row['description'],
            $row['ip_address']
        ]);
    }
    
    fclose($output);
    return true;
}
?>