<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id', 'owner_id', 'name', 'type',
        'address_line_1', 'address_line_2', 'city', 'state',
        'postal_code', 'country', 'lat', 'lng',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function occupancyRate(): float
    {
        $total = $this->units()->count();

        if ($total === 0) {
            return 0.0;
        }

        return round($this->units()->where('status', 'occupied')->count() / $total * 100, 1);
    }
}
