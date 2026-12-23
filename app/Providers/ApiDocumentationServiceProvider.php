<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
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
                && ! $this->uriMatchesSurface($route->uri, 'api/v1/renter')
                && ! $this->uriMatchesSurface($route->uri, 'api/v1/platform')
                && ! $this->uriMatchesSurface($route->uri, 'api/v1/webhooks');
        });

        Scramble::registerApi('renter', [
            'api_path' => 'api/v1/renter',
            'servers' => ['Renter' => $baseUrl.'/api/v1/renter'],
        ])
            ->routes(fn (Route $route): bool => $this->uriMatchesSurface($route->uri, 'api/v1/renter'))
            ->expose(ui: 'docs/renter', document: 'docs/renter.json');

        Scramble::registerApi('platform', [
            'api_path' => 'api/v1/platform',
            'servers' => ['Platform' => $baseUrl.'/api/v1/platform'],
        ])
            ->routes(fn (Route $route): bool => $this->uriMatchesSurface($route->uri, 'api/v1/platform'))
            ->expose(ui: 'docs/platform', document: 'docs/platform.json');

        Scramble::registerApi('webhooks', [
            'api_path' => 'api/v1/webhooks',
            'servers' => ['Webhooks' => $baseUrl.'/api/v1/webhooks'],
        ])
            ->routes(fn (Route $route): bool => $this->uriMatchesSurface($route->uri, 'api/v1/webhooks'))
            ->expose(ui: 'docs/webhooks', document: 'docs/webhooks.json');

        foreach (['default', 'renter', 'platform', 'webhooks'] as $api) {
            Scramble::configure($api)->withDocumentTransformers($this->contractTransformer());
        }
    }

    /**
     * Surfaces must match on a path boundary so staff routes like
     * `api/v1/renter-invitations` never leak into the renter document.
     */
    private function uriMatchesSurface(string $uri, string $prefix): bool
    {
        return $uri === $prefix || str_starts_with($uri, $prefix.'/');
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
                'renterInvitation.index' => 'RenterInvitationResource',
                'leaseRentRevision.index' => 'LeaseRentRevisionResource',
                'maintenanceRequest.comments' => 'MaintenanceCommentResource',
                'maintenance.comments' => 'MaintenanceCommentResource',
                'personalAccessToken.index' => 'PersonalAccessTokenResource',
            ];

            $this->registerListResourceSchemas($openApi);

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

    /**
     * List-only resources are not discovered by Scramble's controller return
     * analysis, so register the schemas referenced by the list transformer.
     */
    private function registerListResourceSchemas(OpenApi $openApi): void
    {
        $string = fn (bool $nullable = false): StringType => (new StringType)->nullable($nullable);
        $dateTime = fn (bool $nullable = false): StringType => (new StringType)->format('date-time')->nullable($nullable);
        $date = fn (bool $nullable = false): StringType => (new StringType)->format('date')->nullable($nullable);
        $integer = fn (bool $nullable = false): IntegerType => (new IntegerType)->nullable($nullable);

        $schemas = [
            'LeaseRentRevisionResource' => (new ObjectType)
                ->addProperty('id', $integer())
                ->addProperty('lease_id', $integer())
                ->addProperty('old_rent', $string(true))
                ->addProperty('new_rent', $string())
                ->addProperty('monthly_rent', $string())
                ->addProperty('effective_from', $date(true))
                ->addProperty('effective_to', $date(true))
                ->addProperty('increment_mode', $string(true))
                ->addProperty('reason', $string(true))
                ->addProperty('created_by_user_id', $integer(true))
                ->addProperty('created_at', $dateTime(true))
                ->setRequired([
                    'id', 'lease_id', 'old_rent', 'new_rent', 'monthly_rent',
                    'effective_from', 'effective_to', 'increment_mode', 'reason',
                    'created_by_user_id', 'created_at',
                ]),
            'MaintenanceCommentResource' => (new ObjectType)
                ->addProperty('id', $integer())
                ->addProperty('body', $string())
                ->addProperty('author_id', $integer(true))
                ->addProperty('author_name', $string())
                ->addProperty('created_at', $dateTime(true))
                ->setRequired([
                    'id', 'body', 'author_id', 'author_name', 'created_at',
                ]),
            'PersonalAccessTokenResource' => (new ObjectType)
                ->addProperty('id', $integer())
                ->addProperty('name', $string())
                ->addProperty('abilities', (new ArrayType)->setItems($string()))
                ->addProperty('active_organization_id', $integer(true))
                ->addProperty('last_used_at', $dateTime(true))
                ->addProperty('expires_at', $dateTime(true))
                ->addProperty('created_at', $dateTime(true))
                ->setRequired([
                    'id', 'name', 'abilities', 'active_organization_id',
                    'last_used_at', 'expires_at', 'created_at',
                ]),
        ];

        foreach ($schemas as $name => $type) {
            if (! $openApi->components->hasSchema($name)) {
                $openApi->components->addSchema($name, Schema::fromType($type)->setTitle($name));
            }
        }
    }
}
