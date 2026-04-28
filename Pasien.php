<?php
require_once __DIR__ . '/BaseModel.php';

class Pasien extends BaseModel {

    protected $table = 'pasien';

    public function create($data)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO pasien
            (nama_pasien, no_whatsapp, jadwal_booking, anda_adalah, layanan_yang_di_butuhkan)
            VALUES (?,?,?,?,?)"
        );

        $stmt->bind_param(
            'sssss',
            $data['nama_pasien'],
            $data['no_whatsapp'],
            $data['jadwal_booking'],
            $data['anda_adalah'],
            $data['layanan']
        );

        if (!$stmt->execute()) {
            throw new Exception('SQL ERROR (pasien create): ' . $stmt->error);
        }

        return $this->conn->insert_id;
    }
}
