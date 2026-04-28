<?php
session_start();
header('Content-Type: application/json');

/* =============================
   CEK LOGIN ADMIN
============================= */
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

/* =============================
   DATABASE
============================= */
require_once __DIR__ . '/../../config/database.php';

$db   = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

/* =============================
   ROUTER
============================= */
switch ($method) {

    /* ========= READ ========= */
    case 'GET':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
            exit;
        }

        $stmt = $conn->prepare(
            "SELECT * FROM pelayanan WHERE id_pelayanan = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $res = $stmt->get_result();
        echo json_encode($res->fetch_assoc());
        exit;

    /* ========= CREATE ========= */
    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['id_pasien'])) {
            echo json_encode(['success' => false, 'message' => 'ID pasien wajib']);
            exit;
        }

        $status  = 'menunggu';
        $tanggal = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("
            INSERT INTO pelayanan 
            (id_pasien, status, sudah_dilayani, tanggal_pelayanan)
            VALUES (?, ?, 0, ?)
        ");

        $stmt->bind_param('iss', $data['id_pasien'], $status, $tanggal);
        $stmt->execute();

        echo json_encode(['success' => true]);
        exit;

    /* ========= UPDATE ========= */
    case 'PUT':
        $id   = $_GET['id'] ?? null;
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
            exit;
        }

        $update = [];
        $param  = [];
        $type   = '';

        if (isset($data['status'])) {
            $update[] = 'status = ?';
            $param[]  = $data['status'];
            $type    .= 's';
        }

        if (isset($data['sudahDilayani'])) {
            $update[] = 'sudah_dilayani = ?';
            $param[]  = (int)$data['sudahDilayani'];
            $type    .= 'i';
        }

        if (!$update) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada data diupdate']);
            exit;
        }

        $type   .= 'i';
        $param[] = $id;

        $stmt = $conn->prepare(
            "UPDATE pelayanan SET " . implode(', ', $update) . " WHERE id_pelayanan = ?"
        );
        $stmt->bind_param($type, ...$param);
        $stmt->execute();

        echo json_encode(['success' => true]);
        exit;

    /* ========= DELETE ========= */
    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
            exit;
        }

        $stmt = $conn->prepare(
            "DELETE FROM pelayanan WHERE id_pelayanan = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();

        echo json_encode(['success' => true]);
        exit;
}
