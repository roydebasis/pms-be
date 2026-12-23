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
        'identity_document_path', 'identity_document_original_name',
        'identity_document_mime', 'identity_document_size',
        'identity_document_uploaded_at',
        'document_path', 'document_original_name', 'document_mime',
        'document_size', 'document_uploaded_at',
    ];

    protected $casts = [
        'identity_document_number' => 'encrypted',
        'date_of_birth' => 'date',
        'identity_document_uploaded_at' => 'datetime',
        'document_uploaded_at' => 'datetime',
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

    public function hasIdentityDocument(): bool
    {
        return $this->identity_document_path !== null;
    }

    /**
     * @return array{original_name: string|null, mime: string|null, size: int|null, uploaded_at: string|null}|null
     */
    public function identityDocumentMetadata(): ?array
    {
        if (! $this->hasIdentityDocument()) {
            return null;
        }

        return [
            'original_name' => $this->identity_document_original_name,
            'mime' => $this->identity_document_mime,
            'size' => $this->identity_document_size === null ? null : (int) $this->identity_document_size,
            'uploaded_at' => $this->identity_document_uploaded_at?->toISOString(),
        ];
    }

    public function hasDocument(): bool
    {
        return $this->document_path !== null;
    }

    /**
     * @return array{original_name: string|null, mime: string|null, size: int|null, uploaded_at: string|null}|null
     */
    public function documentMetadata(): ?array
    {
        if (! $this->hasDocument()) {
            return null;
        }

        return [
            'original_name' => $this->document_original_name,
            'mime' => $this->document_mime,
            'size' => $this->document_size === null ? null : (int) $this->document_size,
            'uploaded_at' => $this->document_uploaded_at?->toISOString(),
        ];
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
