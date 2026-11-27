<?php

namespace App\Actions;

use App\Models\Lease;
use App\Models\LeaseRentRevision;
use Carbon\Carbon;

/**
 * Applies a rent change to a lease from a given date forward — e.g. an
 * annual increment. Closes off the prior revision and updates the lease's
 * cached "current" monthly_rent (used for display/new-charge defaults),
 * without touching any already-generated RentCharge rows.
 */
class ApplyRentIncrementAction
{
    public function execute(Lease $lease, float $newMonthlyRent, Carbon $effectiveFrom, ?string $reason = 'Annual increment'): LeaseRentRevision
    {
        $revision = LeaseRentRevision::createFor($lease, $newMonthlyRent, $effectiveFrom, $reason);

        // Keep monthly_rent as a convenience "current rate" cache only —
        // RentCharge generation never reads this directly (see rentEffectiveOn()).
        $lease->update(['monthly_rent' => $newMonthlyRent]);

        return $revision;
    }
}
