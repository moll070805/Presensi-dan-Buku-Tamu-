<?php

return [
    'service_url' => env('OCR_SERVICE_URL', env('FACE_SERVICE_URL', 'http://127.0.0.1:5001')),
    'python_url' => env('OCR_PYTHON_URL', 'http://127.0.0.1:8001'),
    'timeout' => env('OCR_TIMEOUT', 25),
    'connect_timeout' => env('OCR_CONNECT_TIMEOUT', 3),
    'engine' => env('OCR_ENGINE', 'auto'),
];
