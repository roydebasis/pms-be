<?php

namespace App\Policies;

use App\Models\Lease;
use App\Models\Tenant;
use App\Shared\Authorization\LeaseVisibility;
use App\Shared\Authorization\RenterLeaseAccess;

/**
 * Renter-side policy. Renters authenticate on the `tenant` guard; this policy
 * is deliberately separate from the staff LeasePolicy.
 */
class RenterLeasePolicy
{
    public function view(Tenant $tenant, Lease $lease): bool
    {
        return RenterLeaseAccess::can($tenant, $lease, LeaseVisibility::VIEW);
    }

    public function update(Tenant $tenant, Lease $lease): bool
    {
        return RenterLeaseAccess::can($tenant, $lease, LeaseVisibility::WRITE);
    }
}
