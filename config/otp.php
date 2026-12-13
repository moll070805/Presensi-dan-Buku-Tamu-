<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Masa berlaku & batas percobaan OTP
    |--------------------------------------------------------------------------
    */

    'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
    'reset_ttl_minutes' => (int) env('OTP_RESET_TTL_MINUTES', 15),
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
    'verify_ttl_minutes' => (int) env('OTP_VERIFY_TTL_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Nama pengirim & identitas yang tampil pada pesan
    |--------------------------------------------------------------------------
    */

    'app_label' => env('OTP_APP_LABEL', 'ABSENSI MAGANG'),

    /*
    |--------------------------------------------------------------------------
    | Peran yang boleh memakai pemulihan via WhatsApp
    |--------------------------------------------------------------------------
    */

    'whatsapp_roles' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('OTP_WHATSAPP_ROLES', 'admin,pembimbing,kabid,petugas,peserta'))
    ))),

];
