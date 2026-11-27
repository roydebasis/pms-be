<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformAdmin;
use App\Shared\ApiResponse;
use App\Shared\Authorization\PlatformAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');

        $abilities = collect(PlatformAbilities::all())
            ->filter(fn (string $ability): bool => $admin->hasPlatformAbility($ability))
            ->values()
            ->all();

        return ApiResponse::success([
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role->value,
            'abilities' => $abilities,
        ]);
    }
}
