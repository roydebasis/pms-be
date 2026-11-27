<?php

namespace App\Shared\Authorization;

use App\Enums\InvitationStatus;
use App\Enums\TenancyAccessStatus;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Query-level authorization for renter lease visibility (AD-04).
 * Kept beside RenterLeaseAccess so list and detail checks share one derivation.
 */
final class LeaseVisibility
{
    public const VIEW = 'view';

    public const WRITE = 'write';

    /**
     * @param  Builder<Lease>  $query
     * @return Builder<Lease>
     */
    public static function scopeForTenant(Builder $query, Tenant $tenant, string $action = self::VIEW): Builder
    {
        $profileIds = $tenant->organizationRenters()->pluck('id');
        $statuses = $action === self::WRITE
            ? [TenancyAccessStatus::ACTIVE]
            : [TenancyAccessStatus::ACTIVE, TenancyAccessStatus::WINDOW, TenancyAccessStatus::READ_ONLY];

        $leaseIds = LeaseRenter::query()
            ->whereIn('organization_renter_id', $profileIds)
            ->where('invitation_status', InvitationStatus::ACCEPTED)
            ->whereIn('tenancy_access_status', $statuses)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhere('effective_from', '<=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', now()->toDateString()))
            ->pluck('lease_id');

        return $query->whereIn('id', $leaseIds);
    }
}
