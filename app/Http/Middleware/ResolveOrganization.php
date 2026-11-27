<?php

namespace App\Http\Middleware;

use App\Shared\Tenancy\OrganizationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Publishes the resolved organization into hidden Context so queued jobs inherit
 * the same tenant boundary (AD-15). Must run after authentication.
 */
class ResolveOrganization
{
    public function __construct(private readonly OrganizationContext $organizationContext) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->organizationContext->clear();

        $context = $this->organizationContext->current();

        if ($context->organizationId !== null) {
            $this->organizationContext->set($context->organizationId, $context->connection);
        }

        return $next($request);
    }
}
