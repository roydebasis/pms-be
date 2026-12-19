<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Laravel\Sanctum\PersonalAccessToken;

class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('sanctum');

        $organizations = $user->organizations()
            ->get(['organizations.id', 'organizations.name', 'organizations.slug']);

        $activeOrganizationId = $this->resolveActiveOrganizationId($user, $organizations);
        $user->loadMissing('roles.permissions');

        $roles = $user->roles
            ->filter(fn (Role $role): bool => $role->organization_id !== null
                && (int) $role->organization_id === $activeOrganizationId)
            ->values();

        $permissions = $roles
            ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
            ->unique()
            ->values()
            ->all();

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'email_verified_at' => $user->email_verified_at?->toISOString(),
            'active_organization_id' => $activeOrganizationId,
            'organizations' => $organizations
                ->map(fn (Organization $organization): array => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                    'slug' => $organization->slug,
                ])
                ->all(),
            'roles' => $roles
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                ])
                ->all(),
            'permissions' => $permissions,
        ]);
    }

    /**
     * @param  Collection<int, Organization>  $organizations
     */
    private function resolveActiveOrganizationId(User $user, Collection $organizations): ?int
    {
        $token = $user->currentAccessToken();
        $tokenOrganizationId = $token instanceof PersonalAccessToken && is_numeric($token->active_organization_id)
            ? (int) $token->active_organization_id
            : null;

        if ($tokenOrganizationId !== null) {
            $match = $organizations->first(
                fn (Organization $organization): bool => (int) $organization->id === $tokenOrganizationId
            );

            if ($match !== null) {
                return (int) $match->id;
            }
        }

        $first = $organizations->first();

        return $first === null ? null : (int) $first->id;
    }
}
