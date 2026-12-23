<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\NotificationPreferencesRequest;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationPreferenceController extends Controller
{
    public function show(Request $request, User $targetUser, OrganizationContext $context): JsonResponse
    {
        $this->assertMember($targetUser, $context);
        $this->authorize('view', $targetUser);

        return ApiResponse::success($targetUser->resolvedNotificationPreferences());
    }

    public function update(
        NotificationPreferencesRequest $request,
        User $targetUser,
        OrganizationContext $context,
    ): JsonResponse {
        $this->assertMember($targetUser, $context);
        $this->authorize('update', $targetUser);

        $preferences = $targetUser->mergeNotificationPreferences($request->validated());
        $targetUser->notification_preferences = $preferences;
        $targetUser->save();

        return ApiResponse::success($preferences, 'Notification preferences updated.');
    }

    private function assertMember(User $targetUser, OrganizationContext $context): void
    {
        $organizationId = $context->current()->organizationId;

        abort_unless(
            $organizationId !== null
                && $targetUser->memberships()->active()->where('organization_id', $organizationId)->exists(),
            404,
        );
    }
}
