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
    // Masa berlaku baris lokal saat memakai Twilio Verify (kode dikelola Twilio,
    // defaultnya 10 menit) agar tidak kedaluwarsa lebih cepat dari kode Twilio.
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
    |
    | Daftar peran (dipisah koma) yang boleh meminta OTP WhatsApp. Peserta
    | memakai nomor yang sama dengan data peserta_magang.no_hp / users.no_telp.
    |
    */

    'whatsapp_roles' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('OTP_WHATSAPP_ROLES', 'peserta'))
    ))),

];
