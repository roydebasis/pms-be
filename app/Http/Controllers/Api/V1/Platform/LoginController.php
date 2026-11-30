<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Enums\ApiErrorCode;
use App\Http\Controllers\Controller;
use App\Models\PlatformAdmin;
use App\Shared\ApiResponse;
use App\Shared\Authorization\PlatformAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    /**
     * bcrypt('password'); used only to keep timing uniform for unknown emails.
     */
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __invoke(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $admin = PlatformAdmin::whereRaw('LOWER(email) = ?', [mb_strtolower($credentials['email'])])->first();

        $passwordMatches = Hash::check(
            $credentials['password'],
            $admin?->password ?? self::DUMMY_HASH,
        );

        if ($admin === null || ! $passwordMatches || ! $admin->is_active) {
            return ApiResponse::error(
                message: 'The provided credentials are incorrect.',
                errorCode: ApiErrorCode::InvalidCredentials->value,
                statusCode: 401,
            );
        }

        $admin->tokens()->delete();

        $token = $admin->createToken(
            'platform',
            ['*'],
            Carbon::now()->addDays((int) config('sanctum.expiry_days', 7)),
        );

        $abilities = collect(PlatformAbilities::all())
            ->filter(fn (string $ability): bool => $admin->hasPlatformAbility($ability))
            ->values()
            ->all();

        return ApiResponse::success(
            data: [
                'admin' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role->value,
                ],
                'abilities' => $abilities,
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
            ],
            message: 'Login successful',
        );
    }
}
