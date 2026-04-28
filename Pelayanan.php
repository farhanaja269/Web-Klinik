<?php
require_once __DIR__ . '/BaseModel.php';

class Pelayanan extends BaseModel
{
    protected $table = 'pelayanan';

    /* =========================
       AMBIL SEMUA DATA
    ========================= */
    public function all()
    {
        $sql = "
            SELECT
                p.id_pelayanan,
                p.tanggal_pelayanan,
                p.jenis_pelayanan,
                p.jam_pelayanan,
                p.jadwal_booking,
                LOWER(p.status) AS status,
                p.sudah_dilayani,
                pa.nama_pasien,
                pa.no_whatsapp
            FROM pelayanan p
            LEFT JOIN pasien pa ON p.id_pasien = pa.id_pasien
            ORDER BY p.id_pelayanan DESC
        ";

        $res = $this->conn->query($sql);
        if (!$res) {
            throw new Exception('SQL ERROR (all): ' . $this->conn->error);
        }

        return $res->fetch_all(MYSQLI_ASSOC);
    }

    /* =========================
       CARI ID
    ========================= */
    public function find($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM pelayanan WHERE id_pelayanan = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    /* =========================
       TAMBAH DATA (WAJIB)
    ========================= */
    public function create(array $data)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO pelayanan
            (tanggal_pelayanan, jenis_pelayanan, id_pasien, id_klinik, id_dokter, id_admin,
             jam_pelayanan, jadwal_booking, status, sudah_dilayani)
            VALUES (NOW(),?,?,?,?,?,?,?, ?,0)"
        );

        $stmt->bind_param(
            'siiiisss',
            $data['jenis_pelayanan'],
            $data['id_pasien'],
            $data['id_klinik'],
            $data['id_dokter'],
            $data['id_admin'],
            $data['jam_pelayanan'],
            $data['jadwal_booking'],
            $data['status']
        );

        if (!$stmt->execute()) {
            throw new Exception('SQL ERROR (create): ' . $stmt->error);
        }

        return $this->conn->insert_id;
    }

    /* =========================
       UPDATE
    ========================= */
    public function update($id, $data)
    {
        $stmt = $this->conn->prepare(
            "UPDATE pelayanan
             SET status = ?, sudah_dilayani = ?
             WHERE id_pelayanan = ?"
        );

        $stmt->bind_param(
            'sii',
            $data['status'],
            $data['sudah_dilayani'],
            $id
        );

        return $stmt->execute();
    }

    /* =========================
       DELETE
    ========================= */
    public function delete($id)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM pelayanan WHERE id_pelayanan = ?"
        );
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }
}
