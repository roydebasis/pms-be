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

    /*
    |--------------------------------------------------------------------------
    | Occupant identity documents (F-32)
    |--------------------------------------------------------------------------
    |
    | One optional PDF/image per occupant (NID, passport or birth certificate).
    | Staff-managed, but kept beside the document policy so upload limits stay
    | consistent with tenant and property documents. Signed URLs reuse the
    | documents.signed_url_ttl_minutes value.
    |
    */

    'occupant_documents' => [
        'mimes' => 'pdf,jpg,jpeg,png',
        'max_kilobytes' => 10240,
    ],

    'audit' => [
        'retention_days' => 365,
    ],

    'reminders' => [
        'rent_due_days' => 3,
        'lease_expiry_days' => 30,
    ],

];
