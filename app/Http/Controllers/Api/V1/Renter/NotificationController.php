<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenant = $request->user('tenant');
        $notifications = $tenant->notifications()->latest()
            ->paginate(20)
            ->through(fn ($notification): array => [
                'id' => $notification->id,
                'type' => $notification->type,
                'data' => $notification->data,
                'read_at' => $notification->read_at?->toISOString(),
                'created_at' => $notification->created_at?->toISOString(),
            ]);

        return ApiResponse::paginated($notifications);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $notification = $request->user('tenant')->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return ApiResponse::success([], 'Notification marked as read.');
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user('tenant')->unreadNotifications->each(fn ($notification) => $notification->markAsRead());

        return ApiResponse::success([], 'All notifications marked as read.');
    }
}
