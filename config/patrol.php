<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Secret QR Code Checkpoint
    |--------------------------------------------------------------------------
    |
    | Kunci HMAC untuk menandatangani payload QR perimeter agar bisa
    | divalidasi secara offline di perangkat petugas. Jika kosong, aplikasi
    | memakai APP_KEY sebagai fallback (jangan ganti APP_KEY setelah label
    | dicetak, karena tanda tangan lama menjadi tidak valid).
    |
    */

    'qr_secret' => env('CHECKPOINT_QR_SECRET'),
];
