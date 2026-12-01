<?php

return [
    'jam_masuk' => env('KERJA_JAM_MASUK', '08:00'),
    'jam_pulang' => env('KERJA_JAM_PULANG', '16:00'),
    'toleransi_menit' => (int) env('KERJA_TOLERANSI_MENIT', 15),
];
