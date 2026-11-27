<?php

namespace App\Http\Middleware;

use App\Models\PlatformAdmin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies a platform identity and, optionally, one or more explicit abilities.
 * Intended to be used after `auth:platform` on the platform API surface.
 */
class AuthenticatePlatform
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $admin = $request->user('platform');

        if (! $admin instanceof PlatformAdmin || ! $admin->is_active) {
            abort(Response::HTTP_UNAUTHORIZED, 'Unauthenticated.');
        }

        foreach ($abilities as $ability) {
            if (! $admin->hasPlatformAbility($ability)) {
                abort(Response::HTTP_FORBIDDEN, 'This action is unauthorized.');
            }
        }

        return $next($request);
    }
}
