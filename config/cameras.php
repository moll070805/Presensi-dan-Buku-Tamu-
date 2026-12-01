<?php

return [
    'absen' => [
        'id' => 'absen',
        'label' => env('HIK_ABSEN_LABEL', 'HIKVISION ABSEN'),
        'type' => 'hikvision',
        'purpose' => 'absen',
        'snapshot_url' => env('HIK_ABSEN_SNAPSHOT_URL', ''),
        'rtsp_url' => env('HIK_ABSEN_RTSP_URL', ''),
        'stream_url' => env('HIK_ABSEN_STREAM_URL', ''),
        'username' => env('HIK_ABSEN_USER', ''),
        'password' => env('HIK_ABSEN_PASS', ''),
        'timeout' => (int) env('HIK_TIMEOUT', 8),
    ],
    'cctv' => [
        'id' => 'cctv',
        'label' => env('HIK_CCTV_LABEL', 'CCTV TAMU'),
        'type' => 'hikvision',
        'purpose' => 'tamu',
        'snapshot_url' => env('HIK_CCTV_SNAPSHOT_URL', ''),
        'rtsp_url' => env('HIK_CCTV_RTSP_URL', ''),
        'stream_url' => env('HIK_CCTV_STREAM_URL', ''),
        'username' => env('HIK_CCTV_USER', ''),
        'password' => env('HIK_CCTV_PASS', ''),
        'timeout' => (int) env('HIK_TIMEOUT', 8),
    ],
    'webcam' => [
        'id' => 'webcam',
        'label' => env('WEBCAM_LABEL', 'WEBCAM REGISTRASI'),
        'type' => 'webcam',
        'purpose' => 'registrasi',
        'snapshot_url' => '',
        'stream_url' => '',
        'username' => '',
        'password' => '',
        'timeout' => 0,
    ],
];
