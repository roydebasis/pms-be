<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Enums\PlatformAdminRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Platform\StoreSupportGrantRequest;
use App\Http\Resources\Api\V1\SupportGrantResource;
use App\Models\PlatformAdmin;
use App\Models\RenterAuditLog;
use App\Models\SupportGrant;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportGrantController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');
        $query = SupportGrant::query()->orderBy('id');

        if ($admin->role === PlatformAdminRole::AGENT) {
            $query->where('platform_admin_id', $admin->id);
        }

        $grants = $query->paginate(20)
            ->through(fn (SupportGrant $grant): SupportGrantResource => new SupportGrantResource($grant));

        return ApiResponse::paginated($grants);
    }

    public function store(StoreSupportGrantRequest $request): JsonResponse
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');
        $data = $request->validated();

        $grant = SupportGrant::create($data);
        RenterAuditLog::create([
            'event_type' => 'support_grant.created',
            'actor_type' => 'platform_admin',
            'actor_id' => $admin->id,
            'organization_id' => $grant->organization_id,
            'meta' => ['grant_id' => $grant->id, 'reason' => $grant->reason],
            'created_at' => now(),
        ]);

        return ApiResponse::success(new SupportGrantResource($grant), 'Support grant created.', 201);
    }

    public function show(SupportGrant $supportGrant): JsonResponse
    {
        return ApiResponse::success(new SupportGrantResource($supportGrant));
    }

    public function revoke(Request $request, SupportGrant $supportGrant): JsonResponse
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');

        abort_unless($supportGrant->isActive(), 422, 'This grant is no longer active.');

        $supportGrant->update(['revoked_at' => now()]);
        RenterAuditLog::create([
            'event_type' => 'support_grant.revoked',
            'actor_type' => 'platform_admin',
            'actor_id' => $admin->id,
            'organization_id' => $supportGrant->organization_id,
            'meta' => ['grant_id' => $supportGrant->id],
            'created_at' => now(),
        ]);

        return ApiResponse::success([], 'Support grant revoked.');
    }
}
