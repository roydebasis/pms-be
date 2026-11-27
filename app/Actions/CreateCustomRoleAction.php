<?php

namespace App\Actions;

use App\Models\Organization;
use App\Models\Role;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

class CreateCustomRoleAction
{
    public function execute(Organization $organization, string $name, array $permissionNames): Role
    {
        $this->assertValidPermissions($permissionNames);

        if (Role::where('organization_id', $organization->id)->where('name', $name)->exists()) {
            throw ValidationException::withMessages(['name' => 'A role with this name already exists in your organization.']);
        }

        $role = Role::create([
            'organization_id' => $organization->id,
            'name' => $name,
            'guard_name' => 'web',
            'is_system' => false,
        ]);

        $role->syncPermissions($permissionNames);

        return $role;
    }

    private function assertValidPermissions(array $permissionNames): void
    {
        $valid = Permission::whereIn('name', $permissionNames)->pluck('name')->all();
        $invalid = array_diff($permissionNames, $valid);

        if (! empty($invalid)) {
            throw ValidationException::withMessages([
                'permissions' => 'Unknown permission(s): '.implode(', ', $invalid),
            ]);
        }
    }
}
