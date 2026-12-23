<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\NotificationPreferencesRequest;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationPreferenceController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');

        return ApiResponse::success($tenant->resolvedNotificationPreferences());
    }

    public function update(NotificationPreferencesRequest $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');

        $preferences = $tenant->mergeNotificationPreferences($request->validated());
        $tenant->notification_preferences = $preferences;
        $tenant->save();

        return ApiResponse::success($preferences, 'Notification preferences updated.');
    }
}
