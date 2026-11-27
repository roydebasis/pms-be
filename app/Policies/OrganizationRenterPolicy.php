<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\User;

class OrganizationRenterPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->belongsToOrganization($user, $organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->belongsToOrganization($user, $organization);
    }

    public function view(User $user, OrganizationRenter $organizationRenter): bool
    {
        return $user->organization_id === $organizationRenter->organization_id;
    }

    public function update(User $user, OrganizationRenter $organizationRenter): bool
    {
        return $user->organization_id === $organizationRenter->organization_id;
    }

    public function delete(User $user, OrganizationRenter $organizationRenter): bool
    {
        return $user->organization_id === $organizationRenter->organization_id;
    }

    private function belongsToOrganization(User $user, Organization $organization): bool
    {
        return $user->organization_id === $organization->id;
    }
}
