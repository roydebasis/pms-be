<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class PaymentPolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $payment->organization_id);
    }

    public function create(User $user): bool
    {
        return $user->activeMemberships()->exists();
    }

    public function update(User $user, Payment $payment): bool
    {
        return false;
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }
}
