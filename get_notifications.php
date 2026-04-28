<?php
session_start();

$root = dirname(__DIR__, 3);
require_once $root . '/config/database.php';

header('Content-Type: application/json');

$db   = new Database();
$conn = $db->getConnection();

if (!$conn) {
    echo json_encode(["total" => 0]);
    exit;
}

// hitung notif yang belum dibaca
$q = $conn->query("SELECT COUNT(*) as total FROM notifications WHERE status='unread'");
$row = $q->fetch_assoc();

echo json_encode([
    "total" => (int)$row['total']
]);