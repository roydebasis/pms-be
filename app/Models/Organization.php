<?php

namespace App\Models;

use App\Actions\ProvisionDefaultRolesForOrganizationAction;
use App\Modules\Localization\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Organization extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'billing_email', 'stripe_customer_id', 'plan_id',
        'subscription_status', 'trial_ends_at', 'settings', 'logo_path',
    ];

    protected $casts = [
        'settings' => 'array',
        'trial_ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Every new organization gets its own copies of the default roles
        // (org_admin, property_manager, etc.) immediately — nothing else
        // has to remember to call this.
        static::created(function (Organization $organization) {
            app(ProvisionDefaultRolesForOrganizationAction::class)->execute($organization);
        });

        // Create unique slug before storing record
        static::creating(function (Organization $organization) {
            if (! empty($organization->slug)) {
                return;
            }

            $slug = Str::slug($organization->name);
            $originalSlug = $slug;
            $counter = 2;

            while (static::where('slug', $slug)->exists()) {
                $slug = "{$originalSlug}-{$counter}";
                $counter++;
            }

            $organization->slug = $slug;
        });
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    public function memberUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_user')
            ->withPivot('is_active')
            ->wherePivot('is_active', true)
            ->withTimestamps();
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function isOnTrial(): bool
    {
        return $this->subscription_status === 'trialing'
            && $this->trial_ends_at?->isFuture();
    }

    public function displayCurrency(): string
    {
        return app(Money::class)->currencyFor($this);
    }
}
