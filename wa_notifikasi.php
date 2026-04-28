<?php

/*
|--------------------------------------------------------------------------
| wa_notifikasi.php
|--------------------------------------------------------------------------
| Versi ini TIDAK memakai Fonnte / API
| tetapi langsung redirect ke WhatsApp seperti file lama
|
| Saat admin melakukan aksi:
| - konfirmasi
| - pembatalan
| - sudah dilayani
|
| maka sistem akan membuka WhatsApp langsung
|--------------------------------------------------------------------------
*/

function kirimWhatsApp($nomor, $nama, $jadwal, $status)
{
    // nomor admin opsional
    $admin = "083197242550";

    // rapikan nomor WA
    $nomor = preg_replace('/[^0-9]/', '', $nomor);

    // ubah 08xxxx menjadi 628xxxx
    if (substr($nomor, 0, 1) == "0") {
        $nomor = "62" . substr($nomor, 1);
    }

    /* =========================================
       TEMPLATE PESAN
    ========================================= */

    switch ($status) {

        case 'dikonfirmasi':
            $pesan = "Halo $nama,\n\n"
                . "Reservasi Anda telah DIKONFIRMASI.\n"
                . "Jadwal Booking: $jadwal\n\n"
                . "Silakan datang sesuai jadwal yang telah ditentukan.\n\n"
                . "Admin: $admin";
            break;

        case 'dibatalkan':
            $pesan = "Halo $nama,\n\n"
                . "Mohon maaf, reservasi Anda telah DIBATALKAN.\n"
                . "Jadwal Booking: $jadwal\n\n"
                . "Silakan hubungi admin untuk informasi lebih lanjut.\n\n"
                . "Admin: $admin";
            break;

        case 'sudah dilayani':
            $pesan = "Halo $nama,\n\n"
                . "Pelayanan Anda telah SELESAI / SUDAH DILAYANI.\n\n"
                . "Terima kasih telah menggunakan layanan kami.\n\n"
                . "Admin: $admin";
            break;

        default:
            return false;
    }

    /* =========================================
       REDIRECT KE WHATSAPP
    ========================================= */

    $pesanEncoded = urlencode($pesan);

    $url = "https://wa.me/" . $nomor . "?text=" . $pesanEncoded;

    echo json_encode([
        'success' => true,
        'redirect_wa' => $url
    ]);

    exit;
}