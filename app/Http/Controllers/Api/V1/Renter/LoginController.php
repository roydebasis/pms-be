<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Enums\ApiErrorCode;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Shared\ApiResponse;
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

        $tenant = Tenant::whereRaw('LOWER(email) = ?', [mb_strtolower($credentials['email'])])->first();

        $passwordMatches = Hash::check(
            $credentials['password'],
            $tenant?->password ?? self::DUMMY_HASH,
        );

        if ($tenant === null || ! $passwordMatches) {
            return ApiResponse::error(
                message: 'The provided credentials are incorrect.',
                errorCode: ApiErrorCode::InvalidCredentials->value,
                statusCode: 401,
            );
        }

        $tenant->tokens()->delete();

        $token = $tenant->createToken(
            'renter',
            ['*'],
            Carbon::now()->addDays((int) config('sanctum.expiry_days', 7)),
        );

        return ApiResponse::success(
            data: [
                'tenant' => [
                    'id' => $tenant->id,
                    'email' => $tenant->email,
                    'email_verified_at' => $tenant->email_verified_at?->toISOString(),
                ],
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
            ],
            message: 'Login successful',
        );
    }
}
