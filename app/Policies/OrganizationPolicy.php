<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Organization $organization): bool
    {
        return $this->isMember($user, $organization);
    }

    public function activate(User $user, Organization $organization): bool
    {
        return $this->isMember($user, $organization);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Organization $organization): bool
    {
        return false;
    }

    /**
     * Logo uploads are an org-admin capability (AD-17): there is no
     * `organizations.*` permission, so `users.update` is the existing
     * administrative proxy. Organization metadata itself stays platform-only.
     */
    public function updateLogo(User $user, Organization $organization): bool
    {
        return $this->isMember($user, $organization)
            && $user->hasPermissionTo('users.update', 'web');
    }

    public function delete(User $user, Organization $organization): bool
    {
        return false;
    }

    public function restore(User $user, Organization $organization): bool
    {
        return false;
    }

    public function forceDelete(User $user, Organization $organization): bool
    {
        return false;
    }

    private function isMember(User $user, Organization $organization): bool
    {
        return $user->memberships()
            ->active()
            ->where('organization_id', $organization->id)
            ->exists();
    }
}
