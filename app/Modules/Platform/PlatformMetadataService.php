<?php

namespace App\Modules\Platform;

use App\Enums\PlatformAdminRole;
use App\Models\Organization;
use App\Models\PlatformAdmin;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Central place for metadata visibility rules. Never returns operational
 * tenant data — only organizations and their plans.
 */
class PlatformMetadataService
{
    /**
     * @return LengthAwarePaginator<Organization>
     */
    public function organizationsVisibleTo(PlatformAdmin $admin): LengthAwarePaginator
    {
        $query = Organization::query()->with('plan')->orderBy('id');

        if ($admin->role === PlatformAdminRole::AGENT) {
            $query->whereIn('id', $admin->activeGrants()->pluck('organization_id'));
        }

        return $query->paginate(20);
    }

    public function canViewOrganization(PlatformAdmin $admin, Organization $organization): bool
    {
        return $admin->canViewOrganization($organization->id);
    }
}
