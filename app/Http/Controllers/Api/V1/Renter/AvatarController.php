<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\RenterAuditLog;
use App\Models\Tenant;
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
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $data = $request->validate($this->rules());

        $previous = $tenant->avatar_path;
        $path = $this->uploads->store($data['file'], 'avatars/tenants/'.$tenant->id);

        DB::transaction(function () use ($tenant, $path): void {
            $tenant->update(['avatar_path' => $path]);
            $this->audit('tenant.avatar.uploaded', $tenant->id, ['tenant_id' => $tenant->id]);
        });
        $this->uploads->deletePrevious($previous, $path);

        return ApiResponse::success($this->uploads->metadata($path), 'Avatar uploaded.', 201);
    }

    public function show(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless($this->uploads->exists($tenant->avatar_path), 404);

        $ttl = now()->addMinutes((int) config('avatars.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$this->uploads->metadata($tenant->avatar_path),
            'url' => URL::temporarySignedRoute('renter.avatars.serve', $ttl, [
                'tenant' => $tenant->id,
                'tenant_id' => $tenant->id,
            ]),
        ]);
    }

    public function serve(Request $request, Tenant $tenant): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless((int) $request->query('tenant_id') === $tenant->id, 404);
        abort_unless($this->uploads->exists($tenant->avatar_path), 404);

        $this->audit('tenant.avatar.accessed', $tenant->id, ['tenant_id' => $tenant->id]);

        return $this->uploads->download($tenant->avatar_path, basename($tenant->avatar_path));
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
    private function audit(string $eventType, int $tenantId, array $meta): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'tenant',
            'actor_id' => $tenantId,
            'tenant_id' => $tenantId,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }
}
