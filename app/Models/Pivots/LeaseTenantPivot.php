<?php

namespace App\Models\Pivots;

use App\Enums\LeaseRenterRole;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot for the Tenant <-> Lease relationship, backed by lease_renters.
 * `is_primary` is derived from the membership role rather than stored twice.
 */
class LeaseTenantPivot extends Pivot
{
    public function getIsPrimaryAttribute(mixed $value): bool
    {
        return $this->renter_role === LeaseRenterRole::PRIMARY->value;
    }
}
