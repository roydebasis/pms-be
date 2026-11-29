<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\RenterAuditLog;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $data = $request->validate($this->rules());

        $previous = $tenant->avatar_path;
        $path = $data['file']->store('avatars/tenants/'.$tenant->id, 'local');

        DB::transaction(function () use ($tenant, $path): void {
            $tenant->update(['avatar_path' => $path]);
            $this->audit('tenant.avatar.uploaded', $tenant->id, ['tenant_id' => $tenant->id]);
        });
        $this->deletePrevious($previous, $path);

        return ApiResponse::success($this->metadata($path), 'Avatar uploaded.', 201);
    }

    public function show(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless($this->exists($tenant->avatar_path), 404);

        $ttl = now()->addMinutes((int) config('avatars.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$this->metadata($tenant->avatar_path),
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
        abort_unless($this->exists($tenant->avatar_path), 404);

        $this->audit('tenant.avatar.accessed', $tenant->id, ['tenant_id' => $tenant->id]);

        return Storage::disk('local')->download($tenant->avatar_path);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'file' => [
                'required', 'image',
                'mimes:'.config('avatars.mimes', 'jpg,jpeg,png,webp'),
                'max:'.config('avatars.max_kilobytes', 2048),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function metadata(?string $path): array
    {
        if (! $this->exists($path)) {
            return ['path_set' => false, 'mime' => null, 'size' => null, 'uploaded_at' => null];
        }

        return [
            'path_set' => true,
            'mime' => Storage::disk('local')->mimeType($path),
            'size' => Storage::disk('local')->size($path),
            'uploaded_at' => Carbon::createFromTimestamp(Storage::disk('local')->lastModified($path))->toISOString(),
        ];
    }

    private function exists(?string $path): bool
    {
        return $path !== null && Storage::disk('local')->exists($path);
    }

    private function deletePrevious(?string $previous, string $current): void
    {
        if ($previous !== null && $previous !== $current && $this->exists($previous)) {
            Storage::disk('local')->delete($previous);
        }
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
