<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';

/* =============================
   CEK LOGIN
============================= */
if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode([]);
    exit;
}

/* =============================
   KONEKSI DATABASE
============================= */
$db = new Database();
$conn = $db->getConnection();

if (!$conn) {
    echo json_encode([]);
    exit;
}

$notifications = [];

/* =============================
   AMBIL DARI TABEL NOTIFICATIONS
   (INI YANG PALING PENTING)
============================= */
$query = mysqli_query($conn, "
    SELECT title, message, type, created_at
    FROM notifications
    ORDER BY created_at DESC
    LIMIT 15
");

if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $notifications[] = [
            'type' => $row['type'],
            'title' => $row['title'],
            'message' => $row['message'],
            'time' => $row['created_at']
        ];
    }
}

/* =============================
   JIKA TIDAK ADA DATA
============================= */
if (empty($notifications)) {
    $notifications[] = [
        'type' => 'info',
        'title' => 'Sistem',
        'message' => 'Belum ada notifikasi',
        'time' => date('Y-m-d H:i:s')
    ];
}

/* =============================
   OUTPUT
============================= */
echo json_encode($notifications);