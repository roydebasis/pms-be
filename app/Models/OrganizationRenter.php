<?php

namespace App\Models;

use App\Enums\RenterProfileStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\OrganizationRenterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * An organization's own renter record. It is deliberately separate from the
 * global Tenant identity so each organization controls its own renter fields,
 * while several organizations may point at the same global account.
 */
class OrganizationRenter extends Model
{
    /** @use HasFactory<OrganizationRenterFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'name', 'email', 'phone', 'nid', 'emergency_contact', 'status',
    ];

    protected $hidden = [
        'email_normalized', 'nid',
    ];

    protected $casts = [
        'status' => RenterProfileStatus::class,
    ];

    protected static function booted(): void
    {
        static::saving(function (self $profile): void {
            $profile->email_normalized = mb_strtolower(trim($profile->email));
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasMany<LeaseRenter> */
    public function leaseRenters(): HasMany
    {
        return $this->hasMany(LeaseRenter::class);
    }

    public function isLinked(): bool
    {
        return $this->status === RenterProfileStatus::LINKED && $this->tenant_id !== null;
    }

    /**
     * Association is never implicit: the global account must have a verified
     * email and the renter must have explicitly consented to this link.
     */
    public function associateTenant(Tenant $tenant, bool $consentConfirmed): self
    {
        if ($tenant->email_verified_at === null) {
            throw ValidationException::withMessages([
                'email' => 'The renter must verify their email before account association.',
            ]);
        }

        if (! $consentConfirmed) {
            throw ValidationException::withMessages([
                'consent' => 'Explicit renter consent is required before account association.',
            ]);
        }

        if ($this->tenant_id !== null && $this->tenant_id !== $tenant->id) {
            throw ValidationException::withMessages([
                'tenant_id' => 'This profile is already linked to another account.',
            ]);
        }

        $this->tenant_id = $tenant->id;
        $this->status = RenterProfileStatus::LINKED;
        $this->save();

        return $this;
    }
}
