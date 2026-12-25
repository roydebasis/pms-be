<?php

namespace App\Models;

use App\Enums\UserStatus;
use App\Models\Concerns\HasNotificationPreferences;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasNotificationPreferences, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'organization_id', 'name', 'email', 'password', 'phone', 'avatar_path', 'status',
        'notification_preferences',
    ];

    protected $hidden = [
        'password', 'remember_token', 'notification_preferences',
    ];

    protected $attributes = [
        'status' => 'active',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'status' => UserStatus::class,
        'notification_preferences' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function statusValue(): string
    {
        $status = $this->status;

        if ($status === null || $status === '') {
            return UserStatus::ACTIVE->value;
        }

        return $status instanceof UserStatus ? $status->value : (string) $status;
    }

    public function isActive(): bool
    {
        return $this->statusValue() === UserStatus::ACTIVE->value;
    }

    /**
     * Legacy home organization. Scoping never reads this column; the membership
     * pivot and the resolved TenantContext are the authority (AD-15).
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()->active();
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_user')
            ->withPivot('is_active')
            ->wherePivot('is_active', true)
            ->withTimestamps();
    }

    public function ownedProperties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }
}
