<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\PaymentProofFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @use HasFactory<PaymentProofFactory>
 */
class PaymentProof extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'payment_id', 'lease_id',
        'uploaded_by_user_id', 'uploaded_by_tenant_id',
        'path', 'original_name', 'mime', 'size',
    ];

    protected $hidden = ['path'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'lease_id' => $this->lease_id,
            'original_name' => $this->original_name,
            'mime' => $this->mime,
            'size' => $this->size,
            'uploaded_at' => $this->created_at?->toISOString(),
        ];
    }
}
