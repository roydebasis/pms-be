<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Invoice generation and delivery
    |--------------------------------------------------------------------------
    |
    | Organizations may override these values in their own settings. Generation
    | is idempotent per (lease, period); retries apply to delivery only (DQ-44).
    |
    */

    'invoice' => [
        'day_of_month' => 1,
        'time' => '09:00',
        'max_attempts' => 3,
        'retry_minutes' => [15, 60],
    ],

    'increment' => [
        'proposal_lead_days' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment methods (F-27)
    |--------------------------------------------------------------------------
    | The catalogue drives both validation and the public method endpoint.
    */

    'payment_methods' => [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'card' => 'Card',
        'ach' => 'ACH',
        'check' => 'Check',
        'other' => 'Other',
    ],

    'payment_proof' => [
        'mimes' => 'pdf,jpg,jpeg,png',
        'max_kilobytes' => 10240,
        'signed_url_ttl_minutes' => 10,
    ],

];
