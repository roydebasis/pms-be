<?php

namespace App\Policies;

use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class UserPolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('users.view', 'web');
    }

    public function view(User $user, User $target): bool
    {
        return $this->belongsToActiveOrganization($user, $this->organizationIdFor($target))
            && $user->hasPermissionTo('users.view', 'web');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('users.invite', 'web');
    }

    public function update(User $user, User $target): bool
    {
        return $this->belongsToActiveOrganization($user, $this->organizationIdFor($target))
            && $user->hasPermissionTo('users.update', 'web');
    }

    public function delete(User $user, User $target): bool
    {
        return $this->belongsToActiveOrganization($user, $this->organizationIdFor($target))
            && $user->hasPermissionTo('users.delete', 'web');
    }

    private function organizationIdFor(User $target): int
    {
        $membership = $target->activeMemberships()->orderBy('id')->first();

        return (int) ($membership?->organization_id ?? $target->organization_id);
    }
}
