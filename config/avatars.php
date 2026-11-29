<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Avatars and logos (F-34, AD-17)
    |--------------------------------------------------------------------------
    | Image-only uploads kept on the private disk and exposed through signed
    | URLs. No public storage or `storage:link` is required.
    |
    */

    'mimes' => 'jpg,jpeg,png,webp',

    'max_kilobytes' => 2048,

    'signed_url_ttl_minutes' => 10,

];
