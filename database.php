<?php
class Database {

    private string $host = "localhost";
    private string $user = "root";
    private string $pass = "";
    private string $db   = "web_klinik";

    public function getConnection(): mysqli
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $conn = new mysqli(
                $this->host,
                $this->user,
                $this->pass,
                $this->db
            );

            // SET CHARSET WAJIB
            $conn->set_charset("utf8mb4");

            return $conn;

        } catch (mysqli_sql_exception $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }
}
