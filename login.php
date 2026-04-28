<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/* =============================
   JIKA SUDAH LOGIN
============================= */
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: ../controllers/admin/dashboard_all_in_on.php");
    exit;
}

$error = "";
$debug = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $db   = new Database();
    $conn = $db->getConnection();

    if (!$conn) {
        die("Koneksi database gagal");
    }

    // CASE INSENSITIVE USERNAME
    $sql = "SELECT * FROM admin WHERE LOWER(username) = LOWER(?) LIMIT 1";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Query error");
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $admin = $result->fetch_assoc();

        // DEBUG
        $debug .= "Input: " . $password . "<br>";
        $debug .= "DB: " . $admin['password'] . "<br>";

        if (password_verify($password, $admin['password'])) {

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['id_admin'] = $admin['id_admin'];
            $_SESSION['nama_admin'] = $admin['nama_admin'];

            header("Location: ../controllers/admin/dashboard_all_in_on.php");
            exit;

        } else {
            $error = "Password salah";
        }

    } else {
        $error = "Username tidak ditemukan";
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <title>Login Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <style>
    @keyframes float {0%{transform:translateY(0)}50%{transform:translateY(-10px)}100%{transform:translateY(0)}}
    @keyframes pulse-glow {0%{box-shadow:0 0 5px rgba(53,59,167,.5)}50%{box-shadow:0 0 20px rgba(53,59,167,.8)}100%{box-shadow:0 0 5px rgba(53,59,167,.5)}}
    .floating{animation:float 3s ease-in-out infinite}
    .pulse-glow{animation:pulse-glow 2s infinite}
    .gradient-text{background:linear-gradient(to right,#698ae8,#353ba7,#2d4286);-webkit-background-clip:text;color:transparent}
    .glass-effect{background:rgba(255,255,255,.25);backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,.18)}
  </style>
</head>

<body class="bg-gradient-to-br from-[#e1e7f6] via-[#f8f9fe] to-[#698ae8] min-h-screen flex flex-col">

<!-- HEADER -->
<header class="w-full py-6 px-4">
  <div class="max-w-4xl mx-auto">
    <div class="glass-effect rounded-2xl p-6 text-center floating">
      <div class="flex justify-center mb-3">
        <div class="w-12 h-12 rounded-full bg-gradient-to-r from-[#698ae8] to-[#353ba7] flex items-center justify-center pulse-glow">
          <i class="fas fa-user-shield text-white"></i>
        </div>
      </div>
      <h1 class="text-2xl font-bold gradient-text">
        Login Admin Klinik drg Pasri
      </h1>
      <p class="text-gray-600 text-sm">
        Silakan login untuk mengelola sistem
      </p>
    </div>
  </div>
</header>

<!-- FORM -->
<main class="flex-grow flex items-center justify-center px-4 pb-8">
  <div class="w-full max-w-md bg-white p-8 rounded-2xl shadow-2xl">

    <h2 class="text-center text-2xl font-bold mb-6">Admin Panel</h2>

    <form method="POST" class="space-y-5">

      <!-- USERNAME -->
      <div>
        <label class="text-sm">Username</label>
        <input type="text" name="username" required
          class="w-full px-4 py-3 border rounded-lg mt-1">
      </div>

      <!-- PASSWORD -->
      <div>
        <label class="text-sm">Password</label>
        <div class="relative">
          <input id="password" type="password" name="password" required
            class="w-full px-4 py-3 border rounded-lg mt-1 pr-10">
          <button type="button" onclick="togglePassword()"
            class="absolute right-3 top-4 text-gray-400">
            <i id="eyeIcon" class="fas fa-eye"></i>
          </button>
        </div>
      </div>

      <!-- ERROR -->
      <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded text-sm">
          <?= $error ?>
        </div>
      <?php endif; ?>

      <!-- BUTTON -->
      <button type="submit"
        class="w-full py-3 bg-[#353ba7] text-white rounded-lg hover:bg-[#2d4286]">
        Login
      </button>

    </form>

    <!-- DEBUG -->
    <?php if ($debug): ?>
      <div class="mt-4 p-3 bg-yellow-100 text-sm">
        <b>DEBUG:</b><br>
        <?= $debug ?>
      </div>
    <?php endif; ?>

  </div>
</main>

<script>
function togglePassword() {
  const p = document.getElementById('password');
  const i = document.getElementById('eyeIcon');

  if (p.type === 'password') {
    p.type = 'text';
    i.classList.replace('fa-eye','fa-eye-slash');
  } else {
    p.type = 'password';
    i.classList.replace('fa-eye-slash','fa-eye');
  }
}
</script>

</body>
</html>