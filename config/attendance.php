<?php

return [
    'base_url' => env('API_BASE_URL', 'https://web.kobin.co.id/api/hris'),
    'mode' => env('API_MODE', 'live'),

    // Link slip gaji bertanda tangan HMAC (lihat docs/api_slip.md)
    'slip_secret' => env('SLIP_SECRET', 'GANTI-DENGAN-STRING-ACAK-MIN-32-KARAKTER-INI'),
    'slip_base' => env('SLIP_BASE', 'https://web.kobin.co.id:3000/slip_gaji'),
];