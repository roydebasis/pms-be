<?php

namespace App\Shared\Authorization;

use App\Enums\InvitationStatus;
use App\Enums\TenancyAccessStatus;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\OrganizationRenter;
use App\Models\Tenant;

/**
 * Single-record renter authorization (doc 17 §6.2). Mirrors LeaseVisibility.
 */
final class RenterLeaseAccess
{
    public static function can(Tenant $tenant, Lease $lease, string $action = LeaseVisibility::VIEW): bool
    {
        $profile = OrganizationRenter::query()
            ->where('tenant_id', $tenant->id)
            ->where('organization_id', $lease->organization_id)
            ->first();

        if ($profile === null || $profile->tenant_id !== $tenant->id) {
            return false;
        }

        $membership = LeaseRenter::query()
            ->where('organization_renter_id', $profile->id)
            ->where('lease_id', $lease->id)
            ->where('organization_id', $lease->organization_id)
            ->first();

        if ($membership === null || $membership->invitation_status !== InvitationStatus::ACCEPTED) {
            return false;
        }

        $allowed = $action === LeaseVisibility::WRITE
            ? [TenancyAccessStatus::ACTIVE]
            : [TenancyAccessStatus::ACTIVE, TenancyAccessStatus::WINDOW, TenancyAccessStatus::READ_ONLY];

        if (! in_array($membership->tenancy_access_status, $allowed, true)) {
            return false;
        }

        if ($membership->effective_from !== null && $membership->effective_from->isAfter(now()->toDateString())) {
            return false;
        }

        if ($membership->effective_to !== null && $membership->effective_to->isBefore(now()->toDateString())) {
            return false;
        }

        return true;
    }
}
