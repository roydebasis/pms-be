<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class OrganizationRenterPolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $organization->id);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $organization->id);
    }

    public function view(User $user, OrganizationRenter $organizationRenter): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $organizationRenter->organization_id);
    }

    public function update(User $user, OrganizationRenter $organizationRenter): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $organizationRenter->organization_id);
    }

    public function delete(User $user, OrganizationRenter $organizationRenter): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $organizationRenter->organization_id);
    }
}
