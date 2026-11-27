<?php

use App\Shared\Authorization\PlatformAbilities;

return [

    /*
    |--------------------------------------------------------------------------
    | Platform abilities by role
    |--------------------------------------------------------------------------
    |
    | Platform identities are separate from staff users (DQ-02). Abilities are
    | explicit; there is no blanket bypass. The agent role can read metadata but
    | only sees a specific organization through an active support grant.
    |
    */

    'roles' => [
        'admin' => ['*'],
        'lead' => [
            PlatformAbilities::ORGANIZATIONS_VIEW,
            PlatformAbilities::ORGANIZATIONS_MANAGE,
            PlatformAbilities::PLANS_VIEW,
            PlatformAbilities::PLANS_MANAGE,
            PlatformAbilities::SUPPORT_GRANT,
            PlatformAbilities::SUPPORT_REVOKE,
            PlatformAbilities::AUDIT_VIEW,
        ],
        'agent' => [
            PlatformAbilities::ORGANIZATIONS_VIEW,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional demo bootstrap
    |--------------------------------------------------------------------------
    |
    | No platform admin is created unless these values are supplied via the
    | environment. Never commit production credentials.
    |
    */

    'bootstrap' => [
        'name' => env('PLATFORM_ADMIN_NAME'),
        'email' => env('PLATFORM_ADMIN_EMAIL'),
        'password' => env('PLATFORM_ADMIN_PASSWORD'),
    ],

];
