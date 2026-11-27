<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\LeaseGuarantorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaseGuarantor extends Model
{
    /** @use HasFactory<LeaseGuarantorFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'lease_id', 'name', 'email', 'phone', 'portal_access',
    ];

    protected $casts = [
        'portal_access' => 'boolean',
    ];

    protected static function booted(): void
    {
        foreach (['created' => 'guarantor.created', 'updated' => 'guarantor.updated', 'deleted' => 'guarantor.deleted'] as $event => $type) {
            static::$event(function (self $guarantor) use ($type): void {
                RenterAuditLog::create([
                    'event_type' => $type,
                    'actor_type' => auth()->check() ? 'user' : 'system',
                    'actor_id' => auth()->id(),
                    'organization_id' => $guarantor->organization_id,
                    'lease_id' => $guarantor->lease_id,
                    'meta' => ['guarantor_id' => $guarantor->id],
                    'created_at' => now(),
                ]);
            });
        }
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }
}
