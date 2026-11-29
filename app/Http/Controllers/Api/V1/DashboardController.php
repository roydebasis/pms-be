<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Reporting\StaffDashboardService;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly StaffDashboardService $dashboard) {}

    public function __invoke(Request $request, OrganizationContext $context): JsonResponse
    {
        $this->authorize('reports.view');

        $organizationId = $context->current()->organizationId;
        abort_unless($organizationId !== null, 404);

        return ApiResponse::success(
            $this->dashboard->summarize($organizationId, $request->user('sanctum')),
        );
    }
}
