<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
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
        $baseUrl = rtrim((string) config('scramble.server_base_url', 'http://localhost:8000'), '/');

        Scramble::configure()->routes(function (Route $route): bool {
            return str_starts_with($route->uri, 'api/v1/')
                && ! str_starts_with($route->uri, 'api/v1/renter')
                && ! str_starts_with($route->uri, 'api/v1/platform')
                && ! str_starts_with($route->uri, 'api/v1/webhooks');
        });

        Scramble::registerApi('renter', [
            'api_path' => 'api/v1/renter',
            'servers' => ['Renter' => $baseUrl.'/api/v1/renter'],
        ])
            ->routes(fn (Route $route): bool => str_starts_with($route->uri, 'api/v1/renter'))
            ->expose(ui: 'docs/renter', document: 'docs/renter.json');

        Scramble::registerApi('platform', [
            'api_path' => 'api/v1/platform',
            'servers' => ['Platform' => $baseUrl.'/api/v1/platform'],
        ])
            ->routes(fn (Route $route): bool => str_starts_with($route->uri, 'api/v1/platform'))
            ->expose(ui: 'docs/platform', document: 'docs/platform.json');

        Scramble::registerApi('webhooks', [
            'api_path' => 'api/v1/webhooks',
            'servers' => ['Webhooks' => $baseUrl.'/api/v1/webhooks'],
        ])
            ->routes(fn (Route $route): bool => str_starts_with($route->uri, 'api/v1/webhooks'))
            ->expose(ui: 'docs/webhooks', document: 'docs/webhooks.json');

        foreach (['default', 'renter', 'platform', 'webhooks'] as $api) {
            Scramble::configure($api)->withDocumentTransformers($this->contractTransformer());
        }
    }

    /**
     * Make the generated contract match the real response envelope: the
     * error shape used by ApiResponse::error and typed list items.
     */
    private function contractTransformer(): callable
    {
        return function (OpenApi $openApi): void {
            $errorSchema = Schema::fromType(
                (new ObjectType)
                    ->addProperty('status', (new StringType)->setDescription('Always "error".'))
                    ->addProperty('error_code', (new StringType)->setDescription('Stable machine-readable error code.'))
                    ->addProperty('message', (new StringType)->setDescription('Human-readable summary.'))
                    ->addProperty('errors', (new ObjectType)->setDescription('Validation or error details.'))
                    ->setRequired(['status', 'error_code', 'message', 'errors']),
            );

            // Exception responses are shared through components.
            foreach ($openApi->components->responses as $response) {
                if ($response instanceof Response) {
                    $response->setContent('application/json', $errorSchema);
                }
            }

            $itemsByOperation = [
                'leases.index' => 'LeaseResource',
                'properties.index' => 'PropertyResource',
                'properties.units.index' => 'UnitResource',
                'unit.vacant' => 'UnitResource',
                'user.index' => 'UserResource',
                'role.index' => 'RoleResource',
                'payment.index' => 'PaymentResource',
                'guarantor.index' => 'GuarantorResource',
                'occupant.index' => 'OccupantResource',
                'organizations.renters.index' => 'OrganizationRenter',
            ];

            $errorCodes = ['400', '401', '403', '404', '409', '422', '500'];

            foreach ($openApi->paths as $path) {
                foreach ($path->operations as $operation) {
                    $success = null;

                    foreach ($operation->responses ?? [] as $response) {
                        if (! $response instanceof Response) {
                            continue;
                        }

                        if (in_array((string) $response->code, $errorCodes, true)) {
                            $response->setContent('application/json', $errorSchema);
                        }

                        if ((string) $response->code === '200') {
                            $success = $response;
                        }
                    }

                    if ($success === null) {
                        continue;
                    }

                    $content = $success->content['application/json'] ?? null;

                    if (! $content instanceof Schema || ! $content->type instanceof ObjectType) {
                        continue;
                    }

                    $data = $content->type->properties['data'] ?? null;

                    if (! $data instanceof ObjectType || ! $data->additionalProperties instanceof StringType) {
                        continue;
                    }

                    $schemaName = $itemsByOperation[$operation->operationId] ?? null;
                    $item = $schemaName !== null
                        ? Reference::fromUri('#/components/schemas/'.$schemaName)
                        : (new ObjectType)->setDescription('An item returned by this endpoint.');

                    $content->type->properties['data'] = (new ArrayType)->setItems($item);
                }
            }
        };
    }
}
