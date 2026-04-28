<!-- NAVBAR ADMIN -->
<nav class="sticky top-0 z-50 bg-gradient-to-r from-blue-600/90 via-blue-500/90 to-blue-400/90 backdrop-blur-xl shadow-md">
  <div class="w-full px-6">
      <div class="flex justify-between items-center h-16">

      <!-- KIRI -->
      <div class="flex items-center gap-4 text-white">

        <!-- Toggle Mobile -->
        <button onclick="toggleMobileMenu()" class="md:hidden text-2xl text-white/90 hover:text-white transition">
          <i class="fas fa-bars"></i>
        </button>

        <!-- Logo -->
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 bg-white/90 rounded-xl flex items-center justify-center text-blue-600 shadow-sm">
            <i class="fas fa-tooth text-lg"></i>
          </div>
          <div class="leading-tight">
            <p class="font-bold text-lg tracking-wide text-white">drg Pasri</p>
            <p class="text-xs text-white/70 hidden sm:block">Admin Klinik</p>
          </div>
        </div>

        <!-- MENU DESKTOP -->
        <div class="hidden md:flex items-center gap-8 ml-12 font-medium text-white/90">
          <a href="#dashboard" class="flex items-center gap-2 hover:text-white transition">
            <i class="fas fa-gauge"></i> Dashboard
          </a>

          <a href="#laporan" class="flex items-center gap-2 hover:text-white transition">
            <i class="fas fa-chart-pie"></i> Laporan
          </a>

          <a href="<?= BASE_URL ?>controllers/admin/data_pasien.php" 
            class="flex items-center gap-2 hover:text-white transition">
           <i class="fas fa-users"></i> Data Pasien & Riwayat
          </a>

        </div>
      </div>

      <!-- KANAN -->
      <div class="flex items-center gap-4 text-white/90">
          <!-- 🔔 NOTIFIKASI -->
          <div class="relative ml-4">
            <a href="notifications.php" onclick="markAsRead()" class="flex items-center gap-2 relative">
              <i class="fas fa-bell text-lg"></i>
             
              <!-- BADGE -->
              <span id="notifBadge"
                style="
                  display:none;
                  position:absolute;
                  top:-6px;
                  right:-10px;
                  background:#ef4444;
                  color:white;
                  border-radius:999px;
                  padding:2px 6px;
                  font-size:11px;
                  font-weight:bold;
                  box-shadow:0 0 0 2px white;
                ">
                0
              </span>
            </a>
          </div>
        <!-- Refresh -->
        <button onclick="location.reload()" title="Refresh"
          class="p-2 rounded-full hover:bg-white/10 transition">
          <i class="fas fa-rotate-right"></i>
        </button>

        <!-- ⚙️ DROPDOWN PENGATURAN -->
        <div class="relative">
          <button onclick="toggleDropdown()"
            class="p-2 rounded-full hover:bg-white/10 transition">
            <i class="fas fa-cog"></i>
          </button>

          <div id="dropdownMenu"
            class="hidden absolute right-0 mt-2 w-56 bg-white text-gray-700 rounded-xl shadow-lg overflow-hidden z-50">

            <a href="pengaturan.php" class="block px-4 py-2 hover:bg-gray-100">
              <i class="fas fa-user-cog mr-2"></i>Pengaturan Akun
            </a>

          </div>
        </div>

        <!-- Logout -->
        <a href="<?= BASE_URL ?>auth/logout.php"
          class="p-2 rounded-full bg-white/10 hover:bg-red-500/20 text-white/80 hover:text-white transition">
          <i class="fas fa-sign-out-alt"></i>
        </a>

      </div>
    </div>
  </div>

  <!-- MOBILE MENU -->
  <div id="mobileMenu"
    class="hidden md:hidden bg-white/95 backdrop-blur px-6 py-4 border-t space-y-4 font-medium text-blue-700">

    <a href="#dashboard" class="flex items-center gap-2">
      <i class="fas fa-gauge"></i> Dashboard
    </a>

    <a href="#laporan" class="flex items-center gap-2">
      <i class="fas fa-chart-pie"></i> Laporan
    </a>

    <a href="<?= BASE_URL ?>controllers/admin/data_pasien.php" class="flex items-center gap-2">
    <i class="fas fa-users"></i> Data Pasien & Riwayat
    </a>

  </div>
</nav>

<!-- QUICK SETTINGS MODAL -->
<div id="quickSettingsModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-xl w-full max-w-md p-6 relative">

    <button onclick="closeQuickSettings()"
      class="absolute top-3 right-4 text-gray-500 hover:text-red-600 text-xl">
      <i class="fas fa-times"></i>
    </button>

    <h3 class="text-xl font-bold mb-4 text-gray-800">
      <i class="fas fa-sliders-h mr-2 text-blue-600"></i>Pengaturan Cepat
    </h3>

    <input type="password" id="quick_current_password" placeholder="Password Lama"
      class="w-full mb-2 px-3 py-2 border rounded-md">

    <input type="password" id="quick_new_password" placeholder="Password Baru"
      class="w-full mb-2 px-3 py-2 border rounded-md">

    <button onclick="quickChangePassword()"
      class="w-full bg-blue-600 text-white py-2 rounded-md mb-4">
      Ubah Password
    </button>

    <label class="flex items-center mb-2">
      <input type="checkbox" id="quick_dark_mode" class="mr-2">
      Mode Gelap
    </label>

    <button onclick="quickSaveDisplay()"
      class="w-full bg-purple-600 text-white py-2 rounded-md">
      Simpan Tampilan
    </button>

  </div>
</div>

<!-- SCRIPT -->
<script>
const BASE_URL = "<?= BASE_URL ?>";

/* ================= NOTIFIKASI ================= */
async function loadNotifCount() {
  try {
    const res = await fetch(BASE_URL + "controllers/admin/ajax/get_notifications.php?count=1");
    const data = await res.json();

    const badge = document.getElementById("notifBadge");
    if (!badge) return;

    if (data.total > 0) {
      badge.innerText = data.total;
      badge.style.display = "inline-block";
    } else {
      badge.style.display = "none";
    }

  } catch (err) {
    console.error("Notif error:", err);
  }
}

document.addEventListener("DOMContentLoaded", function () {
  loadNotifCount();
  setInterval(loadNotifCount, 5000);
});

function markAsRead() {
  fetch(BASE_URL + "controllers/admin/ajax/read_notif.php")
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        document.getElementById("notifBadge").style.display = "none";
      }
    });
}

/* ================= DROPDOWN ================= */
function toggleDropdown() {
  document.getElementById("dropdownMenu").classList.toggle("hidden");
}

document.addEventListener("click", function(e) {
  if (!e.target.closest(".relative")) {
    const menu = document.getElementById("dropdownMenu");
    if (menu) menu.classList.add("hidden");
  }
});

/* ================= MODAL ================= */
function showQuickSettings() {
  document.getElementById("quickSettingsModal").classList.remove("hidden");
}

function closeQuickSettings() {
  document.getElementById("quickSettingsModal").classList.add("hidden");
}

/* ================= QUICK SETTINGS ================= */
function quickChangePassword() {
  const oldPass = document.getElementById("quick_current_password").value;
  const newPass = document.getElementById("quick_new_password").value;

  if (!oldPass || !newPass) {
    alert("Isi semua field!");
    return;
  }

  alert("Password berhasil diubah (dummy)");
}

function quickSaveDisplay() {
  const dark = document.getElementById("quick_dark_mode").checked;

  if (dark) {
    document.documentElement.classList.add("dark");
  } else {
    document.documentElement.classList.remove("dark");
  }

  alert("Tampilan disimpan!");
}

/* ================= MOBILE ================= */
function toggleMobileMenu() {
  document.getElementById("mobileMenu").classList.toggle("hidden");
}
</script>