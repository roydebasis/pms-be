<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateCustomRoleAction;
use App\Actions\DeleteRoleAction;
use App\Actions\UpdateRolePermissionsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRoleRequest;
use App\Http\Requests\Api\V1\UpdateRoleRequest;
use App\Http\Resources\Api\V1\RoleResource;
use App\Models\Organization;
use App\Models\Role;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index(OrganizationContext $context): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::where('organization_id', $context->current()->organizationId)
            ->with('permissions:id,name')
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (Role $role): RoleResource => new RoleResource($role));

        return ApiResponse::paginated($roles);
    }

    // Full catalog, so the UI can render checkboxes when building/editing a role.
    public function availablePermissions(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        return ApiResponse::success(Permission::orderBy('name')->pluck('name')->all());
    }

    public function store(
        StoreRoleRequest $request,
        CreateCustomRoleAction $action,
        OrganizationContext $context,
    ): JsonResponse {
        $this->authorize('create', Role::class);

        $organizationId = $context->current()->organizationId;
        $organization = Organization::findOrFail($organizationId);
        $data = $request->validated();
        $role = $action->execute($organization, $data['name'], $data['permissions']);

        return ApiResponse::success(new RoleResource($role->load('permissions:id,name')), 'Role created.', 201);
    }

    public function update(
        UpdateRoleRequest $request,
        Role $role,
        UpdateRolePermissionsAction $action,
    ): JsonResponse {
        $this->authorize('update', $role);

        $role = $action->execute($role, $request->validated('permissions'));

        return ApiResponse::success(new RoleResource($role->load('permissions:id,name')), 'Role updated.');
    }

    public function destroy(Role $role, DeleteRoleAction $action): JsonResponse
    {
        $this->authorize('delete', $role);

        $action->execute($role);

        return ApiResponse::success([], 'Role deleted.');
    }
}
