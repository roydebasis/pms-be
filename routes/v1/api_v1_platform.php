<?php

use App\Http\Controllers\Api\V1\Platform\AvatarController;
use App\Http\Controllers\Api\V1\Platform\LoginController;
use App\Http\Controllers\Api\V1\Platform\LogoutController;
use App\Http\Controllers\Api\V1\Platform\MeController;
use App\Http\Controllers\Api\V1\Platform\OrganizationsController;
use App\Http\Controllers\Api\V1\Platform\PlansController;
use App\Http\Controllers\Api\V1\Platform\SupportGrantController;
use App\Shared\Authorization\PlatformAbilities;
use Illuminate\Support\Facades\Route;

// Platform admin API — /api/v1/platform/*
// Guard: auth:platform. Business endpoints arrive in F-04.
Route::get('/avatars/{admin}/serve', [AvatarController::class, 'serve'])->name('platform.avatars.serve');

Route::middleware('throttle:6,1')->group(function () {
    Route::post('/auth/login', LoginController::class);
});

Route::middleware('auth:platform')->group(function () {
    Route::get('/me', MeController::class)->name('platform.me');
    Route::post('/auth/logout', LogoutController::class)->name('platform.auth.logout');

    Route::post('/me/avatar', [AvatarController::class, 'store']);
    Route::get('/me/avatar', [AvatarController::class, 'show']);

    Route::middleware('platform.ability:'.PlatformAbilities::ORGANIZATIONS_VIEW)->group(function () {
        Route::get('/organizations', [OrganizationsController::class, 'index']);
        Route::get('/organizations/{organization}', [OrganizationsController::class, 'show']);
    });

    Route::middleware('platform.ability:'.PlatformAbilities::PLANS_VIEW)->group(function () {
        Route::get('/plans', [PlansController::class, 'index']);
        Route::get('/plans/{plan}', [PlansController::class, 'show']);
    });

    Route::middleware('platform.ability:'.PlatformAbilities::PLANS_MANAGE)->group(function () {
        Route::post('/plans', [PlansController::class, 'store']);
        Route::put('/plans/{plan}', [PlansController::class, 'update']);
        Route::patch('/plans/{plan}', [PlansController::class, 'update']);
        Route::delete('/plans/{plan}', [PlansController::class, 'destroy']);
    });

    Route::middleware('platform.ability:'.PlatformAbilities::SUPPORT_GRANT)->group(function () {
        Route::get('/support-grants', [SupportGrantController::class, 'index']);
        Route::post('/support-grants', [SupportGrantController::class, 'store']);
        Route::get('/support-grants/{supportGrant}', [SupportGrantController::class, 'show']);
    });

    Route::middleware('platform.ability:'.PlatformAbilities::SUPPORT_REVOKE)->group(function () {
        Route::post('/support-grants/{supportGrant}/revoke', [SupportGrantController::class, 'revoke']);
    });
});
