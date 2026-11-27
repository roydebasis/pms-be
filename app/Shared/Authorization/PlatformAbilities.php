<?php

namespace App\Shared\Authorization;

/**
 * Explicit platform abilities. These replace the former blanket `Gate::before`
 * bypass and are intentionally separate from org-scoped Spatie permissions.
 */
final class PlatformAbilities
{
    public const ORGANIZATIONS_VIEW = 'platform.organizations.view';

    public const ORGANIZATIONS_MANAGE = 'platform.organizations.manage';

    public const PLANS_VIEW = 'platform.plans.view';

    public const PLANS_MANAGE = 'platform.plans.manage';

    public const SUPPORT_GRANT = 'platform.support.grant';

    public const SUPPORT_REVOKE = 'platform.support.revoke';

    public const AUDIT_VIEW = 'platform.audit.view';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::ORGANIZATIONS_VIEW,
            self::ORGANIZATIONS_MANAGE,
            self::PLANS_VIEW,
            self::PLANS_MANAGE,
            self::SUPPORT_GRANT,
            self::SUPPORT_REVOKE,
            self::AUDIT_VIEW,
        ];
    }
}
