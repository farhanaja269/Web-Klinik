<?php
session_start();
require_once __DIR__ . '/../../config/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: " . BASE_URL . "auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - drg Pasri</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

<nav class="bg-white shadow-md px-6 py-4 flex justify-between items-center">
    <h1 class="text-xl font-semibold text-gray-700">Admin Panel - drg Pasri</h1>

    <a href="<?= BASE_URL ?>auth/logout.php"
       class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600">
        Logout
    </a>
</nav>

<div class="flex">
