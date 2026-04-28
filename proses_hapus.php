<?php
require_once '../../config/database.php';

$conn = (new Database())->getConnection();

if ($_POST['action'] == 'delete') {

    $id = $_POST['id'];

    $stmt = $conn->prepare("DELETE FROM riwayat WHERE id_riwayat = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo "Data berhasil dihapus";
    } else {
        echo "Gagal menghapus data";
    }

} else {
    echo "Action tidak dikenali";
}