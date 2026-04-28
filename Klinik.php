<?php
require_once __DIR__ . '/BaseModel.php';
class Klinik extends BaseModel {
    protected $table = 'klinik';
    public function all(){
        $res = $this->conn->query("SELECT * FROM klinik ORDER BY id_klinik DESC");
        return $res->fetch_all(MYSQLI_ASSOC);
    }
    public function find($id){
        $stmt = $this->conn->prepare('SELECT * FROM klinik WHERE id_klinik = ?');
        $stmt->bind_param('i',$id);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $r;
    }
    public function create($data){
        $stmt = $this->conn->prepare('INSERT INTO klinik (nama_klinik, alamat_klinik) VALUES (?,?)');
        $stmt->bind_param('ss', $data['nama_klinik'], $data['alamat_klinik']);
        $ok = $stmt->execute();
        $id = $this->conn->insert_id;
        $stmt->close();
        return $ok ? $id : false;
    }
    public function update($id,$data){
        $stmt = $this->conn->prepare('UPDATE klinik SET nama_klinik = ?, alamat_klinik = ? WHERE id_klinik = ?');
        $stmt->bind_param('ssi', $data['nama_klinik'], $data['alamat_klinik'], $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
    public function delete($id){
        $stmt = $this->conn->prepare('DELETE FROM klinik WHERE id_klinik = ?');
        $stmt->bind_param('i',$id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
