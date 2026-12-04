<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Midtrans Payment Gateway Configuration (UC-23, UC-24, UC-25)
    |--------------------------------------------------------------------------
    | Mode 'simulator' memungkinkan simulasi end-to-end Snap & SHA-512 Webhook
    | secara lokal tanpa ketergantungan ngrok/akun eksternal. Jika akun Midtrans
    | Sandbox tersedia, ubah MIDTRANS_MODE=sandbox dan isi server/client key.
    */
    'mode' => env('MIDTRANS_MODE', env('MIDTRANS_SERVER_KEY') ? 'sandbox' : 'simulator'),

    'server_key' => env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-sigap-pdp-local-dev-secret'),
    'client_key' => env('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-sigap-pdp-local-dev'),

    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

    'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions',

    'api_base_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://api.midtrans.com/v2'
        : 'https://api.sandbox.midtrans.com/v2',

    'snap_js_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',

    'premium_price_idr' => 199000,
    'premium_duration_days' => 30,
];
