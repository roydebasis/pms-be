<?php

namespace App\Modules\Platform;

use App\Enums\PlatformAdminRole;
use App\Models\Organization;
use App\Models\PlatformAdmin;
use Illuminate\Database\Eloquent\Collection;

/**
 * Central place for metadata visibility rules. Never returns operational
 * tenant data — only organizations and their plans.
 */
class PlatformMetadataService
{
    /**
     * @return Collection<int, Organization>
     */
    public function organizationsVisibleTo(PlatformAdmin $admin): Collection
    {
        $query = Organization::query()->with('plan')->orderBy('id');

        if ($admin->role === PlatformAdminRole::AGENT) {
            $query->whereIn('id', $admin->activeGrants()->pluck('organization_id'));
        }

        return $query->get();
    }

    public function canViewOrganization(PlatformAdmin $admin, Organization $organization): bool
    {
        return $admin->canViewOrganization($organization->id);
    }
}
