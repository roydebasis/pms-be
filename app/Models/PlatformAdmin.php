<?php

namespace App\Models;

use App\Enums\PlatformAdminRole;
use App\Shared\Authorization\PlatformAbilities;
use Database\Factories\PlatformAdminFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Platform staff are a separate identity from organization users (DQ-02).
 * They never belong to an organization and see only metadata projections.
 */
class PlatformAdmin extends Authenticatable
{
    /** @use HasFactory<PlatformAdminFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_active', 'avatar_path',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'role' => PlatformAdminRole::class,
        'is_active' => 'boolean',
    ];

    public function supportGrants(): HasMany
    {
        return $this->hasMany(SupportGrant::class);
    }

    public function activeGrants(): HasMany
    {
        return $this->supportGrants()
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    /**
     * Abilities are resolved from configuration, never from a blanket bypass.
     */
    public function hasPlatformAbility(string $ability): bool
    {
        if (! $this->is_active) {
            return false;
        }

        /** @var list<string> $abilities */
        $abilities = config('platform.roles.'.$this->role->value, []);

        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }

    /**
     * Agents need an active ticket-bound grant before seeing an organization;
     * admins and leads may read metadata across all organizations.
     */
    public function canViewOrganization(int $organizationId): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->role === PlatformAdminRole::AGENT) {
            return $this->activeGrants()
                ->where('organization_id', $organizationId)
                ->exists();
        }

        return $this->hasPlatformAbility(PlatformAbilities::ORGANIZATIONS_VIEW);
    }
}
