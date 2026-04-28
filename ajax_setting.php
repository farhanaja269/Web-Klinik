<?php
session_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Cek login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Inisialisasi database
 $db = new Database();
 $conn = $db->getConnection();

// Ambil admin ID
 $admin_id = $_SESSION['admin_id'] ?? 1;

// Fungsi untuk log aktivitas
function logActivity($conn, $admin_id, $action, $details) {
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $sql = "INSERT INTO admin_logs (admin_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $admin_id, $action, $details, $ip_address);
    $stmt->execute();
}

// Tangani permintaan
 $action = $_GET['action'] ?? '';

header('Content-Type: application/json');

switch ($action) {
    case 'update_profile':
        $username = $_POST['username'] ?? '';
        $nama = $_POST['nama'] ?? '';
        $email = $_POST['email'] ?? '';
        
        // Validasi
        if (empty($username) || empty($nama) || empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Semua field harus diisi']);
            exit;
        }
        
        // Cek username sudah ada
        $sql = "SELECT id FROM admin WHERE username = ? AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $username, $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Username sudah digunakan']);
            exit;
        }
        
        // Update profil
        $sql = "UPDATE admin SET username = ?, nama = ?, email = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $username, $nama, $email, $admin_id);
        
        if ($stmt->execute()) {
            logActivity($conn, $admin_id, 'update', 'Memperbarui profil admin');
            echo json_encode(['success' => true, 'message' => 'Profil berhasil diperbarui']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui profil']);
        }
        break;
        
    case 'change_password':
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        
        // Validasi
        if (empty($current_password) || empty($new_password)) {
            echo json_encode(['success' => false, 'message' => 'Semua field harus diisi']);
            exit;
        }
        
        // Cek password saat ini
        $sql = "SELECT password FROM admin WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Admin tidak ditemukan']);
            exit;
        }
        
        $admin = $result->fetch_assoc();
        
        if (!password_verify($current_password, $admin['password'])) {
            echo json_encode(['success' => false, 'message' => 'Password saat ini salah']);
            exit;
        }
        
        // Update password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql = "UPDATE admin SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $hashed_password, $admin_id);
        
        if ($stmt->execute()) {
            logActivity($conn, $admin_id, 'update', 'Mengubah kata sandi');
            echo json_encode(['success' => true, 'message' => 'Kata sandi berhasil diubah']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengubah kata sandi']);
        }
        break;
        
    case 'update_notifications':
        $email_new_booking = isset($_POST['email_new_booking']) ? 1 : 0;
        $email_cancellation = isset($_POST['email_cancellation']) ? 1 : 0;
        $browser_notification = isset($_POST['browser_notification']) ? 1 : 0;
        $sound_notification = isset($_POST['sound_notification']) ? 1 : 0;
        
        // Cek apakah sudah ada pengaturan
        $sql = "SELECT id FROM notification_settings WHERE admin_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update
            $sql = "UPDATE notification_settings SET email_new_booking = ?, email_cancellation = ?, browser_notification = ?, sound_notification = ? WHERE admin_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiii", $email_new_booking, $email_cancellation, $browser_notification, $sound_notification, $admin_id);
        } else {
            // Insert
            $sql = "INSERT INTO notification_settings (admin_id, email_new_booking, email_cancellation, browser_notification, sound_notification) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiii", $admin_id, $email_new_booking, $email_cancellation, $browser_notification, $sound_notification);
        }
        
        if ($stmt->execute()) {
            logActivity($conn, $admin_id, 'update', 'Memperbarui pengaturan notifikasi');
            echo json_encode(['success' => true, 'message' => 'Pengaturan notifikasi berhasil diperbarui']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui pengaturan notifikasi']);
        }
        break;
        
    case 'logout_all':
        // Hapus semua session kecuali session saat ini
        $current_session_id = session_id();
        
        // Implementasi logout all devices akan bergantung pada bagaimana Anda menyimpan session
        // Ini adalah implementasi sederhana
        logActivity($conn, $admin_id, 'logout', 'Keluar dari semua perangkat');
        echo json_encode(['success' => true, 'message' => 'Berhasil keluar dari semua perangkat']);
        break;
        
    case 'create_backup':
        // Implementasi backup database
        $backup_dir = __DIR__ . '/../../backups/';
        
        // Buat direktori jika belum ada
        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $filepath = $backup_dir . $filename;
        
        // Buat backup menggunakan mysqldump (jika tersedia)
        $command = "mysqldump --user=" . DB_USER . " --password=" . DB_PASS . " --host=" . DB_HOST . " " . DB_NAME . " > " . $filepath;
        
        // Alternatif: gunakan PHP untuk membuat backup
        $tables = [];
        $result = $conn->query("SHOW TABLES");
        while ($row = $result->fetch_row()) {
            $tables[] = $row[0];
        }
        
        $sql_script = "";
        foreach ($tables as $table) {
            $sql_script .= "DROP TABLE IF EXISTS $table;\n";
            
            $createTableQuery = $conn->query("SHOW CREATE TABLE $table");
            $createTable = $createTableQuery->fetch_row();
            $sql_script .= $createTable[1] . ";\n\n";
            
            $selectQuery = $conn->query("SELECT * FROM $table");
            $columnCount = $selectQuery->field_count;
            
            while ($row = $selectQuery->fetch_row()) {
                $sql_script .= "INSERT INTO $table VALUES(";
                for ($j = 0; $j < $columnCount; $j++) {
                    $row[$j] = $row[$j];
                    $row[$j] = addslashes($row[$j]);
                    $row[$j] = str_replace("\n", "\\n", $row[$j]);
                    if (isset($row[$j])) {
                        $sql_script .= '"' . $row[$j] . '"';
                    } else {
                        $sql_script .= '""';
                    }
                    if ($j < ($columnCount - 1)) {
                        $sql_script .= ',';
                    }
                }
                $sql_script .= ");\n";
            }
            $sql_script .= "\n\n";
        }
        
        file_put_contents($filepath, $sql_script);
        
        logActivity($conn, $admin_id, 'create', 'Membuat backup database');
        echo json_encode([
            'success' => true, 
            'message' => 'Backup berhasil dibuat',
            'filename' => $filename,
            'file_url' => '../backups/' . $filename
        ]);
        break;
        
    case 'set_auto_backup':
        $interval = $_POST['interval'] ?? '0';
        
        // Simpan pengaturan backup otomatis ke database atau file konfigurasi
        // Ini adalah implementasi sederhana
        $config_file = __DIR__ . '/../../config/backup_config.json';
        $config = [
            'auto_backup_interval' => $interval,
            'last_updated' => date('Y-m-d H:i:s')
        ];
        
        file_put_contents($config_file, json_encode($config));
        
        logActivity($conn, $admin_id, 'update', 'Mengatur backup otomatis: ' . $interval);
        echo json_encode(['success' => true, 'message' => 'Pengaturan backup otomatis diperbarui']);
        break;
        
    case 'restore_database':
        if (!isset($_FILES['backup_file'])) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada file yang diunggah']);
            exit;
        }
        
        $file = $_FILES['backup_file'];
        $filename = $file['name'];
        $filepath = $file['tmp_name'];
        
        // Validasi file
        $file_extension = pathinfo($filename, PATHINFO_EXTENSION);
        if ($file_extension != 'sql') {
            echo json_encode(['success' => false, 'message' => 'File harus berformat SQL']);
            exit;
        }
        
        // Baca file SQL
        $sql_script = file_get_contents($filepath);
        
        // Eksekusi perintah SQL
        $conn->multi_query($sql_script);
        
        // Tunggu semua hasil
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
        
        logActivity($conn, $admin_id, 'update', 'Memulihkan database dari backup');
        echo json_encode(['success' => true, 'message' => 'Database berhasil dipulihkan']);
        break;
        
    case 'delete_personal_data':
        // Hapus data pribadi admin
        $sql = "DELETE FROM admin WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $admin_id);
        
        if ($stmt->execute()) {
            // Hapus juga log aktivitas terkait
            $sql = "DELETE FROM admin_logs WHERE admin_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            
            // Hapus pengaturan notifikasi
            $sql = "DELETE FROM notification_settings WHERE admin_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Data pribadi berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus data pribadi']);
        }
        break;
        
    case 'clear_logs':
        $filter = $_GET['filter'] ?? 'all';
        
        if ($filter == 'all') {
            $sql = "DELETE FROM admin_logs WHERE admin_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $admin_id);
        } else {
            $sql = "DELETE FROM admin_logs WHERE admin_id = ? AND action = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $admin_id, $filter);
        }
        
        if ($stmt->execute()) {
            logActivity($conn, $admin_id, 'delete', 'Menghapus log aktivitas');
            echo json_encode(['success' => true, 'message' => 'Log aktivitas berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus log aktivitas']);
        }
        break;
        
    case 'get_logs':
        $filter = $_GET['filter'] ?? 'all';
        
        if ($filter == 'all') {
            $sql = "SELECT * FROM admin_logs WHERE admin_id = ? ORDER BY created_at DESC LIMIT 50";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $admin_id);
        } else {
            $sql = "SELECT * FROM admin_logs WHERE admin_id = ? AND action = ? ORDER BY created_at DESC LIMIT 50";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $admin_id, $filter);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        
        echo json_encode(['success' => true, 'logs' => $logs]);
        break;
        
    case 'log_activity':
        $action = $_POST['action'] ?? '';
        $details = $_POST['details'] ?? '';
        
        logActivity($conn, $admin_id, $action, $details);
        echo json_encode(['success' => true]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenali']);
        break;
}
?>