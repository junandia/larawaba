<?php

return [
    'api_token' => env('WABA_TOKEN'),
    'phone_number_id' => env('WABA_PHONE_ID'),
    'verify_token' => env('WABA_VERIFY_TOKEN'), // Untuk verifikasi webhook (GET)
    // Meta App Secret untuk verifikasi signature X-Hub-Signature-256.
    // WAJIB sejak v2.0.0: webhook POST ditolak bila ini kosong.
    'app_secret' => env('WABA_APP_SECRET'),
    'version' => env('WABA_GRAPH_VERSION', 'v27.0'),
    'timeout' => (int) env('WABA_TIMEOUT', 30),
];
