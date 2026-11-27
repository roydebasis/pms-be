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

];
