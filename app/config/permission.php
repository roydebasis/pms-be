<?php

use App\Models\Role;
use Spatie\Permission\Models\Permission;

return [
    'models' => [
        // Swapped for our org-scoped Role model. Permission model stays default.
        'permission' => Permission::class,
        'role' => Role::class,
    ],

    'table_names' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        'model_has_permissions' => 'model_has_permissions',
        'model_has_roles' => 'model_has_roles',
        'role_has_permissions' => 'role_has_permissions',
    ],

    'column_names' => [
        'role_pivot_key' => 'role_id',
        'permission_pivot_key' => 'permission_id',
        'model_morph_key' => 'model_id',
        'team_foreign_key' => 'organization_id',
    ],

    // We deliberately do NOT use spatie's built-in "teams" feature — see the
    // note in app/Models/Role.php for why (findByName/findById are overridden
    // there instead to scope by the authenticated user's organization).
    'teams' => false,

    'display_permission_in_exception' => false,
    'display_role_in_exception' => false,
    'enable_wildcard_permission' => false,

    'cache' => [
        'expiration_time' => DateInterval::createFromDateString('24 hours'),
        'key' => 'spatie.permission.cache',
        'store' => 'default',
    ],
];
