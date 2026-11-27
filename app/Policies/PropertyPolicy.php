<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class PropertyPolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('properties.view', 'web');
    }

    public function view(User $user, Property $property): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $property->organization_id)
            && $user->hasPermissionTo('properties.view', 'web');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('properties.create', 'web') && $user->activeMemberships()->exists();
    }

    public function update(User $user, Property $property): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $property->organization_id)
            && $user->hasPermissionTo('properties.update', 'web');
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $property->organization_id)
            && $user->hasPermissionTo('properties.delete', 'web');
    }
}
