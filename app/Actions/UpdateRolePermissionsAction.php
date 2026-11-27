<?php

namespace App\Actions;

use App\Models\Role;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

class UpdateRolePermissionsAction
{
    public function execute(Role $role, array $permissionNames): Role
    {
        $valid = Permission::whereIn('name', $permissionNames)->pluck('name')->all();
        $invalid = array_diff($permissionNames, $valid);

        if (! empty($invalid)) {
            throw ValidationException::withMessages([
                'permissions' => 'Unknown permission(s): '.implode(', ', $invalid),
            ]);
        }

        // Renaming/deleting is blocked for system roles (see DeleteRoleAction and
        // the controller, which doesn't expose a rename endpoint) but editing
        // WHICH permissions a default role carries is exactly the point of this
        // feature, so that's allowed even for is_system roles.
        $role->syncPermissions($permissionNames);

        return $role;
    }
}
