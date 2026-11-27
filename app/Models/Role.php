<?php

namespace App\Models;

use App\Shared\Tenancy\OrganizationContext;
use BackedEnum;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Roles are org-scoped: every organization gets its own copies of the
 * default roles (see ProvisionDefaultRolesForOrganizationAction) and can
 * define custom roles on top. organization_id = null is reserved for
 * system-level roles, of which there currently are none — platform-wide
 * access is handled by explicit abilities on the separate PlatformAdmin
 * identity (DQ-02), so we never need a role that spans all orgs.
 *
 * We don't use spatie's built-in "teams" feature for this because teams
 * scope permissions per-team too, which would mean duplicating the entire
 * permission catalog into every organization. Here permissions stay a
 * single global catalog (they map to fixed checks in code); only roles —
 * which permissions get bundled into which name — are customizable per org.
 *
 * Trade-off: because role names are no longer globally unique, spatie's
 * default findByName()/findById() (used internally by assignRole('name'),
 * hasRole('name'), etc.) are overridden below to scope by the resolved
 * TenantContext organization. Outside of a request context (seeders, queued
 * jobs), pass a Role instance instead of a bare string to avoid ambiguity —
 * see DatabaseSeeder for an example.
 *
 * NOTE: the parent signatures below (BackedEnum|string, ?string, and the
 * RoleContract return type) must match Spatie\Permission\Models\Role
 * exactly for your installed package version, or PHP throws a fatal
 * "declaration must be compatible" error. Check
 * vendor/spatie/laravel-permission/src/Models/Role.php if you upgrade the
 * package and this breaks again.
 */
class Role extends SpatieRole
{
    protected $fillable = ['organization_id', 'name', 'guard_name', 'is_system'];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public static function findByName(BackedEnum|string $name, ?string $guardName = null): RoleContract
    {
        $guardName = $guardName ?? Config::get('auth.defaults.guard');
        $name = $name instanceof BackedEnum ? $name->value : $name;

        $query = static::where('name', $name)->where('guard_name', $guardName);

        $organizationId = app(OrganizationContext::class)->current()->organizationId;

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        } else {
            $query->whereNull('organization_id');
        }

        $role = $query->first();

        if (! $role) {
            throw RoleDoesNotExist::named($name, $guardName);
        }

        return $role;
    }

    public static function findById(int|string $id, ?string $guardName = null): RoleContract
    {
        $guardName = $guardName ?? Config::get('auth.defaults.guard');

        $role = static::where('id', $id)->where('guard_name', $guardName)->first();

        if (! $role) {
            throw RoleDoesNotExist::withId($id, $guardName);
        }

        return $role;
    }
}
