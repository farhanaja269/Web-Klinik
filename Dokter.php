<?php
require_once __DIR__ . '/BaseModel.php';
class Dokter extends BaseModel {
    protected $table = 'dokter';
    public function all(){
        $res = $this->conn->query("SELECT * FROM dokter ORDER BY id_dokter DESC");
        return $res->fetch_all(MYSQLI_ASSOC);
    }
    public function find($id){
        $stmt = $this->conn->prepare("SELECT * FROM dokter WHERE id_dokter = ?");
        $stmt->bind_param('i',$id);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $r;
    }
    public function create($data){
        $stmt = $this->conn->prepare('INSERT INTO dokter (nama_dokter, no_hp) VALUES (?,?)');
        $stmt->bind_param('ss', $data['nama_dokter'], $data['no_hp']);
        $ok = $stmt->execute();
        $id = $this->conn->insert_id;
        $stmt->close();
        return $ok ? $id : false;
    }
    public function update($id,$data){
        $stmt = $this->conn->prepare('UPDATE dokter SET nama_dokter = ?, no_hp = ? WHERE id_dokter = ?');
        $stmt->bind_param('ssi',$data['nama_dokter'],$data['no_hp'],$id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
    public function delete($id){
        $stmt = $this->conn->prepare('DELETE FROM dokter WHERE id_dokter = ?');
        $stmt->bind_param('i',$id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
