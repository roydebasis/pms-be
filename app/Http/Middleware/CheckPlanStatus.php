<?php

namespace App\Http\Middleware;

use App\Exceptions\PlanExpiredException;
use App\Models\Organization;
use App\Shared\Tenancy\OrganizationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Subscription gating reads the active organization, not the staff user
 * (DQ-03). Credits are not part of the current billing model.
 */
class CheckPlanStatus
{
    public function __construct(private readonly OrganizationContext $organizationContext) {}

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws PlanExpiredException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organizationId = $this->organizationContext->current()->organizationId;

        if ($organizationId === null) {
            return $next($request);
        }

        $organization = Organization::find($organizationId);

        if ($organization === null) {
            return $next($request);
        }

        if ($organization->subscription_status === 'trialing'
            && $organization->trial_ends_at?->isPast()) {
            throw new PlanExpiredException('Your trial has ended.');
        }

        if (! in_array($organization->subscription_status, ['active', 'trialing'], true)) {
            throw new PlanExpiredException;
        }

        return $next($request);
    }
}
