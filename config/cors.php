<?php

return [
    // Sanctum's CSRF-cookie route and every API route need CORS + credentials
    // enabled for a cross-origin Vue SPA to authenticate via session cookie.
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Must be the Vue app's exact origin — a wildcard ('*') is rejected by
    // browsers once supports_credentials is true, so don't use '*' here.
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('FRONTEND_URL', 'http://localhost:5173')),
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Required for the session cookie (Sanctum SPA auth) to be sent/accepted
    // cross-origin. Without this, login will appear to succeed but every
    // subsequent request will be treated as a guest.
    'supports_credentials' => false, // since using bearer token
];
