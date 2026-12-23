<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');

        $tenant->currentAccessToken()?->delete();

        return ApiResponse::success([], 'Logged out.');
    }
}
