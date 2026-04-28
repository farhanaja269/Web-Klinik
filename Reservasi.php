<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';

$db   = new Database();
$conn = $db->getConnection();

if (!$conn) {
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal'
    ]);
    exit;
}

/* ==========================
   AMBIL DATA JSON
========================== */
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode([
        'success' => false,
        'message' => 'Data tidak valid'
    ]);
    exit;
}

/* ==========================
   VALIDASI WAJIB
========================== */
$required = ['nama', 'whatsapp', 'jadwalBooking', 'keluhan'];

foreach ($required as $field) {
    if (empty($data[$field])) {
        echo json_encode([
            'success' => false,
            'message' => "Field {$field} wajib diisi"
        ]);
        exit;
    }
}

$conn->begin_transaction();

try {

    /* ==========================
       1. INSERT PASIEN
    ========================== */
    $stmtPasien = $conn->prepare("
        INSERT INTO pasien 
        (nama_pasien, no_whatsapp, pekerjaan, tempat_lahir, tanggal_lahir, alamat)
        VALUES (?,?,?,?,?,?)
    ");

    $stmtPasien->bind_param(
        "ssssss",
        $data['nama'],
        $data['whatsapp'],
        $data['pekerjaan'],
        $data['tempatLahir'],
        $data['tanggalLahir'],
        $data['alamat']
    );

    if (!$stmtPasien->execute()) {
        throw new Exception('Gagal menyimpan data pasien');
    }

    $id_pasien = $conn->insert_id;
    $stmtPasien->close();

    /* ==========================
       2. INSERT PELAYANAN
    ========================== */
    $stmtPelayanan = $conn->prepare("
        INSERT INTO pelayanan
        (id_pasien, jadwal_booking, keluhan, status, sudah_dilayani)
        VALUES (?,?,?,?,0)
    ");

    $status = 'menunggu';

    $stmtPelayanan->bind_param(
        "isss",
        $id_pasien,
        $data['jadwalBooking'],
        $data['keluhan'],
        $status
    );

    if (!$stmtPelayanan->execute()) {
        throw new Exception('Gagal menyimpan data pelayanan');
    }

    $stmtPelayanan->close();

    /* ==========================
       COMMIT
    ========================== */
    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Reservasi berhasil disimpan'
    ]);

} catch (Exception $e) {

    $conn->rollback();

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
