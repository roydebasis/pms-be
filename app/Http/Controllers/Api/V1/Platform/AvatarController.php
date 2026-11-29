<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformAdmin;
use App\Models\RenterAuditLog;
use App\Shared\ApiResponse;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function store(Request $request): JsonResponse
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');
        $data = $request->validate($this->rules());

        $previous = $admin->avatar_path;
        $path = $this->uploads->store($data['file'], 'avatars/platform-admins/'.$admin->id);

        DB::transaction(function () use ($admin, $path): void {
            $admin->update(['avatar_path' => $path]);
            $this->audit('platform_admin.avatar.uploaded', $admin->id, ['platform_admin_id' => $admin->id]);
        });
        $this->uploads->deletePrevious($previous, $path);

        return ApiResponse::success($this->uploads->metadata($path), 'Avatar uploaded.', 201);
    }

    public function show(Request $request): JsonResponse
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');
        abort_unless($this->uploads->exists($admin->avatar_path), 404);

        $ttl = now()->addMinutes((int) config('avatars.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$this->uploads->metadata($admin->avatar_path),
            'url' => URL::temporarySignedRoute('platform.avatars.serve', $ttl, [
                'admin' => $admin->id,
                'admin_id' => $admin->id,
            ]),
        ]);
    }

    public function serve(Request $request, PlatformAdmin $admin): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless((int) $request->query('admin_id') === $admin->id, 404);
        abort_unless($admin->is_active, 404);
        abort_unless($this->uploads->exists($admin->avatar_path), 404);

        $this->audit('platform_admin.avatar.accessed', $admin->id, ['platform_admin_id' => $admin->id]);

        return $this->uploads->download($admin->avatar_path, basename($admin->avatar_path));
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return ['file' => $this->uploads->rules(
            (string) config('avatars.mimes', 'jpg,jpeg,png,webp'),
            (int) config('avatars.max_kilobytes', 2048),
            true,
        )];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function audit(string $eventType, int $adminId, array $meta): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'platform_admin',
            'actor_id' => $adminId,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }
}
