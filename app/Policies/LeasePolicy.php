<?php

namespace App\Policies;

use App\Models\Lease;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class LeasePolicy
{
    use ChecksOrganizationMembership;

    /**
     * Staff authorization only. Renters are authenticated on the `tenant` guard
     * and authorized through lease memberships, never through this policy.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('leases.view', 'web');
    }

    public function view(User $user, Lease $lease): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $lease->organization_id)
            && $user->hasPermissionTo('leases.view', 'web');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('leases.create', 'web') && $user->activeMemberships()->exists();
    }

    public function update(User $user, Lease $lease): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $lease->organization_id)
            && $user->hasPermissionTo('leases.update', 'web');
    }

    public function delete(User $user, Lease $lease): bool
    {
        return $this->update($user, $lease);
    }

    public function terminate(User $user, Lease $lease): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $lease->organization_id)
            && $user->hasPermissionTo('leases.terminate', 'web');
    }
}
