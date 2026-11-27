<?php

namespace App\Policies;

use App\Models\Unit;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class UnitPolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('units.view', 'web');
    }

    public function view(User $user, Unit $unit): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $unit->organization_id)
            && $user->hasPermissionTo('units.view', 'web');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('units.create', 'web') && $user->activeMemberships()->exists();
    }

    public function update(User $user, Unit $unit): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $unit->organization_id)
            && $user->hasPermissionTo('units.update', 'web');
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $unit->organization_id)
            && $user->hasPermissionTo('units.delete', 'web');
    }
}
