<?php

use App\Enums\ApiErrorCode;
use App\Http\Middleware\AuthenticatePlatform;
use App\Http\Middleware\CheckPlanStatus;
use App\Http\Middleware\ResolveOrganization;
use App\Shared\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // API V1 Routes -> /api/v1/...
            Route::middleware('api')
                ->prefix('api/v1')
                ->group(base_path('routes/v1/api_v1.php'));

            // API V1 Renter Routes -> /api/v1/renter/...
            Route::middleware('api')
                ->prefix('api/v1/renter')
                ->group(base_path('routes/v1/api_v1_renter.php'));

            // API V1 Platform Routes -> /api/v1/platform/...
            Route::middleware('api')
                ->prefix('api/v1/platform')
                ->group(base_path('routes/v1/api_v1_platform.php'));

            // API V1 Webhooks -> /api/v1/webhooks/...
            Route::middleware('api')
                ->prefix('api/v1/webhooks')
                ->group(base_path('routes/v1/api_v1_webhooks.php'));

            // API V2 Routes -> /api/v2/...
            /**
             Route::middleware('api')
                ->prefix('api/v2')
                ->group(base_path('routes/v2/api_v2.php'));
             **/
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'check.plan' => CheckPlanStatus::class,
            'platform.ability' => AuthenticatePlatform::class,
            'resolve.organization' => ResolveOrganization::class,
        ]);
        $middleware->preventRequestForgery(except: []);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Exceptions that need custom messages/logic beyond a generic status-code mapping
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    message: 'The given data was invalid.',
                    errorCode: ApiErrorCode::ValidationError->value,
                    statusCode: 422,
                    errors: $e->errors(),
                );
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    message: 'Unauthenticated.',
                    errorCode: ApiErrorCode::Unauthenticated->value,
                    statusCode: 401,
                );
            }
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    message: 'This action is unauthorized.',
                    errorCode: ApiErrorCode::Unauthorized->value,
                    statusCode: 403,
                );
            }
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    message: 'Resource not found.',
                    errorCode: ApiErrorCode::NotFound->value,
                    statusCode: 404,
                );
            }
        });

        $exceptions->render(function (BadMethodCallException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    message: $e->getMessage(),
                    errorCode: ApiErrorCode::BadMethodCall->value,
                    statusCode: 500,
                );
            }
        });

        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    message: app()->environment(['local', 'staging'])
                        ? $e->getMessage()               // helpful while developing
                        : 'A database error occurred.',  // safe for production/staging leaks
                    errorCode: ApiErrorCode::ServerError->value,
                    statusCode: 500,
                );
            }
        });

        // Generic catch-all — covers NotFoundHttpException, MethodNotAllowedHttpException,
        // TooManyRequestsHttpException, AccessDeniedHttpException, and every other exception
        // type we haven't explicitly special-cased above.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $traceId = (string) Str::uuid();

            // Attach to context — Laravel's automatic report() log will include this
            //            \Illuminate\Support\Facades\Context::add('trace_id', $traceId);

            $statusCode = $e instanceof HttpExceptionInterface
                ? $e->getStatusCode()
                : 500;

            $errorCode = match (true) {
                $statusCode === 401 => ApiErrorCode::Unauthenticated,
                $statusCode === 403 => ApiErrorCode::Unauthorized,
                $statusCode === 404 => ApiErrorCode::NotFound,
                $statusCode === 405 => ApiErrorCode::MethodNotAllowed,
                $statusCode === 429 => ApiErrorCode::TooManyRequests,
                default => ApiErrorCode::ServerError,
            };

            $devMessage = $e->getMessage() ?: 'An unexpected error occurred.';

            $message = app()->environment(['local', 'staging'])
                ? "{$devMessage} (Ref: {$traceId})"
                : ($statusCode < 500
                    ? $devMessage
                    : "Something broke on our end — we've logged it and will take a look. Reference: {$traceId}");

            return ApiResponse::error(
                message: $message,
                errorCode: $errorCode->value,
                statusCode: $statusCode,
            );
        });
    })->create();
