<?php

namespace App\Models;

use App\Models\Concerns\HasNotificationPreferences;
use App\Models\Pivots\LeaseTenantPivot;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A renter — deliberately separate from App\Models\User (staff). No
 * organization_id: a tenant can hold leases with multiple organizations
 * simultaneously, each Lease carrying its own organization_id. Tenants
 * don't get spatie roles/permissions either — their access model is just
 * "can you see/act on a lease you're attached to" (a couple of policy
 * checks against $lease->tenants), not a roles system.
 *
 * Authenticates on the separate 'tenant' guard (see config/auth.php),
 * not the 'web'/'sanctum' guard staff use.
 */
class Tenant extends Authenticatable
{
    use HasApiTokens, HasFactory, HasNotificationPreferences, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'email_verified_at', 'avatar_path',
        'notification_preferences',
    ];

    protected $hidden = [
        'password', 'remember_token', 'notification_preferences',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'notification_preferences' => 'array',
    ];

    /**
     * @return BelongsToMany<Lease, Tenant, LeaseTenantPivot>
     */
    public function leases(): BelongsToMany
    {
        return $this->belongsToMany(Lease::class, 'lease_renters', 'tenant_id', 'lease_id')
            ->using(LeaseTenantPivot::class)
            ->withPivot('renter_role', 'organization_renter_id')
            ->withTimestamps();
    }

    /** @return HasMany<OrganizationRenter> */
    public function organizationRenters(): HasMany
    {
        return $this->hasMany(OrganizationRenter::class);
    }
}
