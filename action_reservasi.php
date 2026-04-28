<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

/* CEK LOGIN */
if (!isset($_SESSION['admin_logged_in'])) {
echo json_encode(['success' => false, 'message' => 'Unauthorized']);
exit;
}

/* KONEKSI */
$db   = new Database();
$conn = $db->getConnection();

if (!$conn) {
echo json_encode(['success' => false, 'message' => 'DB error']);
exit;
}

$action = $_POST['action'] ?? '';

/* ================= ADD ================= */
if ($action === 'add') {

$stmt = $conn->prepare("
    INSERT INTO pelayanan (id_pasien, jadwal_booking, status)
    VALUES (?, ?, ?)
");

$stmt->bind_param(
    "iss",
    $_POST['id_pasien'],
    $_POST['jadwal_booking'],
    $_POST['status']
);

echo json_encode(['success' => $stmt->execute()]);
exit;
}

/* ================= UPDATE ================= */
if ($action === 'update') {

$stmt = $conn->prepare("
    UPDATE pelayanan
    SET status = ?
    WHERE id_pelayanan = ?
");

$stmt->bind_param(
    "si",
    $_POST['status'],
    $_POST['id']
);

echo json_encode(['success' => $stmt->execute()]);
exit;
}

/* ================= DELETE ================= */
if ($action === 'delete') {

$stmt = $conn->prepare("
    DELETE FROM pelayanan
    WHERE id_pelayanan = ?
");

$stmt->bind_param("i", $_POST['id']);

echo json_encode(['success' => $stmt->execute()]);
exit;
}

/* DEFAULT */
echo json_encode(['success' => false, 'message' => 'Action tidak dikenali']);
