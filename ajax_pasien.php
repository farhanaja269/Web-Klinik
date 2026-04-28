<?php
require_once __DIR__ . '/../../config/database.php';

$db   = new Database();
$conn = $db->getConnection();

$action = $_POST['action'] ?? '';

if ($action === 'update_anda_adalah') {
    $id   = (int)$_POST['id_pasien'];
    $anda = $_POST['anda_adalah'];

    if (!in_array($anda, ['Pasien Baru', 'Pasien Lama'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Data tidak valid'
        ]);
        exit;
    }

    $stmt = $conn->prepare(
      "UPDATE pasien SET anda_adalah = ? WHERE id_pasien = ?"
    );
    $stmt->bind_param('si', $anda, $id);
    $stmt->execute();

    echo json_encode(['success' => true]);
    exit;
}
