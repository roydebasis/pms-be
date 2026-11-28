<?php

namespace App\Models;

use App\Enums\UnitType;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id', 'property_id', 'unit_number', 'type', 'floor', 'bedrooms',
        'bathrooms', 'square_feet', 'base_rent', 'status', 'vacant_since',
    ];

    protected $casts = [
        'type' => UnitType::class,
        'vacant_since' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $unit): void {
            if (! $unit->isDirty('status')) {
                return;
            }

            if ($unit->status === 'occupied') {
                $unit->vacant_since = null;

                return;
            }

            if ($unit->status === 'vacant' && $unit->vacant_since === null) {
                $unit->vacant_since = now();
            }
        });
    }

    public function vacancyDurationDays(): int
    {
        if ($this->status !== 'vacant' || $this->vacant_since === null) {
            return 0;
        }

        return (int) $this->vacant_since->diffInDays(now());
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function activeLease(): ?Lease
    {
        return $this->leases()->where('status', 'active')->latest('start_date')->first();
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }
}
