<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use App\Shared\Authorization\LeaseVisibility;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class MeController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function __invoke(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');

        $avatar = $this->uploads->metadata($tenant->avatar_path);

        if ($avatar['path_set']) {
            $avatar['url'] = URL::temporarySignedRoute(
                'renter.avatars.serve',
                now()->addMinutes((int) config('avatars.signed_url_ttl_minutes', 10)),
                ['tenant' => $tenant->id, 'tenant_id' => $tenant->id],
            );
        }

        $organizationIds = LeaseVisibility::scopeForTenant(Lease::query(), $tenant)
            ->pluck('organization_id')
            ->unique()
            ->values();

        $organizations = Organization::query()
            ->whereIn('id', $organizationIds)
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Organization $organization): array => [
                'id' => $organization->id,
                'name' => $organization->name,
            ])
            ->all();

        $abilities = $organizationIds->isEmpty()
            ? []
            : ['view_ledger', 'pay', 'download_statement'];

        return ApiResponse::success([
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'email_verified_at' => $tenant->email_verified_at?->toISOString(),
                'avatar' => $avatar,
                'abilities' => $abilities,
            ],
            'organizations' => $organizations,
        ]);
    }
}
