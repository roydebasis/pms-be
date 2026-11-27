<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Illuminate\Routing\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers one OpenAPI document per API surface (AD-03) so a token from one
 * surface can never be described as valid for another.
 */
class ApiDocumentationServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the four documentation surfaces.
     */
    public function boot(): void
    {
        Scramble::configure()->routes(function (Route $route): bool {
            return str_starts_with($route->uri, 'api/v1/')
                && ! str_starts_with($route->uri, 'api/v1/renter')
                && ! str_starts_with($route->uri, 'api/v1/platform')
                && ! str_starts_with($route->uri, 'api/v1/webhooks');
        });

        Scramble::registerApi('renter', ['api_path' => 'api/v1/renter'])
            ->routes(fn (Route $route): bool => str_starts_with($route->uri, 'api/v1/renter'))
            ->expose(ui: 'docs/renter', document: 'docs/renter.json');

        Scramble::registerApi('platform', ['api_path' => 'api/v1/platform'])
            ->routes(fn (Route $route): bool => str_starts_with($route->uri, 'api/v1/platform'))
            ->expose(ui: 'docs/platform', document: 'docs/platform.json');

        Scramble::registerApi('webhooks', ['api_path' => 'api/v1/webhooks'])
            ->routes(fn (Route $route): bool => str_starts_with($route->uri, 'api/v1/webhooks'))
            ->expose(ui: 'docs/webhooks', document: 'docs/webhooks.json');
    }
}
