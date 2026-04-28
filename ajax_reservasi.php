<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once 'wa_notifikasi.php';
/* =============================
   CEK LOGIN ADMIN
============================= */
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit;
}

/* =============================
   KONEKSI DATABASE
============================= */
 $db   = new Database();
 $conn = $db->getConnection();

if (!$conn) {
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal'
    ]);
    exit;
}

 $action = $_POST['action'] ?? $_GET['action'] ?? '';

 $response = [
    'success' => false,
    'message' => 'Action tidak dikenali'
];

/* =============================
   ROUTING
============================= */
switch ($action) {
/* =========================================
   CREATE RESERVASI + PASIEN + NOTIF 🔥
========================================= */
case 'create':

    // ambil data JSON
    $input = json_decode(file_get_contents("php://input"), true);

    $nama           = $input['nama'] ?? '';
    $whatsapp       = $input['whatsapp'] ?? '';
    $pekerjaan      = $input['pekerjaan'] ?? '';
    $tempatLahir    = $input['tempatLahir'] ?? '';
    $tanggalLahir   = $input['tanggalLahir'] ?? '';
    $alamat         = $input['alamat'] ?? '';
    $keluhan        = $input['keluhan'] ?? '';
    $jadwalBooking  = $input['jadwalBooking'] ?? '';

    if ($nama == '' || $jadwalBooking == '') {
        echo json_encode([
            'success' => false,
            'message' => 'Nama dan jadwal wajib diisi'
        ]);
        exit;
    }

    /* =============================
       INSERT PASIEN
    ============================= */
    $stmt = $conn->prepare("
        INSERT INTO pasien 
        (nama_pasien, no_whatsapp, pekerjaan, tempat_lahir, tanggal_lahir, alamat, keluhan)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "sssssss",
        $nama,
        $whatsapp,
        $pekerjaan,
        $tempatLahir,
        $tanggalLahir,
        $alamat,
        $keluhan
    );

    $stmt->execute();

    $id_pasien = $stmt->insert_id;

    /* =============================
       INSERT PELAYANAN / RESERVASI
    ============================= */
    $stmt2 = $conn->prepare("
        INSERT INTO pelayanan 
        (id_pasien, jadwal_booking, status, sudah_dilayani)
        VALUES (?, ?, 'menunggu', 0)
    ");

    $stmt2->bind_param("is", $id_pasien, $jadwalBooking);
    $stmt2->execute();

    /* =============================
       🔥 INSERT NOTIFIKASI (INI KUNCINYA)
    ============================= */
    $conn->query("
        INSERT INTO notifications (title, message, type)
        VALUES (
            'Pasien Baru',
            'Pasien baru: $nama',
            'success'
        )
    ");

    $response = [
        'success' => true,
        'message' => 'Reservasi berhasil ditambahkan',
        'anda_adalah' => 'Pasien Baru',
        'skor_kemiripan' => 0
    ];

break;

/* =========================================
   GET SEMUA RESERVASI
========================================= */
case 'get_all':

    $sql = "
        SELECT
            pel.id_pelayanan,
            pel.tanggal_pelayanan,
            pel.jadwal_booking,
            pel.status,
            pel.sudah_dilayani,

            -- 🔥 ambil keluhan dari 2 tabel
            COALESCE(pel.keluhan, pa.keluhan, '-') AS keluhan,

            pa.id_pasien,
            pa.nama_pasien,
            pa.no_whatsapp,
            pa.anda_adalah,
            pa.tempat_lahir,
            pa.tanggal_lahir,
            pa.alamat,
            pa.pekerjaan

        FROM pelayanan pel
        LEFT JOIN pasien pa ON pel.id_pasien = pa.id_pasien
        ORDER BY pel.id_pelayanan DESC
    ";

    $result = $conn->query($sql);

    if (!$result) {
        echo json_encode(['success' => false, 'message' => $conn->error]);
        exit;
    }

    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [
            'id'            => (int)$row['id_pelayanan'],
            'id_pasien'     => (int)$row['id_pasien'],
            'nama'          => $row['nama_pasien'] ?? '-',
            'whatsapp'      => $row['no_whatsapp'] ?? '-',
            'andaAdalah'    => $row['anda_adalah'] ?? '-',
            'tempatLahir'   => $row['tempat_lahir'] ?? '-',
            'tanggalLahir'  => $row['tanggal_lahir'] ?? '-',
            'alamat'        => $row['alamat'] ?? '-',
            'pekerjaan'     => $row['pekerjaan'] ?? '-',

            // ✅ FIX UTAMA
            'keluhan'       => !empty($row['keluhan']) ? $row['keluhan'] : '-',

            'jadwalBooking' => $row['jadwal_booking'] ?? '-',
            'status'        => strtolower($row['status'] ?? 'menunggu'),
            'sudahDilayani' => (bool)$row['sudah_dilayani'],
            'timestamp'     => $row['tanggal_pelayanan']
        ];
    }

    $response = [
        'success' => true,
        'data'    => $data
    ];

break;

/* =========================================
   GET DATA PASIEN (FIX TOTAL)
========================================= */
case 'get_pasien':

    $sql = "
        SELECT 
            pa.id_pasien,
            pa.nama_pasien,
            pa.no_whatsapp,
            pa.anda_adalah,
            pa.tempat_lahir,
            pa.tanggal_lahir,
            pa.alamat,
            pa.pekerjaan,

            -- 🔥 ambil keluhan dari 2 sumber
            COALESCE(pa.keluhan, pel.keluhan, '-') AS keluhan

        FROM pasien pa
        LEFT JOIN pelayanan pel 
        ON pa.id_pasien = pel.id_pasien

        GROUP BY pa.id_pasien
        ORDER BY pa.id_pasien DESC
    ";

    $result = $conn->query($sql);

    if (!$result) {
        echo json_encode(['success' => false, 'message' => $conn->error]);
        exit;
    }

    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [
            'id_pasien'    => (int)$row['id_pasien'],
            'nama'         => $row['nama_pasien'] ?? '-',
            'whatsapp'     => $row['no_whatsapp'] ?? '-',
            'andaAdalah'   => $row['anda_adalah'] ?? '-',
            'tempatLahir'  => $row['tempat_lahir'] ?? '-',
            'tanggalLahir' => $row['tanggal_lahir'] ?? '-',
            'alamat'       => $row['alamat'] ?? '-',
            'pekerjaan'    => $row['pekerjaan'] ?? '-',

            // ✅ ANTI HILANG
            'keluhan'      => !empty($row['keluhan']) ? $row['keluhan'] : '-'
        ];
    }

    $response = [
        'success' => true,
        'data' => $data
    ];

break;

/* =========================================
   UPDATE STATUS (AUTO BUKA WHATSAPP)
========================================= */
case 'update_status':

    $id     = intval($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');

    if ($id <= 0 || !in_array($status, ['menunggu', 'dikonfirmasi', 'dibatalkan'])) {
        $response = [
            'success' => false,
            'message' => 'Parameter tidak valid'
        ];
        break;
    }

    // aturan status
    if ($status === 'dibatalkan' || $status === 'menunggu') {
        $stmt = $conn->prepare("
            UPDATE pelayanan
            SET status = ?, sudah_dilayani = 0
            WHERE id_pelayanan = ?
        ");
        $stmt->bind_param("si", $status, $id);
    } else {
        $stmt = $conn->prepare("
            UPDATE pelayanan
            SET status = ?
            WHERE id_pelayanan = ?
        ");
        $stmt->bind_param("si", $status, $id);
    }

    if ($stmt->execute()) {

        // ambil data pasien
        $q = $conn->prepare("
            SELECT 
                pa.nama_pasien,
                pa.no_whatsapp,
                pel.jadwal_booking
            FROM pelayanan pel
            LEFT JOIN pasien pa 
                ON pel.id_pasien = pa.id_pasien
            WHERE pel.id_pelayanan = ?
            LIMIT 1
        ");

        $q->bind_param("i", $id);
        $q->execute();
        $resultWa = $q->get_result();
        $dataWa = $resultWa->fetch_assoc();

        $waLink = '';

        if ($dataWa && !empty($dataWa['no_whatsapp'])) {

            $namaPasien = $dataWa['nama_pasien'];
            $nomorWA    = preg_replace('/[^0-9]/', '', $dataWa['no_whatsapp']);
            $jadwal     = $dataWa['jadwal_booking'];

            // ubah format 08xxxx → 628xxxx
            if (substr($nomorWA, 0, 1) == '0') {
                $nomorWA = '62' . substr($nomorWA, 1);
            }

            if ($status === 'dikonfirmasi') {
                $pesan = "Halo $namaPasien,\n\n"
                       . "Reservasi Anda telah DIKONFIRMASI.\n"
                       . "Jadwal: $jadwal\n\n"
                       . "Silakan datang tepat waktu.\n"
                       . "Terima kasih.\n"
                       . "tertanda, Admin drg.pasri.";
            } elseif ($status === 'dibatalkan') {
                $pesan = "Halo $namaPasien,\n\n"
                       . "Mohon maaf, reservasi Anda DIBATALKAN.\n"
                       . "Jadwal: $jadwal\n\n"
                       . "Silakan melakukan reservasi ulang.\n"
                       . "Silakan hubungi admin jika ingin DIKONFIRMASI.\n"
                       . "Terima kasih.\n"
                       . "tertanda, Admin drg.pasri.";
            } else {
                $pesan = "Halo $namaPasien,\n\n"
                       . "Status reservasi Anda sekarang: $status\n"
                       . "Jadwal: $jadwal\n\n"
                       . "Terima kasih.\n"
                       . "Tertanda, Admin drg.pasri.";
            }

            // link auto buka WhatsApp
            $waLink = "https://wa.me/" . $nomorWA . "?text=" . urlencode($pesan);
        }

        // notifikasi dashboard
        $conn->query("
            INSERT INTO notifications (title, message, type)
            VALUES (
                'Status Reservasi',
                'Status reservasi berubah menjadi $status',
                'info'
            )
        ");

        $response = [
            'success' => true,
            'message' => 'Status berhasil diupdate',
            'wa_link' => $waLink
        ];

    } else {
        $response = [
            'success' => false,
            'message' => 'Gagal update status'
        ];
    }

break;


/* =========================================
   TOGGLE SUDAH DILAYANI (AUTO BUKA WA)
========================================= */
case 'toggle_served':

    $id    = intval($_POST['id'] ?? 0);
    $value = intval($_POST['value'] ?? 0);

    if ($id <= 0 || !in_array($value, [0, 1])) {
        $response = [
            'success' => false,
            'message' => 'Parameter tidak valid'
        ];
        break;
    }

    // validasi status harus dikonfirmasi
    $cekStatus = $conn->prepare("
        SELECT status
        FROM pelayanan
        WHERE id_pelayanan = ?
        LIMIT 1
    ");

    $cekStatus->bind_param("i", $id);
    $cekStatus->execute();
    $resultStatus = $cekStatus->get_result();

    if ($resultStatus->num_rows === 0) {
        $response = [
            'success' => false,
            'message' => 'Data reservasi tidak ditemukan'
        ];
        break;
    }

    $rowStatus = $resultStatus->fetch_assoc();

    if ($rowStatus['status'] !== 'dikonfirmasi') {
        $response = [
            'success' => false,
            'message' => 'Pasien harus dikonfirmasi terlebih dahulu'
        ];
        break;
    }

    // update sudah dilayani
    $stmt = $conn->prepare("
        UPDATE pelayanan
        SET sudah_dilayani = ?
        WHERE id_pelayanan = ?
    ");

    $stmt->bind_param("ii", $value, $id);
    $stmt->execute();

    $waLink = '';

    if ($value == 1) {

        $sql = "
            SELECT 
                pel.id_pasien,
                pa.nama_pasien,
                pa.no_whatsapp,
                pel.keluhan,
                pa.keluhan AS keluhan_pasien
            FROM pelayanan pel
            LEFT JOIN pasien pa 
                ON pel.id_pasien = pa.id_pasien
            WHERE pel.id_pelayanan = ?
        ";

        $stmt2 = $conn->prepare($sql);
        $stmt2->bind_param("i", $id);
        $stmt2->execute();

        $result = $stmt2->get_result();
        $data = $result->fetch_assoc();

        if ($data) {

            $id_pasien = $data['id_pasien'];
            $namaPasien = $data['nama_pasien'];
            $nomorWA = preg_replace('/[^0-9]/', '', $data['no_whatsapp']);

            if (substr($nomorWA, 0, 1) == '0') {
                $nomorWA = '62' . substr($nomorWA, 1);
            }

            $keluhan = !empty($data['keluhan'])
                ? $data['keluhan']
                : (!empty($data['keluhan_pasien'])
                    ? $data['keluhan_pasien']
                    : '-');

            // anti double insert
            $cek = $conn->prepare("
                SELECT id_riwayat
                FROM riwayat_kunjungan
                WHERE id_pasien = ?
                ORDER BY id_riwayat DESC
                LIMIT 1
            ");

            $cek->bind_param("i", $id_pasien);
            $cek->execute();
            $cekResult = $cek->get_result();

            if ($cekResult->num_rows == 0) {

                $stmt3 = $conn->prepare("
                    INSERT INTO riwayat_kunjungan
                    (
                        id_pasien,
                        keluhan,
                        diagnosa,
                        tindakan,
                        catatan
                    )
                    VALUES (?, ?, '', '', '')
                ");

                $stmt3->bind_param("is", $id_pasien, $keluhan);
                $stmt3->execute();
            }

            // pesan WA selesai dilayani
            $pesan = "Halo $namaPasien,\n\n"
                   . "Pelayanan Anda telah selesai dilakukan.\n\n"
                   . "Terima kasih telah menggunakan layanan kami.\n"
                   . "Tertanda, Admin drg pasri.";

            $waLink = "https://wa.me/" . $nomorWA . "?text=" . urlencode($pesan);
        }

        // notifikasi dashboard
        $conn->query("
            INSERT INTO notifications (title, message, type)
            VALUES (
                'Pasien Dilayani',
                'Pasien telah selesai dilayani',
                'success'
            )
        ");
    }

    $response = [
        'success' => true,
        'message' => $value == 1
            ? 'Pasien sudah dilayani'
            : 'Status pelayanan dibatalkan',
        'wa_link' => $waLink
    ];

break;

/* =========================================
   GET SEMUA RIWAYAT PASIEN
========================================= */
case 'get_riwayat':

    $sql = "
        SELECT 
            r.id_riwayat,
            r.id_pasien,
            r.tanggal_kunjungan,
            COALESCE(r.keluhan, '-') AS keluhan,
            COALESCE(r.diagnosa, '-') AS diagnosa,
            COALESCE(r.tindakan, '-') AS tindakan,
            COALESCE(r.catatan, '-') AS catatan,

            p.nama_pasien,
            p.no_whatsapp,
            p.anda_adalah,
            p.tempat_lahir,
            p.tanggal_lahir,
            p.alamat,
            p.pekerjaan,

            COALESCE(
                GROUP_CONCAT(
                    DISTINCT CONCAT(ro.nama_obat, ' (', ro.dosis, ')')
                    SEPARATOR ', '
                ),
                '-'
            ) AS obat

        FROM riwayat_kunjungan r
        INNER JOIN pasien p ON r.id_pasien = p.id_pasien
        LEFT JOIN riwayat_obat ro ON r.id_riwayat = ro.id_riwayat

        GROUP BY 
            r.id_riwayat,
            r.id_pasien,
            r.tanggal_kunjungan,
            r.keluhan,
            r.diagnosa,
            r.tindakan,
            r.catatan,
            p.nama_pasien,
            p.no_whatsapp,
            p.anda_adalah,
            p.tempat_lahir,
            p.tanggal_lahir,
            p.alamat,
            p.pekerjaan

        ORDER BY r.tanggal_kunjungan DESC
    ";

    $result = $conn->query($sql);

    if (!$result) {
        $response = [
            'success' => false,
            'message' => $conn->error
        ];
        break;
    }

    $data = [];

    while ($row = $result->fetch_assoc()) {
        $data[] = [
            'id_riwayat' => (int)$row['id_riwayat'],
            'id_pasien' => (int)$row['id_pasien'],
            'tanggal_kunjungan' => $row['tanggal_kunjungan'],
            'keluhan' => $row['keluhan'],
            'diagnosa' => $row['diagnosa'],
            'tindakan' => $row['tindakan'],
            'catatan' => $row['catatan'],
            'obat' => $row['obat'],
            'nama_pasien' => $row['nama_pasien'],
            'no_whatsapp' => $row['no_whatsapp'],
            'anda_adalah' => $row['anda_adalah'],
            'tempat_lahir' => $row['tempat_lahir'],
            'tanggal_lahir' => $row['tanggal_lahir'],
            'alamat' => $row['alamat'],
            'pekerjaan' => $row['pekerjaan']
        ];
    }

    $response = [
        'success' => true,
        'data' => $data
    ];

break;

/* =========================================
   DELETE RESERVASI
========================================= */
case 'delete_reservasi':

    $id = intval($_POST['id'] ?? 0);

    if ($id <= 0) {
        $response['message'] = 'ID tidak valid';
        break;
    }

    $stmt = $conn->prepare("DELETE FROM pelayanan WHERE id_pelayanan=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $response = [
        'success' => true,
        'message' => 'Reservasi berhasil dihapus'
    ];

break;

/* =========================================
   UPDATE PASIEN
========================================= */
case 'update_pasien':

    $id            = intval($_POST['id_pasien'] ?? 0);
    $nama          = trim($_POST['nama'] ?? '');
    $whatsapp      = trim($_POST['no_whatsapp'] ?? '');
    $tempatLahir   = trim($_POST['tempat_lahir'] ?? '');
    $tanggalLahir  = trim($_POST['tanggal_lahir'] ?? '');
    $pekerjaan     = trim($_POST['pekerjaan'] ?? '');
    $andaAdalah    = trim($_POST['anda_adalah'] ?? '');
    $alamat        = trim($_POST['alamat'] ?? '');
    $keluhan       = trim($_POST['keluhan'] ?? '');

    if ($id <= 0 || $nama === '') {
        $response = [
            'success' => false,
            'message' => 'Data tidak valid'
        ];
        break;
    }

    $sql = "
        UPDATE pasien SET
            nama_pasien = ?,
            no_whatsapp = ?,
            tempat_lahir = ?,
            tanggal_lahir = ?,
            pekerjaan = ?,
            anda_adalah = ?,
            alamat = ?,
            keluhan = ?
        WHERE id_pasien = ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ssssssssi",
        $nama,
        $whatsapp,
        $tempatLahir,
        $tanggalLahir,
        $pekerjaan,
        $andaAdalah,
        $alamat,
        $keluhan,
        $id
    );

    if ($stmt->execute()) {
        $response = [
            'success' => true,
            'message' => 'Data pasien berhasil diperbarui'
        ];
    } else {
        $response = [
            'success' => false,
            'message' => 'Gagal update pasien'
        ];
    }

break;

/* =========================================
   DELETE PASIEN + RELASI
========================================= */
case 'delete_pasien_master':

    $id = intval($_POST['id_pasien'] ?? 0);

    if ($id <= 0) {
        $response['message'] = 'ID tidak valid';
        break;
    }

    // Delete all related pelayanan
    $stmt1 = $conn->prepare("DELETE FROM pelayanan WHERE id_pasien=?");
    $stmt1->bind_param("i", $id);
    $stmt1->execute();

    // Delete all related riwayat kunjungan and obat
    $conn->query("DELETE FROM riwayat_obat WHERE id_riwayat IN (SELECT id_riwayat FROM riwayat_kunjungan WHERE id_pasien = $id)");
    $conn->query("DELETE FROM riwayat_kunjungan WHERE id_pasien = $id");
    // Delete pasien
    $stmt2 = $conn->prepare("DELETE FROM pasien WHERE id_pasien=?");
    $stmt2->bind_param("i", $id);
    $stmt2->execute();

    $response = [
        'success' => true,
        'message' => 'Pasien & semua data terkait berhasil dihapus'
    ];

break;

/* =========================================
   GET PASIEN RIWAYAT (NEW)
========================================= */
case 'get_pasien_riwayat':

    $id_pasien = intval($_GET['id_pasien'] ?? 0);

    if ($id_pasien <= 0) {
        $response = [
            'success' => false,
            'message' => 'ID pasien tidak valid'
        ];
        break;
    }

    $sql = "
        SELECT 
            rk.id_riwayat,
            rk.tanggal_kunjungan,
            rk.keluhan,
            rk.diagnosa,
            rk.tindakan,
            rk.catatan,
            p.nama_pasien,
            p.no_whatsapp,
            p.anda_adalah,
            p.tempat_lahir,
            p.tanggal_lahir,
            p.alamat,
            p.pekerjaan
        FROM riwayat_kunjungan rk
        JOIN pasien p ON rk.id_pasien = p.id_pasien
        WHERE rk.id_pasien = ?
        ORDER BY rk.tanggal_kunjungan DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_pasien);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    $response = [
        'success' => true,
        'data' => $data
    ];

break;

/* =========================================
   GET OBAT BY RIWAYAT (NEW)
========================================= */
case 'get_obat':

    $id_riwayat = intval($_GET['id_riwayat'] ?? 0);

    if ($id_riwayat <= 0) {
        $response = [
            'success' => false,
            'message' => 'ID riwayat tidak valid'
        ];
        break;
    }

    $sql = "
        SELECT 
            id_obat,
            nama_obat,
            dosis,
            keterangan
        FROM riwayat_obat
        WHERE id_riwayat = ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_riwayat);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    $response = [
        'success' => true,
        'data' => $data
    ];

break;

/* =========================================
   ADD OBAT (NEW)
========================================= */
case 'add_obat':

    $id_riwayat = intval($_POST['id_riwayat'] ?? 0);
    $nama_obat = $_POST['nama_obat'] ?? '';
    $dosis = $_POST['dosis'] ?? '';
    $keterangan = $_POST['keterangan'] ?? '';

    if ($id_riwayat <= 0 || empty($nama_obat) || empty($dosis)) {
        $response = [
            'success' => false,
            'message' => 'Parameter tidak valid'
        ];
        break;
    }

    $sql = "
        INSERT INTO riwayat_obat 
        (id_riwayat, nama_obat, dosis, keterangan)
        VALUES (?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "isss",
        $id_riwayat,
        $nama_obat,
        $dosis,
        $keterangan
    );

    if ($stmt->execute()) {
        $response = [
            'success' => true,
            'message' => 'Obat berhasil ditambahkan'
        ];
    } else {
        $response = [
            'success' => false,
            'message' => 'Gagal menambah obat'
        ];
    }

break;

case 'update_obat':

    $id = intval($_POST['id_obat'] ?? 0);
    $field = $_POST['field'] ?? '';
    $value = $_POST['value'] ?? '';

    $allowed = ['nama_obat', 'dosis', 'keterangan'];

    if ($id <= 0 || !in_array($field, $allowed)) {
        $response = ['success' => false];
        break;
    }

    $sql = "UPDATE riwayat_obat SET $field=? WHERE id_obat=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $value, $id);
    $stmt->execute();

    $response = ['success' => true];

break;

/* =========================================
   DELETE OBAT (NEW)
========================================= */
case 'delete_obat':

    $id_obat = intval($_POST['id_obat'] ?? 0);

    if ($id_obat <= 0) {
        $response = [
            'success' => false,
            'message' => 'ID obat tidak valid'
        ];
        break;
    }

    $stmt = $conn->prepare("DELETE FROM riwayat_obat WHERE id_obat = ?");
    $stmt->bind_param("i", $id_obat);

    if ($stmt->execute()) {
        $response = [
            'success' => true,
            'message' => 'Obat berhasil dihapus'
        ];
    } else {
        $response = [
            'success' => false,
            'message' => 'Gagal menghapus obat'
        ];
    }

break;

/* =========================================
   UPDATE RIWAYAT (NEW)
========================================= */
case 'update_riwayat':

    $id_riwayat = intval($_POST['id_riwayat'] ?? 0);
    $keluhan = $_POST['keluhan'] ?? '';
    $diagnosa = $_POST['diagnosa'] ?? '';
    $tindakan = $_POST['tindakan'] ?? '';
    $catatan = $_POST['catatan'] ?? '';

    if ($id_riwayat <= 0) {
        $response = [
            'success' => false,
            'message' => 'ID riwayat tidak valid'
        ];
        break;
    }

    $sql = "
        UPDATE riwayat_kunjungan SET
        keluhan = ?,
        diagnosa = ?,
        tindakan = ?,
        catatan = ?
        WHERE id_riwayat = ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ssssi",
        $keluhan,
        $diagnosa,
        $tindakan,
        $catatan,
        $id_riwayat
    );

    if ($stmt->execute()) {
        $response = [
            'success' => true,
            'message' => 'Riwayat berhasil diperbarui'
        ];
    } else {
        $response = [
            'success' => false,
            'message' => 'Gagal memperbarui riwayat'
        ];
    }

break;
/* =========================================
   DELETE RIWAYAT KUNJUNGAN
========================================= */
case 'delete_riwayat':

    $id_riwayat = intval($_POST['id_riwayat'] ?? 0);

    if ($id_riwayat <= 0) {
        $response = [
            'success' => false,
            'message' => 'ID riwayat tidak valid'
        ];
        break;
    }

    // Hapus semua obat terkait
    $stmt1 = $conn->prepare("DELETE FROM riwayat_obat WHERE id_riwayat = ?");
    $stmt1->bind_param("i", $id_riwayat);
    $stmt1->execute();

    // Hapus riwayat utama
    $stmt2 = $conn->prepare("DELETE FROM riwayat_kunjungan WHERE id_riwayat = ?");
    $stmt2->bind_param("i", $id_riwayat);

    if ($stmt2->execute()) {
        $response = [
            'success' => true,
            'message' => 'Riwayat berhasil dihapus'
        ];
    } else {
        $response = [
            'success' => false,
            'message' => 'Gagal menghapus riwayat'
        ];
    }

break;

}

/* =============================
   OUTPUT
============================= */
echo json_encode($response);