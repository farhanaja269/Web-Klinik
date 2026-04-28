<?php
session_start();

/* =============================
   CONFIG & DATABASE
============================= */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

/* =============================
   CEK LOGIN
============================= */
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

/* =============================
   KONEKSI DATABASE
============================= */
 $db   = new Database();
 $conn = $db->getConnection();

if (!$conn) {
    die('Koneksi database gagal');
}

/* =============================
   AMBIL DATA ADMIN
============================= */
 $admin_id = $_SESSION['admin_id'] ?? 1;

 $sql_admin = "SELECT id_admin, username, nama, email, role 
              FROM admin 
              WHERE id_admin = ?";

 $stmt_admin = $conn->prepare($sql_admin);
 $stmt_admin->bind_param("i", $admin_id);
 $stmt_admin->execute();

 $result_admin = $stmt_admin->get_result();

 $admin_data = [];
if ($result_admin->num_rows > 0) {
    $admin_data = $result_admin->fetch_assoc();
}

/* =============================
   AMBIL DATA PASIEN
============================= */
 $sqlPasien = "
SELECT 
  pa.id_pasien,
  pa.nama_pasien,
  pa.no_whatsapp,
  pa.tempat_lahir,
  pa.tanggal_lahir,
  pa.alamat,
  COALESCE(pa.keluhan, pel.keluhan) AS keluhan,
  pa.pekerjaan,
  pa.anda_adalah
FROM pasien pa
LEFT JOIN pelayanan pel 
ON pa.id_pasien = pel.id_pasien
ORDER BY pa.id_pasien DESC
";

 $resultPasien = $conn->query($sqlPasien);

 $pasienData = [];
while ($row = $resultPasien->fetch_assoc()) {
    $pasienData[] = [
        'id_pasien'     => (int)$row['id_pasien'],
        'nama'          => $row['nama_pasien'],
        'whatsapp'      => $row['no_whatsapp'],
        'tempatLahir'   => $row['tempat_lahir'],
        'tanggalLahir'  => $row['tanggal_lahir'],
        'alamat'        => $row['alamat'],
        'keluhan'       => !empty($row['keluhan']) ? $row['keluhan'] : '-',
        'pekerjaan'     => $row['pekerjaan'],
        'andaAdalah'    => $row['anda_adalah']
    ];
}

$sqlRiwayat = "
SELECT 
    r.id_riwayat,
    r.id_pasien,
    r.tanggal_kunjungan,

    COALESCE(r.keluhan, '-') AS keluhan,
    COALESCE(r.diagnosa, '-') AS diagnosa,
    COALESCE(r.tindakan, '-') AS tindakan,
    COALESCE(r.catatan, '-') AS catatan,

    p.nama_pasien,
    p.no_whatsapp,
    p.anda_adalah,
    p.tempat_lahir,
    p.tanggal_lahir,
    p.alamat,
    p.pekerjaan,

    COALESCE(
        GROUP_CONCAT(
            DISTINCT CONCAT(ro.nama_obat, ' (', ro.dosis, ')')
            SEPARATOR ', '
        ),
        '-'
    ) AS obat_list

FROM riwayat_kunjungan r

INNER JOIN pasien p 
    ON r.id_pasien = p.id_pasien

LEFT JOIN riwayat_obat ro 
    ON r.id_riwayat = ro.id_riwayat

GROUP BY 
    r.id_riwayat,
    r.id_pasien,
    r.tanggal_kunjungan,
    r.keluhan,
    r.diagnosa,
    r.tindakan,
    r.catatan,
    p.nama_pasien,
    p.no_whatsapp,
    p.anda_adalah,
    p.tempat_lahir,
    p.tanggal_lahir,
    p.alamat,
    p.pekerjaan

ORDER BY r.tanggal_kunjungan DESC
";

 $resultRiwayat = $conn->query($sqlRiwayat);

 $riwayatData = [];

 if ($resultRiwayat && $resultRiwayat->num_rows > 0) {
     while ($row = $resultRiwayat->fetch_assoc()) {
         $riwayatData[] = [
             'id_riwayat' => (int)$row['id_riwayat'],
             'id_pasien' => (int)$row['id_pasien'],
             'tanggal_kunjungan' => $row['tanggal_kunjungan'],
             'keluhan' => $row['keluhan'],
             'diagnosa' => $row['diagnosa'],
             'tindakan' => $row['tindakan'],
             'obat' => $row['obat_list'] ?? '-',
             'catatan' => $row['catatan'],
             'nama_pasien' => $row['nama_pasien'],
             'no_whatsapp' => $row['no_whatsapp'],
             'anda_adalah' => $row['anda_adalah'] ?? '-',
             'tempat_lahir' => $row['tempat_lahir'] ?? '-',
             'tanggal_lahir' => $row['tanggal_lahir'] ?? '-',
             'alamat' => $row['alamat'] ?? '-',
             'pekerjaan' => $row['pekerjaan'] ?? '-'
         ];
     }
 }
?>

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Pasien & Riwayat - drg Pasri</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .custom-scrollbar::-webkit-scrollbar { height: 6px; width: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #888; border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #555; }
    .modal-content { max-height: 90vh; overflow-y: auto; }
    @media (max-width: 640px) {
      .responsive-table { font-size: 0.75rem; }
      .responsive-table th, .responsive-table td { padding: 0.25rem 0.5rem; }
    }
  </style>
</head>

<body class="font-sans text-gray-900 bg-gradient-to-br from-white via-blue-50 to-blue-100 min-h-screen">
<!-- Header dengan Tombol Kembali -->
<!-- HEADER FULL WIDTH -->
<header class="sticky top-0 z-50 w-full bg-gradient-to-r from-blue-600 via-blue-500 to-blue-400 shadow-lg border-b border-blue-300">
  <div class="w-full px-4 sm:px-6 lg:px-10">
    <div class="flex flex-col md:flex-row md:justify-between md:items-center py-4 gap-4">

      <!-- KIRI -->
      <div class="flex items-center gap-4 text-white flex-wrap">

        <!-- Tombol Kembali -->
        <button onclick="window.location.href='http://localhost:3000/web_klinik/controllers/admin/dashboard_all_in_on.php'"
          class="flex items-center gap-2 bg-white/10 hover:bg-white/20 px-4 py-2 rounded-xl transition">
          <i class="fas fa-arrow-left"></i>
          <span class="hidden sm:inline">Kembali ke Dashboard</span>
        </button>

        <!-- Judul -->
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 bg-white/90 rounded-xl flex items-center justify-center text-blue-600 shadow-md">
            <i class="fas fa-user-injured text-lg"></i>
          </div>

          <div>
            <h1 class="text-xl sm:text-2xl font-bold leading-tight">
              Data Pasien & Riwayat
            </h1>
            <p class="text-xs sm:text-sm text-white/80">
              Manajemen data pasien klinik
            </p>
          </div>
        </div>
      </div>

      <!-- KANAN -->
      <div class="flex items-center gap-4 text-white ml-auto">

        <!-- Nama Admin -->
        <span class="text-sm sm:text-base font-medium text-white/90">
          Selamat datang, <?= htmlspecialchars($admin_data['nama'] ?? 'Admin') ?>
        </span>

        <!-- Avatar -->
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($admin_data['nama'] ?? 'Admin') ?>&background=ffffff&color=2563eb"
             alt="Profile"
             class="w-10 h-10 rounded-full border-2 border-white shadow">
      </div>

    </div>
  </div>
</header>

<!-- TAB NAVIGASI FULL WIDTH -->
<div class="w-full px-4 sm:px-6 lg:px-10 mt-6">
  <div class="bg-white rounded-2xl shadow-md border border-blue-100 p-2">

    <div class="flex flex-col sm:flex-row gap-2 sm:gap-4">

      <!-- TAB DATA PASIEN -->
      <button onclick="showTab('pasien')" id="tabPasien"
        class="flex-1 px-6 py-3 rounded-xl text-sm sm:text-base font-semibold 
               text-blue-600 bg-blue-50 border-2 border-blue-600
               hover:bg-blue-100 transition-all duration-300 flex items-center justify-center gap-2">
        <i class="fas fa-users"></i>
        Data Pasien
      </button>

      <!-- TAB RIWAYAT PASIEN -->
      <button onclick="showTab('riwayat')" id="tabRiwayat"
        class="flex-1 px-6 py-3 rounded-xl text-sm sm:text-base font-semibold
               text-gray-500 bg-gray-50 border-2 border-transparent
               hover:text-blue-600 hover:bg-blue-50 hover:border-blue-300
               transition-all duration-300 flex items-center justify-center gap-2">
        <i class="fas fa-history"></i>
        Riwayat Pasien
      </button>

    </div>

  </div>
</div>

<!-- TAB DATA PASIEN -->
<section id="tab-pasien" class="mt-6 sm:mt-10 p-4">
  <div class="bg-white rounded-xl sm:rounded-2xl shadow-xl border border-blue-100">
    <div class="p-4 sm:p-6 border-b border-blue-100">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <h2 class="text-xl sm:text-2xl font-bold text-blue-700 flex items-center gap-2">
          <i class="fas fa-database"></i> Daftar Seluruh Data Pasien
        </h2>
        <div class="flex items-center gap-2 w-full sm:w-auto">
          <input type="text" id="searchPasien" placeholder="Cari nama pasien..." 
                 class="flex-1 sm:flex-none px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
          <button onclick="searchPasien()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm">
            <i class="fas fa-search"></i>
          </button>
        </div>
      </div>
    </div>

    <div class="overflow-x-auto custom-scrollbar">
  <div class="max-h-[500px] overflow-y-auto">
    <table class="min-w-full text-xs sm:text-sm border border-gray-300 border-collapse responsive-table">
      <thead class="bg-blue-50 text-blue-800 sticky top-0 z-20 shadow-sm">
          <tr>
            <th class="border border-gray-300 px-2 sm:px-4 py-2 sm:py-3 text-center">No</th>
            <th class="border border-gray-300 px-2 sm:px-4 py-2 sm:py-3 text-left">Nama</th>
            <th class="border border-gray-300 px-2 sm:px-4 py-2 sm:py-3 hidden md:table-cell">WhatsApp</th>
            <th class="border border-gray-300 px:2 sm:px-4 py-2 sm:py-3 hidden md:table-cell">Anda Adalah</th>
            <th class="border border-gray-300 px-2 sm:px-4 py-2 sm:py-3 hidden md:table-cell">Tempat, Tgl Lahir</th>
            <th class="border border-gray-300 px-2 sm:px-4 py:2 sm:py-3 hidden lg:table-cell">Pekerjaan</th>
            <th class="border border-gray-300 px-2 sm:px-4 py-2 sm:py-3 hidden lg:table-cell">Alamat</th>
            <th class="border border-gray-300 px-2 sm:px-4 py-2 sm:py-3 hidden md:table-cell">Keluhan</th>
            <th class="border border-gray-300 px-2 sm:px-4 py-2 sm:py-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody id="pasienTable"></tbody>
      </table>
      </table>
  </div>
      
      <!-- Pesan jika tidak ada data -->
      <div id="noDataMessage" class="hidden text-center py-8 sm:py-12 text-gray-500">
        <i class="fas fa-inbox text-4xl sm:text-5xl mb-4 text-gray-300"></i>
        <p class="text-base sm:text-lg">Belum ada data pasien</p>
        <p class="text-sm mt-2">Data pasien akan muncul di sini setelah ada yang terdaftar</p>
      </div>
    </div>
  </div>
</section>

<!-- TAB RIWAYAT PASIEN -->
<section id="tab-riwayat" class="mt-6 sm:mt-10 p-4 hidden">
  <div class="bg-white rounded-xl sm:rounded-2xl shadow-xl border border-blue-100">

    <div class="p-4 sm:p-6 border-b border-blue-100">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <h2 class="text-xl sm:text-2xl font-bold text-blue-700 flex items-center gap-2">
          <i class="fas fa-history"></i> Riwayat Kunjungan Pasien
        </h2>

        <div class="flex items-center gap-2 w-full sm:w-auto">
          <input type="text" id="searchRiwayat" placeholder="Cari nama / keluhan..."
                 class="flex-1 sm:flex-none px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
          <button onclick="searchRiwayat()"
                  class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">
            <i class="fas fa-search"></i>
          </button>
        </div>
      </div>
    </div>

    <div class="overflow-x-auto custom-scrollbar">
      <div class="max-h-[500px] overflow-y-auto">
        <table class="min-w-full text-xs sm:text-sm border border-gray-300 border-collapse responsive-table">
          <thead class="bg-blue-50 text-blue-800 sticky top-0 z-20 shadow-sm">
            <tr>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 text-center">No</th>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 text-left">Nama Pasien</th>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 hidden md:table-cell">Tanggal</th>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 hidden md:table-cell">Keluhan</th>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 hidden lg:table-cell">Diagnosa</th>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 hidden lg:table-cell">Obat</th>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 hidden lg:table-cell">Tindakan</th>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 hidden lg:table-cell">Catatan</th>
              <th class="border px-2 sm:px-4 py-2 sm:py-3 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody id="riwayatTableBody"></tbody>
        </table>
      </div>
    </div>

    </div>
</section>

<!-- MODAL EDIT PASIEN -->
<div id="modalEditPasien" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-xl w-full max-w-2xl p-4 sm:p-6 relative modal-content">
    <button onclick="closeEditPasien()" class="absolute top-3 right-4 text-gray-500 hover:text-red-600 text-xl">
      <i class="fas fa-times"></i>
    </button>

    <h3 class="text-lg sm:text-xl font-bold mb-4 text-blue-700">Edit Data Pasien</h3>
    
    <input type="hidden" id="edit_id_pasien">
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium mb-1">Nama</label>
        <input type="text" id="edit_nama" class="w-full border rounded-lg px-3 py-2">
      </div>
      
      <div>
        <label class="block text-sm font-medium mb-1">No WhatsApp</label>
        <input type="text" id="edit_whatsapp" class="w-full border rounded-lg px-3 py-2">
      </div>
      
      <div>
        <label class="block text-sm font-medium mb-1">Tempat Lahir</label>
        <input type="text" id="edit_tempat_lahir" class="w-full border rounded-lg px-3 py-2">
      </div>
      
      <div>
        <label class="block text-sm font-medium mb-1">Tanggal Lahir</label>
        <input type="date" id="edit_tanggal_lahir" class="w-full border rounded-lg px-3 py-2">
      </div>
      
      <div>
        <label class="block text-sm font-medium mb-1">Pekerjaan</label>
        <input type="text" id="edit_pekerjaan" class="w-full border rounded-lg px-3 py-2">
      </div>
      
      <div>
        <label class="block text-sm font-medium mb-1">Anda Adalah</label>
        <select id="edit_anda_adalah" class="w-full border rounded-lg px-3 py-2">
          <option value="Pasien Baru">Pasien Baru</option>
          <option value="Pasien Lama">Pasien Lama</option>
        </select>
      </div>
    </div>
    
    <div class="mt-4">
      <label class="block text-sm font-medium mb-1">Alamat</label>
      <textarea id="edit_alamat" class="w-full border rounded-lg px-3 py-2 h-24"></textarea>
    </div>
    
    <div class="mt-4">
      <label class="block text-sm font-medium mb-1">Keluhan</label>
      <textarea id="edit_keluhan" class="w-full border rounded-lg px-3 py-2 h-24"></textarea>
    </div>
    
    <button onclick="simpanEditPasien()" class="w-full mt-6 bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg">
      <i class="fas fa-save mr-1"></i> Simpan Perubahan
    </button>
  </div>
</div>

<!-- MODAL RIWAYAT KUNJUNGAN -->

<div id="modalRiwayatPasien" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl w-full max-w-2xl p-6 relative shadow-2xl">

    <button onclick="closeRiwayatPasien()" 
      class="absolute top-4 right-4 text-gray-500 hover:text-red-600 text-xl">
      <i class="fas fa-times"></i>
    </button>

    <h3 class="text-2xl font-bold text-gray-800 mb-6">
      Detail Pasien
    </h3>

    <div class="space-y-3 text-sm sm:text-base">

      <p><strong>Nama:</strong> <span id="detail_pasien_nama"></span></p>

      <p><strong>WhatsApp:</strong> 
        <span id="detail_pasien_whatsapp"></span>
      </p>

      <p><strong>Anda Adalah:</strong> 
        <span id="detail_pasien_anda"></span>
      </p>

      <p><strong>Tempat Lahir:</strong> 
        <span id="detail_pasien_tempat"></span>
      </p>

      <p><strong>Tanggal Lahir:</strong> 
        <span id="detail_pasien_tanggal"></span>
      </p>

      <p><strong>Alamat:</strong> 
        <span id="detail_pasien_alamat"></span>
      </p>

      <p><strong>Keluhan:</strong> 
        <span id="detail_pasien_keluhan"></span>
      </p>

      <p><strong>Pekerjaan:</strong> 
        <span id="detail_pasien_pekerjaan"></span>
      </p>

    </div>

  </div>
</div>
<!-- MODAL DETAIL RIWAYAT -->
<div id="modalDetailRiwayat" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-xl w-full max-w-4xl p-4 sm:p-6 relative modal-content">
    <button onclick="closeDetailRiwayat()" class="absolute top-3 right-4 text-gray-500 hover:text-red-600 text-xl">
      <i class="fas fa-times"></i>
    </button>

    <h3 class="text-lg sm:text-xl font-bold mb-4 text-blue-700">Detail Riwayat Kunjungan</h3>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
      <div>
        <label class="text-sm text-gray-600">Nama Pasien</label>
        <p id="detailNama" class="font-medium"></p>
      </div>
      <div>
        <label class="text-sm text-gray-600">Tanggal Kunjungan</label>
        <p id="detailTanggal" class="font-medium"></p>
      </div>
      <div>
        <label class="text-sm text-gray-600">No WhatsApp</label>
        <p id="detailWhatsApp" class="font-medium"></p>
      </div>
      <div>
        <label class="text-sm text-gray-600">Anda Adalah</label>
        <p id="detailAndaAdalah" class="font-medium"></p>
      </div>
    </div>

    <div class="mb-6">
      <label class="text-sm text-gray-600">Keluhan</label>
      <textarea id="detailKeluhan" class="w-full border p-2 rounded"></textarea>
    </div>

    <div class="mb-6">
      <label class="text-sm text-gray-600">Diagnosa</label>
      <textarea id="detailDiagnosa" class="w-full border p-2 rounded"></textarea>
    </div>

    <div class="mb-6">
      <label class="text-sm text-gray-600">Tindakan</label>
      <textarea id="detailTindakan" class="w-full border p-2 rounded"></textarea>
    </div>

    <div class="mb-6">
      <label class="text-sm text-gray-600">Obat</label>
      <div id="detailObat" class="mt-1 space-y-2"></div>
      <button onclick="addObat()" class="mt-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm">
        <i class="fas fa-plus mr-1"></i> Tambah Obat
      </button>
    </div>

    <div class="mb-6">
      <label class="text-sm text-gray-600">Catatan</label>
      <textarea id="detailCatatan" class="w-full border p-2 rounded"></textarea>
    </div>

    <div class="flex justify-end gap-2">
      <button onclick="saveRiwayat()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
        <i class="fas fa-save mr-1"></i> Simpan Perubahan
      </button>
    </div>
  </div>
</div>

<!-- MODAL TAMBAH OBAT -->
<div id="modalTambahObat" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-xl w-full max-w-md p-4 sm:p-6 relative modal-content">
    <button onclick="closeTambahObat()" class="absolute top-3 right-4 text-gray-500 hover:text-red-600 text-xl">
      <i class="fas fa-times"></i>
    </button>

    <h3 class="text-lg sm:text-xl font-bold mb-4 text-blue-700">Tambah Obat</h3>
    
    <div class="mb-4">
      <label class="block text-sm font-medium mb-1">Nama Obat</label>
      <input type="text" id="namaObat" class="w-full border rounded-lg px-3 py-2">
    </div>
    
    <div class="mb-4">
      <label class="block text-sm font-medium mb-1">Dosis</label>
      <input type="text" id="dosisObat" class="w-full border rounded-lg px-3 py-2">
    </div>
    
    <div class="mb-4">
      <label class="block text-sm font-medium mb-1">Keterangan</label>
      <textarea id="keteranganObat" class="w-full border rounded-lg px-3 py-2 h-20"></textarea>
    </div>
    
    <button onclick="saveObat()" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded-lg">
      Simpan Obat
    </button>
  </div>
</div>

<script>
let pasien = <?php echo json_encode($pasienData, JSON_UNESCAPED_UNICODE); ?>;
let riwayat = <?php echo json_encode($riwayatData, JSON_UNESCAPED_UNICODE); ?>;

let currentRiwayat = null;
let currentObats = [];

// ✅ SIMPAN TAB AKTIF
let currentTab = 'pasien';

// Fungsi untuk navigasi tab
function showTab(tab) {
  currentTab = tab;
  localStorage.setItem('activeTab', tab);

  ['pasien', 'riwayat'].forEach(t => {
    const btn = document.getElementById(`tab${t.charAt(0).toUpperCase() + t.slice(1)}`);
    const section = document.getElementById(`tab-${t}`);

    section.classList.toggle('hidden', t !== tab);

    btn.classList.remove('text-blue-600', 'border-blue-600');
    btn.classList.add('text-gray-500', 'border-transparent');

    if (t === tab) {
      btn.classList.remove('text-gray-500', 'border-transparent');
      btn.classList.add('text-blue-600', 'border-blue-600');
    }
  });
}

// Fungsi untuk merender tabel pasien
function renderPasien(data = pasien) {
  const tbody = document.getElementById('pasienTable');
  const noDataMsg = document.getElementById('noDataMessage');

  tbody.innerHTML = '';
  noDataMsg.classList.toggle('hidden', data.length > 0);

  if (!data.length) return;

  data.forEach((p, i) => {
    tbody.innerHTML += `
      <tr class="hover:bg-blue-50">
        <td class="border px-2 py-2 text-center">${i + 1}</td>
        <td class="border px-2 py-2 font-semibold">${p.nama}</td>
        <td class="border px-2 py-2 hidden md:table-cell">${p.whatsapp ?? '-'}</td>
        <td class="border px-2 py-2 hidden md:table-cell">${p.andaAdalah ?? '-'}</td>
        <td class="border px-2 py-2 hidden md:table-cell">
          ${p.tempatLahir}, ${p.tanggalLahir}
        </td>
        <td class="border px-2 py-2 hidden lg:table-cell">${p.pekerjaan ?? '-'}</td>
        <td class="border px-2 py-2 hidden lg:table-cell">${p.alamat ?? '-'}</td>
        <td class="border px-2 py-2 hidden md:table-cell">${p.keluhan ?? '-'}</td>
        <td class="border px-2 py-2 text-center">
          <div class="flex justify-center gap-2">
            <button onclick="lihatRiwayatPasien(${p.id_pasien})" class="text-blue-600">
              <i class="fas fa-eye"></i>
            </button>
            <button onclick="openEditPasien(${p.id_pasien})" class="text-green-600">
              <i class="fas fa-pen"></i>
            </button>
            <button onclick="hapusPasien(${p.id_pasien})" class="text-red-600">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </td>
      </tr>
    `;
  });
}

function searchRiwayat() {
  const keyword = document.getElementById('searchRiwayat').value.toLowerCase();

  const filtered = riwayat.filter(r =>
    r.nama_pasien.toLowerCase().includes(keyword) ||
    r.keluhan.toLowerCase().includes(keyword) ||
    (r.diagnosa && r.diagnosa.toLowerCase().includes(keyword))
  );

  renderRiwayat(filtered);
}

function renderRiwayat(data = riwayat) {
  const tbody = document.getElementById('riwayatTableBody');
  tbody.innerHTML = '';

  if (!data.length) {
    tbody.innerHTML = `
      <tr>
        <td colspan="9" class="text-center py-4 text-gray-500">
          Tidak ada data riwayat
        </td>
      </tr>
    `;
    return;
  }

  data.forEach((r, i) => {
    tbody.innerHTML += `
      <tr class="hover:bg-blue-50">
        <td class="border px-2 py-2 text-center">${i + 1}</td>
        <td class="border px-2 py-2 font-medium">${r.nama_pasien}</td>
        <td class="border px-2 py-2 hidden md:table-cell">${r.tanggal_kunjungan}</td>
        <td class="border px-2 py-2 hidden md:table-cell">${r.keluhan}</td>
        <td class="border px-2 py-2 hidden lg:table-cell">${r.diagnosa ?? '-'}</td>
        <td class="border px-2 py-2 hidden lg:table-cell">${r.obat ?? '-'}</td>
        <td class="border px-2 py-2 hidden lg:table-cell">${r.tindakan ?? '-'}</td>
        <td class="border px-2 py-2 hidden lg:table-cell">${r.catatan ?? '-'}</td>
        <td class="border px-2 py-2 text-center">
          <div class="flex justify-center gap-2">
            <button onclick="viewDetailRiwayat(${r.id_riwayat})" class="text-blue-600 hover:text-blue-800">
              <i class="fas fa-eye"></i>
            </button>
            <button onclick="viewDetailRiwayat(${r.id_riwayat})" class="text-green-600 hover:text-green-800">
              <i class="fas fa-pen"></i>
            </button>
            <button onclick="hapusRiwayat(${r.id_riwayat})" class="text-red-600 hover:text-red-800">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </td>
      </tr>
    `;
  });
}

async function hapusRiwayat(id) {
  if (!confirm('Yakin ingin menghapus riwayat ini?')) return;

  try {
    const res = await postAction({
      action: 'delete_riwayat',
      id_riwayat: id
    });

    if (res.success) {
      alert('Riwayat berhasil dihapus');

      await reloadRiwayat();
      await reloadPasien();

      showTab(currentTab);
    } else {
      alert(res.message || 'Gagal menghapus riwayat');
    }

  } catch (error) {
    console.error(error);
    alert('Terjadi kesalahan sistem');
  }
}

// Fungsi untuk pencarian pasien
function searchPasien() {
  const keyword = document.getElementById('searchPasien').value.toLowerCase();
  const filtered = pasien.filter(p => 
    p.nama.toLowerCase().includes(keyword) ||
    (p.whatsapp && p.whatsapp.toLowerCase().includes(keyword))
  );
  renderPasien(filtered);
}

// Fungsi untuk membuka modal edit
function openEditPasien(id) {
  const p = pasien.find(x => x.id_pasien === id);
  if (!p) return;

  document.getElementById('edit_id_pasien').value = p.id_pasien;
  document.getElementById('edit_nama').value = p.nama;
  document.getElementById('edit_whatsapp').value = p.whatsapp;
  document.getElementById('edit_tempat_lahir').value = p.tempatLahir;
  document.getElementById('edit_tanggal_lahir').value = p.tanggalLahir;
  document.getElementById('edit_pekerjaan').value = p.pekerjaan;
  document.getElementById('edit_anda_adalah').value = p.andaAdalah;
  document.getElementById('edit_alamat').value = p.alamat;
  document.getElementById('edit_keluhan').value = p.keluhan;

  const modal = document.getElementById('modalEditPasien');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

// Fungsi untuk menutup modal edit
function closeEditPasien() {
  const modal = document.getElementById('modalEditPasien');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

// Fungsi untuk menyimpan edit pasien
async function simpanEditPasien() {
  const data = {
    action: 'update_pasien',
    id_pasien: document.getElementById('edit_id_pasien').value,
    nama: document.getElementById('edit_nama').value,
    no_whatsapp: document.getElementById('edit_whatsapp').value,
    tempat_lahir: document.getElementById('edit_tempat_lahir').value,
    tanggal_lahir: document.getElementById('edit_tanggal_lahir').value,
    pekerjaan: document.getElementById('edit_pekerjaan').value,
    anda_adalah: document.getElementById('edit_anda_adalah').value,
    alamat: document.getElementById('edit_alamat').value,
    keluhan: document.getElementById('edit_keluhan').value
  };

  try {
    const res = await postAction(data);

    if (res.success) {
      alert('Data pasien berhasil diperbarui');

      closeEditPasien();

      await reloadPasien();
      await reloadRiwayat();

      showTab(currentTab);
    } else {
      alert(res.message || 'Gagal update pasien');
    }

  } catch (error) {
    console.error(error);
    alert('Terjadi kesalahan sistem');
  }
}

// Fungsi untuk melihat riwayat kunjungan
function lihatRiwayatPasien(id_pasien) {
  const p = pasien.find(x => x.id_pasien === id_pasien);
  if (!p) return;

  document.getElementById("detail_pasien_nama").textContent = p.nama || '-';
  document.getElementById("detail_pasien_whatsapp").textContent = p.whatsapp || '-';
  document.getElementById("detail_pasien_anda").textContent = p.andaAdalah || '-';
  document.getElementById("detail_pasien_tempat").textContent = p.tempatLahir || '-';
  document.getElementById("detail_pasien_tanggal").textContent = p.tanggalLahir || '-';
  document.getElementById("detail_pasien_alamat").textContent = p.alamat || '-';
  document.getElementById("detail_pasien_keluhan").textContent = p.keluhan || '-';
  document.getElementById("detail_pasien_pekerjaan").textContent = p.pekerjaan || '-';

  const modal = document.getElementById("modalRiwayatPasien");
  modal.classList.remove("hidden");
  modal.classList.add("flex");
}

async function reloadPasien() {
  try {
    const res = await fetch('./ajax_reservasi.php?action=get_pasien');
    const data = await res.json();

    console.log("GET PASIEN:", data);

    if (data.success && Array.isArray(data.data)) {
      pasien = data.data;
      renderPasien();
    } else {
      renderPasien(pasien);
    }

  } catch (error) {
    console.error("Reload pasien gagal:", error);
    renderPasien(pasien);
  }
}

async function reloadRiwayat() {
  try {
    const res = await fetch('./ajax_reservasi.php?action=get_riwayat');
    const data = await res.json();

    console.log("GET RIWAYAT:", data);

    if (data.success && Array.isArray(data.data)) {
      riwayat = data.data;
      renderRiwayat();
    } else {
      console.warn("Data riwayat kosong / gagal, gunakan data awal PHP");
      renderRiwayat(riwayat);
    }

  } catch (error) {
    console.error("Reload riwayat gagal:", error);

    // fallback pakai data awal PHP
    renderRiwayat(riwayat);
  }
}

async function postAction(data) {
  try {
    const response = await fetch('./ajax_reservasi.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: new URLSearchParams(data)
    });

    return await response.json();

  } catch (error) {
    console.error('POST ERROR:', error);
    return {
      success: false,
      message: 'Koneksi gagal'
    };
  }
}

// Fungsi untuk menutup modal riwayat
function closeRiwayatPasien() {
  const modal = document.getElementById('modalRiwayatPasien');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

// Fungsi untuk melihat detail riwayat
function viewDetailRiwayat(id_riwayat) {
  currentRiwayat = riwayat.find(r => r.id_riwayat === id_riwayat);
  if (!currentRiwayat) return;

  // Isi detail riwayat
  document.getElementById('detailNama').textContent = currentRiwayat.nama_pasien;
  document.getElementById('detailTanggal').textContent = currentRiwayat.tanggal_kunjungan;
  document.getElementById('detailWhatsApp').textContent = currentRiwayat.no_whatsapp;
  document.getElementById('detailAndaAdalah').textContent = currentRiwayat.anda_adalah;
  document.getElementById('detailKeluhan').value = currentRiwayat.keluhan;
  document.getElementById('detailDiagnosa').value = currentRiwayat.diagnosa;
  document.getElementById('detailTindakan').value = currentRiwayat.tindakan;
  document.getElementById('detailCatatan').value = currentRiwayat.catatan;
  // Ambil data obat dari database
  fetch(`./ajax_reservasi.php?action=get_obat&id_riwayat=${id_riwayat}`)
    .then(res => res.json())
    .then(res => {
      if (res.success) {
        currentObats = res.data;
        renderObatList();
      }
    });

  const modal = document.getElementById('modalDetailRiwayat');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

async function saveRiwayat() {
  if (!currentRiwayat) return;

  const data = {
    action: 'update_riwayat',
    id_riwayat: currentRiwayat.id_riwayat,
    keluhan: document.getElementById('detailKeluhan').value,
    diagnosa: document.getElementById('detailDiagnosa').value,
    tindakan: document.getElementById('detailTindakan').value,
    catatan: document.getElementById('detailCatatan').value
  };

  try {
    const res = await postAction(data);

    if (res.success) {
      alert('Riwayat berhasil diperbarui');

      await reloadRiwayat();
      await reloadPasien();

      closeDetailRiwayat();

      showTab(currentTab);
    } else {
      alert(res.message || 'Gagal update riwayat');
    }

  } catch (error) {
    console.error(error);
    alert('Terjadi kesalahan sistem');
  }
}

// Fungsi untuk merender list obat
function renderObatList() {
  const container = document.getElementById('detailObat');
  container.innerHTML = '';

  if (!currentObats.length) {
    container.innerHTML = '<p class="text-gray-500">Belum ada data obat</p>';
    return;
  }

  currentObats.forEach((obat, i) => {
    container.innerHTML += `
      <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
        <div>
          <p class="font-medium">${obat.nama_obat}</p>
          <p class="text-sm text-gray-600">${obat.dosis} - ${obat.keterangan}</p>
        </div>
        <button onclick="deleteObat(${i})" class="text-red-600 hover:text-red-800">
          <i class="fas fa-trash"></i>
        </button>
      </div>
    `;
  });
}

// Fungsi untuk menambah obat
function addObat() {
  const modal = document.getElementById('modalTambahObat');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

function updateObat(id, field, value) {
  postAction({
    action: 'update_obat',
    id_obat: id,
    field: field,
    value: value
  });
}

// Fungsi untuk menutup modal tambah obat
function closeTambahObat() {
  const modal = document.getElementById('modalTambahObat');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
  
  // Reset form
  document.getElementById('namaObat').value = '';
  document.getElementById('dosisObat').value = '';
  document.getElementById('keteranganObat').value = '';
}

// Fungsi untuk menyimpan obat
async function saveObat() {
  const namaObat = document.getElementById('namaObat').value.trim();
  const dosisObat = document.getElementById('dosisObat').value.trim();
  const keteranganObat = document.getElementById('keteranganObat').value.trim();

  if (!namaObat || !dosisObat) {
    alert('Nama obat dan dosis wajib diisi');
    return;
  }

  try {
    const res = await postAction({
      action: 'add_obat',
      id_riwayat: currentRiwayat.id_riwayat,
      nama_obat: namaObat,
      dosis: dosisObat,
      keterangan: keteranganObat
    });

    if (res.success) {
      alert('Obat berhasil ditambahkan');

      closeTambahObat();

      await reloadRiwayat();

      viewDetailRiwayat(currentRiwayat.id_riwayat);

      showTab(currentTab);
    } else {
      alert(res.message || 'Gagal menambah obat');
    }

  } catch (error) {
    console.error(error);
    alert('Terjadi kesalahan sistem');
  }
}

// Fungsi untuk menghapus obat
async function deleteObat(index) {
  if (!confirm('Yakin ingin menghapus obat ini?')) return;

  const obat = currentObats[index];

  try {
    const res = await postAction({
      action: 'delete_obat',
      id_obat: obat.id_obat
    });

    if (res.success) {
      alert('Obat berhasil dihapus');

      await reloadRiwayat();

      viewDetailRiwayat(currentRiwayat.id_riwayat);

      showTab(currentTab);
    } else {
      alert(res.message || 'Gagal menghapus obat');
    }

  } catch (error) {
    console.error(error);
    alert('Terjadi kesalahan sistem');
  }
}

// Fungsi untuk menutup modal detail
function closeDetailRiwayat() {
  const modal = document.getElementById('modalDetailRiwayat');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

// Fungsi untuk menghapus pasien
async function hapusPasien(id) {
  if (!confirm('Yakin ingin menghapus pasien ini? Semua data terkait akan ikut dihapus!')) return;

  try {
    const res = await postAction({
      action: 'delete_pasien_master',
      id_pasien: id
    });

    if (res.success) {
      alert('Pasien berhasil dihapus');

      await reloadPasien();
      await reloadRiwayat();

      showTab(currentTab);
    } else {
      alert(res.message || 'Gagal menghapus pasien');
    }

  } catch (error) {
    console.error(error);
    alert('Terjadi kesalahan sistem');
  }
}

// Inisialisasi
document.addEventListener('DOMContentLoaded', async () => {
  currentTab = localStorage.getItem('activeTab') || 'pasien';

  await reloadPasien();
  await reloadRiwayat();

  showTab(currentTab);
});

setInterval(async () => {
  await reloadPasien();
  await reloadRiwayat();
}, 5000);

</script>
</body>
</html>