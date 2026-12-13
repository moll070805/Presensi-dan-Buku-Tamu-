<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | Berisi kredensial layanan pihak ketiga. Nilai sensitif HANYA diambil dari
    | file .env dan tidak boleh ditulis langsung di sini.
    |
    */

    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        // Bila diisi, driver "twilio" memakai Twilio Verify (OTP dikelola Twilio).
        'verify_service_sid' => env('TWILIO_VERIFY_SERVICE_SID'),
        // Pengirim WhatsApp untuk driver eksplisit "twilio_messaging".
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
        // Kanal Verify: whatsapp (default) atau sms.
        'verify_channel' => env('TWILIO_VERIFY_CHANNEL', 'whatsapp'),
    ],

    'fonnte' => [
        'base_url' => env('FONNTE_BASE_URL', 'https://api.fonnte.com'),
        'token' => env('FONNTE_TOKEN'),
        'timeout' => (int) env('WHATSAPP_TIMEOUT', 15),
    ],

];
