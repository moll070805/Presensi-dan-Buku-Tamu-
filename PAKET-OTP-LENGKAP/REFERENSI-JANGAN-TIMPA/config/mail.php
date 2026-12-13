<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | MAIL_MAILER menentukan metode pengiriman default.
    | - log  : email hanya ditulis ke storage/logs/laravel.log (mode dev/test)
    | - smtp : email benar-benar dikirim via server SMTP (produksi)
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            // MAIL_SCHEME diutamakan. Bila kosong, diturunkan dari MAIL_ENCRYPTION
            // agar tetap kompatibel dengan konfigurasi gaya lama:
            //   tls -> null (port 587, STARTTLS otomatis)
            //   ssl -> smtps (port 465, TLS implisit)
            'scheme' => env('MAIL_SCHEME') ?: (in_array(env('MAIL_ENCRYPTION'), ['ssl', 'smtps'], true) ? 'smtps' : null),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => env('MAIL_TIMEOUT', null),
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
            'verify_peer' => env('MAIL_VERIFY_PEER', true),
            'verify_peer_name' => env('MAIL_VERIFY_PEER_NAME', true),
            'verify_peer_ssl' => env('MAIL_VERIFY_PEER_SSL', true),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Sistem Absensi Peserta Magang'),
    ],

    'markdown' => [
        'theme' => 'default',
        'paths' => [
            resource_path('views/vendor/mail'),
        ],
    ],

];
