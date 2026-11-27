<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\LeaseOccupantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaseOccupant extends Model
{
    /** @use HasFactory<LeaseOccupantFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'lease_id', 'submitted_by_tenant_id', 'name', 'phone',
        'mobile', 'email', 'relationship', 'identity_document_type',
        'identity_document_number', 'date_of_birth',
    ];

    protected $casts = [
        'identity_document_number' => 'encrypted',
        'date_of_birth' => 'date',
    ];

    protected static function booted(): void
    {
        foreach (['created' => 'occupant.created', 'updated' => 'occupant.updated', 'deleted' => 'occupant.deleted'] as $event => $type) {
            static::$event(function (self $occupant) use ($type): void {
                RenterAuditLog::create([
                    'event_type' => $type,
                    'actor_type' => auth()->check() ? 'user' : 'system',
                    'actor_id' => auth()->id(),
                    'organization_id' => $occupant->organization_id,
                    'lease_id' => $occupant->lease_id,
                    'meta' => ['occupant_id' => $occupant->id],
                    'created_at' => now(),
                ]);
            });
        }
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'submitted_by_tenant_id');
    }
}
