<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Renter invitation security
    |--------------------------------------------------------------------------
    |
    | Invitation tokens are hashed at rest and single-use. The TTL and throttle
    | limits are policy values (DQ-31), not implementation details, so they live
    | here rather than in actions or jobs.
    |
    */

    'invitation_ttl_days' => 7,

    'invitation_max_attempts' => 5,

    /*
    |--------------------------------------------------------------------------
    | Access lifecycle
    |--------------------------------------------------------------------------
    */

    'access_grace_days' => 30,

    'documents' => [
        'signed_url_ttl_minutes' => 10,
    ],

    'audit' => [
        'retention_days' => 365,
    ],

    'reminders' => [
        'rent_due_days' => 3,
        'lease_expiry_days' => 30,
    ],

];
