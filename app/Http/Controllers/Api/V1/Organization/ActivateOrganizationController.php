<?php

namespace App\Http\Controllers\Api\V1\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class ActivateOrganizationController extends Controller
{
    public function __invoke(Organization $organization, Request $request, OrganizationContext $organizationContext): JsonResponse
    {
        $user = $request->user('sanctum');

        abort_unless(
            $user->memberships()->active()->where('organization_id', $organization->id)->exists(),
            404,
        );

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->active_organization_id = $organization->id;
            $token->save();
        } else {
            session([OrganizationContext::CONTEXT_KEY => $organization->id]);
        }

        $organizationContext->clear();
        $organizationContext->set($organization->id);

        return ApiResponse::success([
            'active_organization_id' => $organization->id,
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
        ], 'Active organization switched.');
    }
}
