```php
<?php
session_start();

/* =============================
   CONFIG
============================= */
require_once __DIR__ . '/../../config/config.php';

/* =============================
   CEK LOGIN ADMIN
============================= */
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Reservasi Pasien</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">

<div class="flex">

    <!-- SIDEBAR -->
    <?php require_once 'sidebar.php'; ?>

    <!-- CONTENT -->
    <div class="flex-1 p-6">

        <h1 class="text-2xl font-bold mb-6 text-gray-800">
            Form Reservasi Pasien
        </h1>

        <!-- FORM -->
        <form id="formReservasi"
              class="bg-white p-6 rounded-xl shadow-md space-y-4">

            <!-- Nama -->
            <div>
                <label class="block mb-1 font-semibold">
                    Nama Pasien
                </label>
                <input
                    type="text"
                    id="nama"
                    required
                    class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
            </div>

            <!-- WhatsApp -->
            <div>
                <label class="block mb-1 font-semibold">
                    No WhatsApp
                </label>
                <input
                    type="text"
                    id="whatsapp"
                    class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
            </div>

            <!-- Pekerjaan -->
            <div>
                <label class="block mb-1 font-semibold">
                    Pekerjaan
                </label>
                <input
                    type="text"
                    id="pekerjaan"
                    class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
            </div>

            <!-- Tempat & Tanggal Lahir -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div>
                    <label class="block mb-1 font-semibold">
                        Tempat Lahir
                    </label>
                    <input
                        type="text"
                        id="tempatLahir"
                        class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                </div>

                <div>
                    <label class="block mb-1 font-semibold">
                        Tanggal Lahir
                    </label>
                    <input
                        type="date"
                        id="tanggalLahir"
                        class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                </div>

            </div>

            <!-- Alamat -->
            <div>
                <label class="block mb-1 font-semibold">
                    Alamat
                </label>
                <textarea
                    id="alamat"
                    rows="3"
                    class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                ></textarea>
            </div>

            <!-- Keluhan -->
            <div>
                <label class="block mb-1 font-semibold">
                    Keluhan
                </label>
                <textarea
                    id="keluhan"
                    rows="3"
                    class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                ></textarea>
            </div>

            <!-- Jadwal Booking -->
            <div>
                <label class="block mb-1 font-semibold">
                    Jadwal Booking
                </label>
                <input
                    type="datetime-local"
                    id="jadwalBooking"
                    required
                    class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
            </div>

            <!-- Button -->
            <button
                type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold transition"
            >
                Simpan Reservasi
            </button>

        </form>

        <!-- RESULT -->
        <div id="result" class="mt-5"></div>

    </div>
</div>

<!-- =============================
     JAVASCRIPT AJAX FULL FIX
============================= -->
<script>
document.getElementById("formReservasi").addEventListener("submit", async function(e) {
    e.preventDefault();

    const resultBox = document.getElementById("result");

    const data = {
        action: "create",

        nama: document.getElementById("nama").value.trim(),
        whatsapp: document.getElementById("whatsapp").value.trim(),
        pekerjaan: document.getElementById("pekerjaan").value.trim(),

        tempatLahir: document.getElementById("tempatLahir").value.trim(),
        tanggalLahir: document.getElementById("tanggalLahir").value,

        alamat: document.getElementById("alamat").value.trim(),
        keluhan: document.getElementById("keluhan").value.trim(),

        jadwalBooking: document.getElementById("jadwalBooking").value
    };

    if (!data.nama || !data.jadwalBooking) {
        resultBox.innerHTML = `
            <div class="text-red-600 font-semibold">
                Nama pasien dan jadwal booking wajib diisi.
            </div>
        `;
        return;
    }

    resultBox.innerHTML = `
        <div class="text-blue-600 font-semibold">
            ⏳ Menyimpan data reservasi...
        </div>
    `;

    try {
        const response = await fetch(
            "<?= BASE_URL ?>controllers/admin/ajax_reservasi.php",
            {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(data)
            }
        );

        const res = await response.json();

        if (res.success) {
            resultBox.innerHTML = `
                <div class="bg-green-50 border border-green-200 text-green-700 p-4 rounded-lg">
                    <div class="font-bold mb-1">
                        ✅ Reservasi berhasil disimpan
                    </div>
                    <div>${res.message}</div>
                </div>
            `;

            document.getElementById("formReservasi").reset();
        } else {
            resultBox.innerHTML = `
                <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-lg">
                    <div class="font-bold mb-1">
                        ❌ Gagal menyimpan reservasi
                    </div>
                    <div>${res.message}</div>
                </div>
            `;
        }

    } catch (error) {
        resultBox.innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-lg">
                <div class="font-bold mb-1">
                    ❌ Terjadi kesalahan koneksi
                </div>
                <div>Periksa path file ajax_reservasi.php dan koneksi server.</div>
            </div>
        `;

        console.error(error);
    }
});
</script>

</body>
</html>
```
