<?php

namespace App\Policies;

use App\Models\RentCharge;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class RentChargePolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user): bool
    {
        return $user->activeMemberships()->exists()
            && $user->hasPermissionTo('rent_charges.view', 'web');
    }

    public function view(User $user, RentCharge $charge): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $charge->organization_id);
    }

    public function create(User $user): bool
    {
        return $user->activeMemberships()->exists();
    }

    public function update(User $user, RentCharge $charge): bool
    {
        return false;
    }

    public function resendInvoice(User $user, RentCharge $charge): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $charge->organization_id)
            && $user->hasPermissionTo('rent_charges.view', 'web');
    }

    public function delete(User $user, RentCharge $charge): bool
    {
        return false;
    }
}
