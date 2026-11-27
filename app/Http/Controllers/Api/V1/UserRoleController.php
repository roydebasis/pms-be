<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserRoleController extends Controller
{
    public function assign(
        User $targetUser,
        Request $request,
        OrganizationContext $context,
    ): JsonResponse {
        $this->authorize('update', $targetUser);

        $roleId = $request->validate(['role_id' => ['required', 'integer']])['role_id'];
        $role = Role::findOrFail($roleId);
        $organizationId = $context->current()->organizationId;

        $isMember = $targetUser->memberships()
            ->active()
            ->where('organization_id', $organizationId)
            ->exists();

        if (! $isMember || (int) $role->organization_id !== $organizationId) {
            throw ValidationException::withMessages([
                'role_id' => 'That role does not belong to this user\'s active organization.',
            ]);
        }

        $targetUser->syncRoles([$role]);

        return ApiResponse::success(
            new UserResource($targetUser->load('roles', 'organizations')),
            'Role assigned.',
        );
    }
}
