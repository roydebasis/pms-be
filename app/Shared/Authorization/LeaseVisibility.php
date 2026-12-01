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
        $profiles = $tenant->organizationRenters()->get(['id', 'organization_id']);
        $profileIds = $profiles->pluck('id');
        $organizationIds = $profiles->pluck('organization_id')
            ->unique()->map(fn ($id): int => (int) $id)->all();
        $statuses = $action === self::WRITE
            ? [TenancyAccessStatus::ACTIVE]
            : [TenancyAccessStatus::ACTIVE, TenancyAccessStatus::WINDOW, TenancyAccessStatus::READ_ONLY];

        $today = now()->toDateString();

        $leaseIds = LeaseRenter::query()
            ->whereIn('organization_renter_id', $profileIds)
            ->where('invitation_status', InvitationStatus::ACCEPTED)
            ->whereIn('tenancy_access_status', $statuses)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $today))
            ->pluck('lease_id');

        // Mirror RenterLeaseAccess: a profile from another organization must not
        // expose a lease belonging to a different organization in list results.
        return $query->whereIn('id', $leaseIds)
            ->whereIn('organization_id', $organizationIds);
    }
}
