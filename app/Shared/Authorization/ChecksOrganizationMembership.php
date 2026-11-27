<?php

namespace App\Shared\Authorization;

use App\Models\User;

/**
 * Org-scoped policy checks that use active membership, never the legacy
 * users.organization_id column (DQ-01, AD-15).
 */
trait ChecksOrganizationMembership
{
    protected function belongsToActiveOrganization(User $user, int $organizationId): bool
    {
        return $user->memberships()
            ->active()
            ->where('organization_id', $organizationId)
            ->exists();
    }
}
