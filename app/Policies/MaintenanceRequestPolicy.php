<?php

namespace App\Policies;

use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class MaintenanceRequestPolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MaintenanceRequest $request): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $request->organization_id);
    }

    public function create(User $user): bool
    {
        return $user->activeMemberships()->exists();
    }

    public function update(User $user, MaintenanceRequest $request): bool
    {
        return $this->view($user, $request);
    }

    public function delete(User $user, MaintenanceRequest $request): bool
    {
        return false;
    }
}
