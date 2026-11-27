<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class RolePolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('roles.view', 'web');
    }

    public function view(User $user, Role $role): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $role->organization_id)
            && $user->hasPermissionTo('roles.view', 'web');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('roles.manage', 'web');
    }

    public function update(User $user, Role $role): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $role->organization_id)
            && $user->hasPermissionTo('roles.manage', 'web');
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->update($user, $role);
    }
}
