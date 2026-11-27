<?php

namespace App\Actions;

use App\Models\Lease;
use App\Models\RentIncrementProposal;
use App\Models\Role;
use App\Models\User;
use App\Notifications\RentIncrementProposalRaised;

class RaiseRentIncrementProposalAction
{
    public function execute(Lease $lease): RentIncrementProposal
    {
        $currentRent = $lease->rentEffectiveOn(now());
        $proposedRent = $lease->calculateNextRent();

        $basis = $lease->rent_increment_percent
            ? "{$lease->rent_increment_percent}% annual increment"
            : "Flat +{$lease->rent_increment_flat_amount} increment";

        $proposal = RentIncrementProposal::create([
            'organization_id' => $lease->organization_id,
            'lease_id' => $lease->id,
            'current_rent' => $currentRent,
            'proposed_rent' => $proposedRent,
            'effective_from' => $lease->next_increment_due_date,
            'basis' => $basis,
            'status' => 'pending',
        ]);

        // Queued jobs run without an authenticated user, so resolving roles by
        // name would scope the lookup to organization_id = null and fail.
        $roleIds = Role::where('organization_id', $lease->organization_id)
            ->whereIn('name', ['org_admin', 'property_manager'])
            ->pluck('id');

        User::where('organization_id', $lease->organization_id)
            ->whereHas('roles', fn ($query) => $query->whereIn('roles.id', $roleIds))
            ->get()
            ->each(fn (User $user) => $user->notify(new RentIncrementProposalRaised($proposal)));

        return $proposal;
    }
}
