<?php

namespace App\Shared\Tenancy;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Resolves the active organization from, in order: hidden Context (propagated
 * to queued jobs), the current Sanctum token, the session, then the user's
 * first active membership. Never reads users.organization_id as authority.
 */
class OrganizationContext
{
    public const CONTEXT_KEY = 'active_organization_id';

    public const CONNECTION_KEY = 'tenant_connection';

    public function current(): TenantContext
    {
        $fromContext = Context::getHidden(self::CONTEXT_KEY);

        if ($fromContext !== null) {
            $connection = Context::getHidden(self::CONNECTION_KEY);

            return new TenantContext((int) $fromContext, is_string($connection) ? $connection : null);
        }

        $user = Auth::guard('sanctum')->user() ?? Auth::guard('web')->user();

        if (! $user instanceof User) {
            return new TenantContext;
        }

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $activeOrganizationId = $token->active_organization_id;

            if (is_numeric($activeOrganizationId) && (int) $activeOrganizationId > 0) {
                return TenantContext::forOrganization((int) $activeOrganizationId);
            }
        }

        $sessionOrganization = session(self::CONTEXT_KEY);

        if ($sessionOrganization !== null) {
            return TenantContext::forOrganization((int) $sessionOrganization);
        }

        $membership = $user->memberships()->active()->orderBy('id')->first();

        if ($membership !== null) {
            return TenantContext::forOrganization($membership->organization_id);
        }

        return new TenantContext;
    }

    public function set(int $organizationId, ?string $connection = null): void
    {
        Context::addHidden(self::CONTEXT_KEY, $organizationId);

        if ($connection !== null) {
            Context::addHidden(self::CONNECTION_KEY, $connection);
        }
    }

    public function clear(): void
    {
        Context::forgetHidden(self::CONTEXT_KEY);
        Context::forgetHidden(self::CONNECTION_KEY);
    }
}
