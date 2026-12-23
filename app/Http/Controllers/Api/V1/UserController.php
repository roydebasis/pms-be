<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Requests\Api\V1\UpdateUserStatusRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\OrganizationMembership;
use App\Models\Role;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request, OrganizationContext $context): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $organizationId = $context->current()->organizationId;
        $userIds = DB::table('organization_user')
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->pluck('user_id');

        $users = User::whereIn('id', $userIds)
            ->with('roles', 'organizations')
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (User $user): UserResource => new UserResource($user));

        return ApiResponse::paginated($users);
    }

    public function store(StoreUserRequest $request, OrganizationContext $context): JsonResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();
        $organizationId = $context->current()->organizationId;
        $role = null;
        $roleId = $data['role_id'] ?? null;
        unset($data['role_id']);

        if ($roleId !== null) {
            $role = Role::findOrFail($roleId);

            if ((int) $role->organization_id !== $organizationId) {
                throw ValidationException::withMessages([
                    'role_id' => 'That role does not belong to the active organization.',
                ]);
            }
        }

        $user = DB::transaction(function () use ($data, $organizationId, $role): User {
            $user = User::create($data);
            OrganizationMembership::create([
                'organization_id' => $organizationId,
                'user_id' => $user->id,
                'is_active' => true,
            ]);

            if (isset($role)) {
                $user->assignRole($role);
            }

            return $user;
        });

        return ApiResponse::success(
            new UserResource($user->load('roles', 'organizations')),
            'Staff member created.',
            201,
        );
    }

    public function show(User $targetUser, OrganizationContext $context): JsonResponse
    {
        $this->assertMember($targetUser, $context);
        $this->authorize('view', $targetUser);

        return ApiResponse::success(new UserResource($targetUser->load('roles', 'organizations')));
    }

    public function update(UpdateUserRequest $request, User $targetUser, OrganizationContext $context): JsonResponse
    {
        $this->assertMember($targetUser, $context);
        $this->authorize('update', $targetUser);

        $targetUser->update($request->validated());

        if ($targetUser->status !== UserStatus::ACTIVE) {
            $targetUser->tokens()->delete();
        }

        return ApiResponse::success(
            new UserResource($targetUser->fresh()->load('roles', 'organizations')),
            'Staff member updated.',
        );
    }

    public function updateStatus(
        UpdateUserStatusRequest $request,
        User $targetUser,
        OrganizationContext $context,
    ): JsonResponse {
        $this->assertMember($targetUser, $context);
        $this->authorize('update', $targetUser);

        $targetUser->update(['status' => $request->validated('status')]);

        if ($targetUser->status !== UserStatus::ACTIVE) {
            $targetUser->tokens()->delete();
        }

        return ApiResponse::success(
            new UserResource($targetUser->fresh()->load('roles', 'organizations')),
            'Staff member status updated.',
        );
    }

    public function destroy(User $targetUser, OrganizationContext $context): JsonResponse
    {
        $this->assertMember($targetUser, $context);
        $this->authorize('delete', $targetUser);

        OrganizationMembership::where('user_id', $targetUser->id)
            ->where('organization_id', $context->current()->organizationId)
            ->delete();

        return ApiResponse::success([], 'Staff member removed from the organization.');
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
