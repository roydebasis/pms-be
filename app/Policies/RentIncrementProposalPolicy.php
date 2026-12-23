<?php

namespace App\Policies;

use App\Models\RentIncrementProposal;
use App\Models\User;

class RentIncrementProposalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('rent_increment_proposals.view', 'web');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('rent_increment_proposals.review', 'web');
    }

    public function update(User $user, RentIncrementProposal $proposal): bool
    {
        // "update" here means "review" (approve/reject). Org isolation is
        // already enforced by the BelongsToOrganization global scope.
        return $user->hasPermissionTo('rent_increment_proposals.review', 'web');
    }
}
