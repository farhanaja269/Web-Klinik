php
<?php
// File: models/BaseModel.php
class BaseModel {
    protected $conn;
    protected $table;

    public function __construct($conn){
        $this->conn = $conn;
    }
}