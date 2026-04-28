<?php
// Pastikan BASE_URL selalu ada
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../../config/config.php';
}
?>

<!-- SIDEBAR -->
<aside class="w-64 bg-white h-screen shadow-md p-5">
    <h2 class="text-lg font-bold text-gray-700 mb-5">Menu</h2>

    <ul class="space-y-3">
        <li>
            <a href="<?= BASE_URL ?>controllers/admin/dashboard_all_in_on.php"
               class="block p-3 rounded-lg bg-gray-100 hover:bg-gray-200">
               📊 Dashboard
            </a>
        </li>

        <li>
            <a href="<?= BASE_URL ?>controllers/admin/reservasi.php"
               class="block p-3 rounded-lg bg-gray-100 hover:bg-gray-200">
               📁 Data Reservasi
            </a>
        </li>

        <li>
            <a href="<?= BASE_URL ?>auth/logout.php"
               class="block p-3 rounded-lg bg-red-500 text-white hover:bg-red-600">
               🚪 Logout
            </a>
        </li>
    </ul>
</aside>

<!-- CONTENT WRAPPER -->
<div class="flex-1 p-6">
