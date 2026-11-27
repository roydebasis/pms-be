<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\PlatformAdmin;
use App\Modules\Platform\PlatformMetadataService;
use App\Modules\Platform\ReadModels\OrganizationMetadata;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationsController extends Controller
{
    public function index(Request $request, PlatformMetadataService $service): JsonResponse
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');

        $organizations = $service->organizationsVisibleTo($admin)
            ->map(fn (Organization $organization): array => OrganizationMetadata::fromOrganization($organization)->toArray())
            ->all();

        return ApiResponse::success($organizations);
    }

    public function show(
        Organization $organization,
        Request $request,
        PlatformMetadataService $service,
    ): JsonResponse {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');

        abort_unless($service->canViewOrganization($admin, $organization), 404);

        return ApiResponse::success(
            OrganizationMetadata::fromOrganization($organization->load('plan'))->toArray(),
        );
    }
}
