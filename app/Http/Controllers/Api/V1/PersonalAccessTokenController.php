<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PersonalAccessTokenCreatedResource;
use App\Http\Resources\Api\V1\PersonalAccessTokenResource;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

class PersonalAccessTokenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $tokens = $user->tokens()
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (PersonalAccessToken $token): PersonalAccessTokenResource => new PersonalAccessTokenResource($token));

        return ApiResponse::paginated($tokens);
    }

    public function store(Request $request, OrganizationContext $context): JsonResponse
    {
        $data = $request->validate([
            'organization_id' => ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['sometimes', 'array'],
            'abilities.*' => ['string'],
        ]);

        $abilities = array_values($data['abilities'] ?? ['*']);
        $user = $request->user('sanctum');

        $issued = $user->createToken(
            $data['name'],
            $abilities,
            Carbon::now()->addDays((int) config('sanctum.expiry_days', 7)),
        );

        $issued->accessToken->active_organization_id = $context->current()->organizationId;
        $issued->accessToken->save();

        return ApiResponse::success(
            new PersonalAccessTokenCreatedResource($issued->accessToken, $issued->plainTextToken),
            'Personal access token created.',
            201,
        );
    }

    public function destroy(Request $request, PersonalAccessToken $personalAccessToken): JsonResponse
    {
        $user = $request->user('sanctum');

        abort_unless(
            $personalAccessToken->tokenable_type === $user->getMorphClass()
                && (int) $personalAccessToken->tokenable_id === (int) $user->id,
            404,
        );

        $personalAccessToken->delete();

        return ApiResponse::success([], 'Personal access token revoked.');
    }
}
