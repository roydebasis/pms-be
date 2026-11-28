<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SSLCommerz (F-31)
    |--------------------------------------------------------------------------
    | Credentials are read from the environment only. Never commit real store
    | credentials. Sandbox and live use different domains and store ids.
    |
    */

    'test_mode' => env('SSLCZ_TESTMODE', true),

    'store_id' => env('SSLCZ_STORE_ID'),

    'store_password' => env('SSLCZ_STORE_PASSWORD'),

    'domains' => [
        'sandbox' => 'https://sandbox.sslcommerz.com',
        'live' => 'https://securepay.sslcommerz.com',
    ],

    'endpoints' => [
        'session' => '/gwprocess/v4/api.php',
        'validate' => '/validator/api/validationserverAPI.php',
        'transaction' => '/validator/api/merchantTransIDvalidationAPI.php',
    ],

    /*
    | Absolute HTTPS URLs that SSLCommerz calls / redirects to. The IPN URL
    | must also be registered in the SSLCommerz merchant panel.
    */
    'callbacks' => [
        'success' => env('SSLCZ_SUCCESS_URL'),
        'fail' => env('SSLCZ_FAIL_URL'),
        'cancel' => env('SSLCZ_CANCEL_URL'),
        'ipn' => env('SSLCZ_IPN_URL'),
    ],

    'timeout' => (int) env('SSLCZ_TIMEOUT', 30),

    // risk_level = 1 payments are held for manual verification when true.
    'risk_hold' => (bool) env('SSLCZ_RISK_HOLD', true),

];
