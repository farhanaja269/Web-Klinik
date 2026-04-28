
<?php
// File: models/Admin.php
require_once __DIR__ . '/BaseModel.php';
class Admin extends BaseModel {
    protected $table = 'admin';
    public function all(){
        $res = $this->conn->query("SELECT * FROM admin ORDER BY id_admin DESC");
        return $res->fetch_all(MYSQLI_ASSOC);
    }
    public function find($id){
        $stmt = $this->conn->prepare("SELECT * FROM admin WHERE id_admin = ?");
        $stmt->bind_param('i',$id);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $r;
    }
    public function create($data){
        $stmt = $this->conn->prepare('INSERT INTO admin (nama_admin, no_hp) VALUES (?,?)');
        $stmt->bind_param('ss', $data['nama_admin'], $data['no_hp']);
        $ok = $stmt->execute();
        $id = $this->conn->insert_id;
        $stmt->close();
        return $ok ? $id : false;
    }
    public function update($id, $data){
        $stmt = $this->conn->prepare('UPDATE admin SET nama_admin = ?, no_hp = ? WHERE id_admin = ?');
        $stmt->bind_param('ssi', $data['nama_admin'], $data['no_hp'], $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
    public function delete($id){
        $stmt = $this->conn->prepare('DELETE FROM admin WHERE id_admin = ?');
        $stmt->bind_param('i',$id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

