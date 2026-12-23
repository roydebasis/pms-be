<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateOrganizationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrganizationRequest;
use App\Http\Requests\Api\V1\UpdateOrganizationRequest;
use App\Http\Resources\Api\V1\OrganizationResource;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\RenterAuditLog;
use App\Models\Role;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class OrganizationController extends Controller
{
    public function store(
        StoreOrganizationRequest $request,
        CreateOrganizationAction $action,
        OrganizationContext $context,
    ): JsonResponse {
        $this->authorize('create', Organization::class);

        /** @var User $user */
        $user = $request->user('sanctum');
        $data = $request->validated();
        $settings = is_array($data['settings'] ?? null) ? $data['settings'] : [];

        if (($data['display_currency'] ?? null) !== null) {
            $settings['currency'] = $data['display_currency'];
        }

        $organization = DB::transaction(function () use ($action, $data, $settings, $user): Organization {
            $organization = $action->execute([
                'name' => $data['name'],
                'billing_email' => $data['billing_email'] ?? null,
                'settings' => $settings,
                'trial_ends_at' => now()->addDays(15),
            ]);

            OrganizationMembership::create([
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'is_active' => true,
            ]);

            $adminRole = Role::where('organization_id', $organization->id)
                ->where('name', 'org_admin')
                ->where('guard_name', 'web')
                ->first();

            if ($adminRole !== null) {
                $user->assignRole($adminRole);
            }

            RenterAuditLog::create([
                'event_type' => 'organization.created',
                'actor_type' => 'user',
                'actor_id' => $user->id,
                'organization_id' => $organization->id,
                'meta' => ['organization_id' => $organization->id],
                'created_at' => now(),
            ]);

            return $organization;
        });

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->active_organization_id = $organization->id;
            $token->save();
        } else {
            session([OrganizationContext::CONTEXT_KEY => $organization->id]);
        }

        $context->clear();
        $context->set($organization->id);

        return ApiResponse::success(
            new OrganizationResource($organization->fresh()),
            'Workspace created.',
            201,
        );
    }

    public function update(
        UpdateOrganizationRequest $request,
        Organization $organization,
        OrganizationContext $context,
    ): JsonResponse {
        abort_unless(
            $request->user('sanctum')->memberships()->active()
                ->where('organization_id', $organization->id)->exists(),
            404,
        );
        $this->authorize('update', $organization);

        $data = $request->validated();
        $settings = is_array($organization->settings) ? $organization->settings : [];

        if (array_key_exists('settings', $data) && is_array($data['settings'] ?? null)) {
            $settings = array_merge($settings, $data['settings']);
        }

        if (array_key_exists('display_currency', $data)) {
            if ($data['display_currency'] === null) {
                unset($settings['currency']);
            } else {
                $settings['currency'] = $data['display_currency'];
            }
        }

        $organization->update([
            'name' => $data['name'] ?? $organization->name,
            'billing_email' => array_key_exists('billing_email', $data)
                ? $data['billing_email']
                : $organization->billing_email,
            'settings' => $settings,
        ]);

        RenterAuditLog::create([
            'event_type' => 'organization.updated',
            'actor_type' => 'user',
            'actor_id' => $request->user('sanctum')->id,
            'organization_id' => $organization->id,
            'meta' => ['organization_id' => $organization->id],
            'created_at' => now(),
        ]);

        if ((int) $context->current()->organizationId === $organization->id) {
            $context->clear();
            $context->set($organization->id);
        }

        return ApiResponse::success(
            new OrganizationResource($organization->fresh()),
            'Organization updated.',
        );
    }
}
