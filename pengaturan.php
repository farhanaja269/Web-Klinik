<?php
session_start();

/* =============================
   KONEKSI DATABASE
============================= */
$root = dirname(__DIR__, 2);
require_once $root . '/config/database.php';

$db   = new Database();
$conn = $db->getConnection();

if (!$conn) die("Koneksi gagal");

/* =============================
   DATA LOGIN
============================= */
$admin_id = $_SESSION['admin_id'] ?? 1;

$success = "";
$error   = "";

/* =============================
   CREATE ADMIN
============================= */
if (isset($_POST['tambah_admin'])) {

    $nama     = $_POST['nama_admin'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $email    = $_POST['email'];
    $telp     = $_POST['no_telp'];
    $alamat   = $_POST['alamat'];

    if (!$nama || !$username || !$password || !$email) {
        $error = "Semua field wajib diisi!";
    } else {

        $cek = $conn->prepare("SELECT id_admin FROM admin WHERE username=?");
        $cek->bind_param("s", $username);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = "Username sudah dipakai!";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO admin (nama_admin, username, password, email, no_telp, alamat)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssssss", $nama, $username, $hash, $email, $telp, $alamat);
            $stmt->execute();

            $success = "Admin berhasil ditambahkan!";
        }
    }
}

/* =============================
   UPDATE ADMIN + KLINIK
============================= */
if (isset($_POST['simpan'])) {

    $id       = $_POST['id_admin'];
    $nama     = $_POST['nama_admin'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $email    = $_POST['email'];
    $telp     = $_POST['no_telp'];
    $alamat   = $_POST['alamat'];

    $nama_k   = $_POST['nama_klinik'];
    $email_k  = $_POST['email_klinik'];
    $telp_k   = $_POST['no_telp_klinik'];
    $alamat_k = $_POST['alamat_klinik'];

    if (!$nama || !$username || !$email) {
        $error = "Field admin wajib diisi!";
    } else {

        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin SET nama_admin=?,username=?,password=?,email=?,no_telp=?,alamat=? WHERE id_admin=?");
            $stmt->bind_param("ssssssi", $nama,$username,$hash,$email,$telp,$alamat,$id);
        } else {
            $stmt = $conn->prepare("UPDATE admin SET nama_admin=?,username=?,email=?,no_telp=?,alamat=? WHERE id_admin=?");
            $stmt->bind_param("sssssi", $nama,$username,$email,$telp,$alamat,$id);
        }

        $stmt->execute();

        $stmt2 = $conn->prepare("UPDATE setting_klinik SET nama_klinik=?,email=?,no_telp=?,alamat=? WHERE id=1");
        $stmt2->bind_param("ssss",$nama_k,$email_k,$telp_k,$alamat_k);
        $stmt2->execute();

        $success = "Data berhasil disimpan!";
    }
}

/* =============================
   DELETE ADMIN
============================= */
if (isset($_GET['hapus_admin'])) {

    $id_hapus = $_GET['hapus_admin'];

    if ($id_hapus == $admin_id) {
        $error = "Tidak bisa hapus akun sendiri!";
    } else {
        $stmt = $conn->prepare("DELETE FROM admin WHERE id_admin=?");
        $stmt->bind_param("i", $id_hapus);
        $stmt->execute();

        header("Location: pengaturan.php");
        exit;
    }
}

/* =============================
   AMBIL DATA
============================= */
$selected_id = $_GET['id_admin'] ?? $admin_id;

$admins = $conn->query("SELECT id_admin,nama_admin FROM admin ORDER BY nama_admin ASC");

$stmt = $conn->prepare("SELECT * FROM admin WHERE id_admin=?");
$stmt->bind_param("i",$selected_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

$klinik = $conn->query("SELECT * FROM setting_klinik LIMIT 1")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>Pengaturan</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
<div class="container mt-5">

<h2>Pengaturan Klinik</h2>

<?php if($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<!-- PILIH ADMIN -->
<form method="GET">
<label>Pilih Admin</label>
<select name="id_admin" class="form-control mb-3" onchange="this.form.submit()">
<?php while($row=$admins->fetch_assoc()): ?>
<option value="<?= $row['id_admin'] ?>" <?= $row['id_admin']==$selected_id?'selected':'' ?>>
<?= $row['nama_admin'] ?>
</option>
<?php endwhile; ?>
</select>
</form>

<hr>

<!-- CREATE -->
<h4>Tambah Admin</h4>
<form method="POST">

<label>Nama:</label>
<input type="text" name="nama_admin" class="form-control mb-2">

<label>Username:</label>
<input type="text" name="username" class="form-control mb-2">

<label>Email:</label>
<input type="email" name="email" class="form-control mb-2">

<label>Password:</label>
<div class="position-relative mb-2">
<input type="password" id="pass1" name="password" class="form-control">
<span onclick="toggle('pass1')" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);cursor:pointer;">👁️</span>
</div>

<label>No Telp:</label>
<input type="text" name="no_telp" class="form-control mb-2">

<label>Alamat:</label>
<textarea name="alamat" class="form-control mb-2"></textarea>

<button name="tambah_admin" class="btn btn-success">+ Tambah Admin</button>
</form>

<hr>

<!-- UPDATE -->
<form method="POST">
<input type="hidden" name="id_admin" value="<?= $selected_id ?>">

<h4>Edit Admin</h4>

<label>Nama:</label>
<input type="text" name="nama_admin" class="form-control mb-2" value="<?= $admin['nama_admin'] ?>">

<label>Username:</label>
<input type="text" name="username" class="form-control mb-2" value="<?= $admin['username'] ?>">

<label>Email:</label>
<input type="email" name="email" class="form-control mb-2" value="<?= $admin['email'] ?>">

<label>Password Baru:</label>
<div class="position-relative mb-2">
<input type="password" id="pass2" name="password" class="form-control">
<span onclick="toggle('pass2')" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);cursor:pointer;">👁️</span>
</div>

<label>No Telp:</label>
<input type="text" name="no_telp" class="form-control mb-2" value="<?= $admin['no_telp'] ?>">

<label>Alamat:</label>
<textarea name="alamat" class="form-control mb-2"><?= $admin['alamat'] ?></textarea>

<h4>Data Klinik</h4>

<label>Nama Klinik:</label>
<input type="text" name="nama_klinik" class="form-control mb-2" value="<?= $klinik['nama_klinik'] ?>">

<label>Email Klinik:</label>
<input type="email" name="email_klinik" class="form-control mb-2" value="<?= $klinik['email'] ?>">

<label>No Telp Klinik:</label>
<input type="text" name="no_telp_klinik" class="form-control mb-2" value="<?= $klinik['no_telp'] ?>">

<label>Alamat Klinik:</label>
<textarea name="alamat_klinik" class="form-control mb-2"><?= $klinik['alamat'] ?></textarea>

<!-- TOMBOL AKSI -->
<div class="mt-3 d-flex gap-2">

<button name="simpan" class="btn btn-primary">💾 Simpan</button>

<?php if($selected_id != $admin_id): ?>
<a href="?hapus_admin=<?= $selected_id ?>" 
class="btn btn-danger"
onclick="return confirm('Yakin hapus admin ini?')">
🗑️ Hapus Admin
</a>
<?php endif; ?>

<a href="dashboard_all_in_on.php" class="btn btn-secondary">
← Kembali ke Dashboard
</a>

</div>

</form>

</div>

<script>
function toggle(id){
    let x = document.getElementById(id);
    x.type = x.type === "password" ? "text" : "password";
}
</script>

</body>
</html>