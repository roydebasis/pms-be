<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\RenterAuditLog;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function storeUserAvatar(Request $request, User $targetUser): JsonResponse
    {
        $this->assertSharesOrganization($request, $targetUser);
        $this->authorize('update', $targetUser);
        $data = $request->validate($this->rules());

        $previous = $targetUser->avatar_path;
        $path = $this->uploads->store($data['file'], 'avatars/users/'.$targetUser->id);

        DB::transaction(function () use ($targetUser, $path, $request): void {
            $targetUser->update(['avatar_path' => $path]);
            $this->audit('user.avatar.uploaded', (int) $request->user('sanctum')->id, null, [
                'user_id' => $targetUser->id,
            ]);
        });
        $this->uploads->deletePrevious($previous, $path);

        return ApiResponse::success($this->uploads->metadata($path), 'Avatar uploaded.', 201);
    }

    public function userAvatar(Request $request, User $targetUser): JsonResponse
    {
        $this->assertSharesOrganization($request, $targetUser);
        $this->authorize('view', $targetUser);
        abort_unless($this->uploads->exists($targetUser->avatar_path), 404);

        $ttl = now()->addMinutes((int) config('avatars.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$this->uploads->metadata($targetUser->avatar_path),
            'url' => URL::temporarySignedRoute('staff.user-avatars.serve', $ttl, [
                'user' => $targetUser->id,
                'user_id' => $request->user('sanctum')->id,
            ]),
        ]);
    }

    public function serveUserAvatar(Request $request, User $user): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $actor = User::query()->find($request->query('user_id'));
        abort_unless($actor !== null, 404);
        abort_unless(Gate::forUser($actor)->allows('view', $user), 404);
        abort_unless($this->uploads->exists($user->avatar_path), 404);

        $this->audit('user.avatar.accessed', $actor->id, null, ['user_id' => $user->id]);

        return $this->uploads->download($user->avatar_path, basename($user->avatar_path));
    }

    public function storeOrganizationLogo(Request $request, Organization $organization): JsonResponse
    {
        abort_unless(
            $request->user('sanctum')->memberships()->active()->where('organization_id', $organization->id)->exists(),
            404,
        );
        $this->authorize('updateLogo', $organization);
        $data = $request->validate($this->rules());

        $previous = $organization->logo_path;
        $path = $this->uploads->store($data['file'], 'logos/organizations/'.$organization->id);

        DB::transaction(function () use ($organization, $path, $request): void {
            $organization->update(['logo_path' => $path]);
            $this->audit('organization.logo.uploaded', (int) $request->user('sanctum')->id, (int) $organization->id, [
                'organization_id' => $organization->id,
            ]);
        });
        $this->uploads->deletePrevious($previous, $path);

        return ApiResponse::success($this->uploads->metadata($path), 'Logo uploaded.', 201);
    }

    public function organizationLogo(Request $request, Organization $organization): JsonResponse
    {
        abort_unless(Gate::forUser($request->user('sanctum'))->allows('view', $organization), 404);
        abort_unless($this->uploads->exists($organization->logo_path), 404);

        $ttl = now()->addMinutes((int) config('avatars.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$this->uploads->metadata($organization->logo_path),
            'url' => URL::temporarySignedRoute('staff.organization-logos.serve', $ttl, [
                'organization' => $organization->id,
                'user_id' => $request->user('sanctum')->id,
            ]),
        ]);
    }

    public function serveOrganizationLogo(Request $request, Organization $organization): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $actor = User::query()->find($request->query('user_id'));
        abort_unless($actor !== null, 404);
        abort_unless(Gate::forUser($actor)->allows('view', $organization), 404);
        abort_unless($this->uploads->exists($organization->logo_path), 404);

        $this->audit('organization.logo.accessed', $actor->id, (int) $organization->id, [
            'organization_id' => $organization->id,
        ]);

        return $this->uploads->download($organization->logo_path, basename($organization->logo_path));
    }

    private function assertSharesOrganization(Request $request, User $targetUser): void
    {
        $membership = $targetUser->activeMemberships()->orderBy('id')->first();
        $organizationId = (int) ($membership?->organization_id ?? $targetUser->organization_id);

        abort_unless(
            $request->user('sanctum')->memberships()->active()->where('organization_id', $organizationId)->exists(),
            404,
        );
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
    private function audit(string $eventType, int $actorId, ?int $organizationId, array $meta): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'user',
            'actor_id' => $actorId,
            'organization_id' => $organizationId,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }
}
