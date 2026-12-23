<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\ApiErrorCode;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Models\User;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password) || $user->status !== UserStatus::ACTIVE) {
            return ApiResponse::error(
                message: 'The provided credentials are incorrect.',
                errorCode: ApiErrorCode::InvalidCredentials->value,
                statusCode: 401,
            );
        }

        $user->tokens()->delete();

        $activeOrganizationId = $user->activeMemberships()->orderBy('id')->value('organization_id');

        $newToken = $user->createToken(
            'api-token',
            ['*'],
            Carbon::now()->addDays((int) config('sanctum.expiry_days')),
        );

        if ($activeOrganizationId !== null) {
            $newToken->accessToken->active_organization_id = $activeOrganizationId;
            $newToken->accessToken->save();
        }

        return ApiResponse::success(
            data: [
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                ],
                'organizations' => $user->organizations()
                    ->get(['organizations.id', 'organizations.name', 'organizations.slug'])
                    ->all(),
                'active_organization_id' => $activeOrganizationId,
                'token' => $newToken->plainTextToken,
                'token_type' => 'Bearer',
            ],
            message: 'Login successful',
        );
    }
}
