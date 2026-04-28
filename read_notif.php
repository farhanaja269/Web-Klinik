<?php
session_start();

$root = dirname(__DIR__, 3);
require_once $root . '/config/database.php';

header('Content-Type: application/json');

$db   = new Database();
$conn = $db->getConnection();

if (!$conn) {
    echo json_encode(["success" => false]);
    exit;
}

// ubah semua jadi sudah dibaca
$conn->query("UPDATE notifications SET status='read' WHERE status='unread'");

echo json_encode([
    "success" => true
]);