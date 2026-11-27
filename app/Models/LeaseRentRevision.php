<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaseRentRevision extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'lease_id', 'monthly_rent',
        'effective_from', 'effective_to', 'reason', 'created_by_user_id',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'monthly_rent' => 'decimal:2',
    ];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    /**
     * Adds a new rent revision and automatically closes off the previous
     * open-ended revision the day before this one starts. This is the only
     * sanctioned way to change a lease's rent — never edit monthly_rent
     * directly, or historical invoices become wrong.
     */
    public static function createFor(Lease $lease, float $newRent, Carbon $effectiveFrom, ?string $reason = null): self
    {
        $lease->rentRevisions()
            ->whereNull('effective_to')
            ->update(['effective_to' => $effectiveFrom->copy()->subDay()]);

        return static::create([
            'organization_id' => $lease->organization_id,
            'lease_id' => $lease->id,
            'monthly_rent' => $newRent,
            'effective_from' => $effectiveFrom,
            'reason' => $reason,
            'created_by_user_id' => auth()->id(),
        ]);
    }
}
