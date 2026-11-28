<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\LeaseRenterRole;
use App\Enums\RenterProfileStatus;
use App\Enums\TenancyAccessStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Pivots\LeaseTenantPivot;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Lease extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id', 'unit_id', 'start_date', 'end_date', 'monthly_rent',
        'security_deposit', 'security_deposit_refunded', 'rent_due_day',
        'late_fee_grace_days', 'late_fee_type', 'late_fee_amount',
        'status', 'signed_at', 'document_path',
        'rent_increment_mode', 'rent_increment_percent', 'rent_increment_flat_amount',
        'rent_increment_frequency_months', 'rent_increment_proposal_lead_days', 'next_increment_due_date',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $lease): void {
            if ($lease->rent_increment_mode !== 'manual_approval') {
                return;
            }

            $hasPercent = $lease->rent_increment_percent !== null;
            $hasFlat = $lease->rent_increment_flat_amount !== null;

            if ($hasPercent && $hasFlat) {
                throw ValidationException::withMessages([
                    'rent_increment_percent' => 'Set only one of percent or flat amount for manual approval.',
                ]);
            }
        });

        static::deleting(function (self $lease): void {
            if ($lease->rentCharges()->exists() || $lease->payments()->exists()) {
                throw ValidationException::withMessages([
                    'lease' => 'A lease with financial history cannot be deleted.',
                ]);
            }
        });
    }

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'signed_at' => 'datetime',
        'monthly_rent' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'next_increment_due_date' => 'date',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Read-only projection of lease_renters membership. Writes must go through
     * attachTenant() so the one-primary rule stays enforced.
     *
     * @return BelongsToMany<Tenant, Lease, LeaseTenantPivot>
     */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'lease_renters', 'lease_id', 'tenant_id')
            ->using(LeaseTenantPivot::class)
            ->withPivot('renter_role', 'organization_renter_id')
            ->withTimestamps();
    }

    /**
     * Single write path for lease tenancy so the one-primary rule (D-36) is
     * enforced even where the DBMS has no portable partial unique index.
     */
    public function attachTenant(Tenant $tenant, bool $isPrimary = false): void
    {
        if ($isPrimary && $this->renters()->where('renter_role', LeaseRenterRole::PRIMARY)->exists()) {
            throw ValidationException::withMessages([
                'is_primary' => 'A lease already has a primary tenant.',
            ]);
        }

        $profile = OrganizationRenter::firstOrCreate(
            ['organization_id' => $this->organization_id, 'tenant_id' => $tenant->id],
            [
                'name' => $tenant->name,
                'email' => $tenant->email,
                'phone' => $tenant->phone ?? '',
                'status' => RenterProfileStatus::LINKED,
            ],
        );

        if ($profile->tenant_id === null) {
            $profile->tenant_id = $tenant->id;
            $profile->status = RenterProfileStatus::LINKED;
            $profile->save();
        }

        $this->renters()->create([
            'organization_id' => $this->organization_id,
            'organization_renter_id' => $profile->id,
            'tenant_id' => $tenant->id,
            'renter_role' => $isPrimary ? LeaseRenterRole::PRIMARY : LeaseRenterRole::CO_TENANT,
            'invitation_status' => InvitationStatus::ACCEPTED,
            'tenancy_access_status' => TenancyAccessStatus::ACTIVE,
            'effective_from' => $this->start_date,
            'effective_to' => $this->end_date,
            'started_at' => now(),
        ]);
    }

    /** @return HasMany<LeaseRenter> */
    public function renters(): HasMany
    {
        return $this->hasMany(LeaseRenter::class);
    }

    /** @return HasMany<LeaseOccupant> */
    public function occupants(): HasMany
    {
        return $this->hasMany(LeaseOccupant::class);
    }

    /** @return HasMany<LeaseGuarantor> */
    public function guarantors(): HasMany
    {
        return $this->hasMany(LeaseGuarantor::class);
    }

    public function rentCharges(): HasMany
    {
        return $this->hasMany(RentCharge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function rentRevisions(): HasMany
    {
        return $this->hasMany(LeaseRentRevision::class)->orderBy('effective_from');
    }

    public function incrementProposals(): HasMany
    {
        return $this->hasMany(RentIncrementProposal::class);
    }

    /**
     * The rent that was actually in effect on a given date. Every RentCharge —
     * and every historical invoice you regenerate — must be built from this,
     * never from the lease's monthly_rent column directly, since that column
     * only reflects the *current* rate.
     */
    public function rentEffectiveOn(Carbon $date): float
    {
        $revision = $this->rentRevisions()
            ->where('effective_from', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date);
            })
            ->first();

        return (float) ($revision->monthly_rent ?? $this->monthly_rent);
    }

    /**
     * Computes what the next rent would be, given this lease's increment
     * policy (percentage or flat amount — exactly one is set). Based on the
     * rate actually in effect today, not the raw monthly_rent column.
     */
    public function calculateNextRent(): float
    {
        $current = $this->rentEffectiveOn(now());

        if ($this->rent_increment_percent) {
            return round($current * (1 + $this->rent_increment_percent / 100), 2);
        }

        if ($this->rent_increment_flat_amount) {
            return round($current + $this->rent_increment_flat_amount, 2);
        }

        return $current;
    }

    public function isExpiringWithin(int $days): bool
    {
        return $this->status === 'active'
            && $this->end_date->isBetween(now(), now()->addDays($days));
    }
}
