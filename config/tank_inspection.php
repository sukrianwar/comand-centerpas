<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Email Approver Pengecekan Mobil Tangki
    |--------------------------------------------------------------------------
    |
    | Daftar email tetap yang menerima permintaan approval pengecekan mobil
    | tangki. Pisahkan dengan koma di environment variable.
    |
    */

    'approval_emails' => array_values(array_filter(array_map(
        fn (string $email) => trim($email),
        explode(',', (string) env('TANK_INSPECTION_APPROVAL_EMAILS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Nomor WhatsApp Pengingat Approval
    |--------------------------------------------------------------------------
    |
    | Daftar nomor tetap penerima notifikasi WhatsApp pengecekan mobil tangki.
    | Pisahkan dengan koma di environment variable. Nomor HP user aktif dengan
    | role Super Admin, Admin, dan Supervisor juga otomatis menerima notifikasi.
    |
    */

    'approval_wa_numbers' => array_values(array_filter(array_map(
        fn (string $number) => trim($number),
        explode(',', (string) env('TANK_INSPECTION_APPROVAL_WA_NUMBERS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku Link Approval
    |--------------------------------------------------------------------------
    |
    | Lama link approval (signed URL) di email tetap valid, dalam jam.
    |
    */

    'approval_link_ttl_hours' => (int) env('TANK_INSPECTION_LINK_TTL_HOURS', 168),
];
