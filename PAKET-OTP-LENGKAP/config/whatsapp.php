<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Provider pengiriman WhatsApp OTP
    |--------------------------------------------------------------------------
    |
    | driver:
    | - meta             : WhatsApp Cloud API resmi Meta (UTAMA). OTP dikirim
    |                      memakai template yang sudah disetujui Meta.
    |                      Butuh WHATSAPP_PHONE_NUMBER_ID, WHATSAPP_ACCESS_TOKEN,
    |                      WHATSAPP_OTP_TEMPLATE, WHATSAPP_GRAPH_API_VERSION.
    | - cloud_api        : alias lama "meta" (tetap didukung).
    | - twilio           : Twilio Verify — OTP dibuat & diverifikasi Twilio.
    | - twilio_messaging : Twilio Messaging API (eksplisit).
    | - fonnte           : gateway WhatsApp populer di Indonesia.
    | - none             : tidak ada provider aktif (pengiriman dimatikan).
    |
    | JANGAN menaruh token pada frontend / repository. Isi lewat file .env.
    | Kredensial Twilio ada di config/services.php (baca .env).
    |
    */

    'driver' => env('WHATSAPP_DRIVER', 'none'),

    'timeout' => (int) env('WHATSAPP_TIMEOUT', 15),

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Cloud API (Meta)
    |--------------------------------------------------------------------------
    |
    | Endpoint  : POST {base_url}/{graph_api_version}/{phone_number_id}/messages
    |             https://developers.facebook.com/docs/whatsapp/cloud-api/
    |
    | Template  : WAIT_OTP / OTP template ber kategori AUTHENTICATION yang
    |             SUDAH disetujui Meta (WhatsApp Manager > Message Templates).
    |             Bila template memakai tombol copy-code, set
    |             WHATSAPP_OTP_TEMPLATE_HAS_BUTTON=true.
    |
    | Mode uji  : WHATSAPP_TEST_MODE=true membatasi pengiriman hanya ke nomor
    |             yang terdaftar sebagai "recipient testing phone number" di
    |             dashboard Meta (WHATSAPP_TEST_RECIPIENTS, format 628...).
    |             Gunakan Phone Number ID dari nomor uji Meta agar tidak
    |             memakai kuota percakapan berbayar.
    |
    */

    'meta' => [
        'base_url' => env('WHATSAPP_CLOUD_BASE_URL', 'https://graph.facebook.com'),
        'graph_api_version' => ltrim((string) env('WHATSAPP_GRAPH_API_VERSION', 'v24.0'), '/'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        // Template OTP/authentication yang SUDAH DISETUJUI Meta.
        'template' => env('WHATSAPP_OTP_TEMPLATE'),
        'template_lang' => env('WHATSAPP_OTP_TEMPLATE_LANG', 'id'),
        // true bila template memakai tombol copy-code (URL/OTP button) yang perlu diisi.
        'template_has_button' => (bool) env('WHATSAPP_OTP_TEMPLATE_HAS_BUTTON', false),
        // Mode uji Meta (gratis): hanya nomor penerima uji yang boleh dikirimi.
        'test_mode' => (bool) env('WHATSAPP_TEST_MODE', true),
        'test_recipients' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('WHATSAPP_TEST_RECIPIENTS', ''))
        ))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Alias lama (tetap dibaca agar driver "cloud_api" tidak rusak)
    |--------------------------------------------------------------------------
    */

    'cloud_api' => [
        'base_url' => env('WHATSAPP_CLOUD_BASE_URL', 'https://graph.facebook.com'),
        'graph_api_version' => ltrim((string) env('WHATSAPP_GRAPH_API_VERSION', 'v24.0'), '/'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'template' => env('WHATSAPP_OTP_TEMPLATE'),
        'template_lang' => env('WHATSAPP_OTP_TEMPLATE_LANG', 'id'),
        'template_has_button' => (bool) env('WHATSAPP_OTP_TEMPLATE_HAS_BUTTON', false),
        'test_mode' => (bool) env('WHATSAPP_TEST_MODE', true),
        'test_recipients' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('WHATSAPP_TEST_RECIPIENTS', ''))
        ))),
    ],

    'fonnte' => [
        'base_url' => env('FONNTE_BASE_URL', 'https://api.fonnte.com'),
        'token' => env('FONNTE_TOKEN'),
        // Pakai paket "country code" Fonnte, nomor dikirim format 628...
        'country_code' => env('FONNTE_COUNTRY_CODE', '62'),

    ],

];
