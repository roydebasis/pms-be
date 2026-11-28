<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\PaymentSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @use HasFactory<PaymentSessionFactory>
 */
class PaymentSession extends Model
{
    use BelongsToOrganization, HasFactory;

    public const PENDING = 'pending';

    public const VALID = 'valid';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    public const EXPIRED = 'expired';

    public const UNATTEMPTED = 'unattempted';

    public const RISK_HOLD = 'risk_hold';

    protected $fillable = [
        'organization_id', 'tran_id', 'lease_id', 'rent_charge_id', 'amount',
        'currency', 'method', 'channel', 'payer_type', 'payer_id', 'status',
        'sessionkey', 'val_id', 'bank_tran_id', 'meta', 'allocated_at', 'expires_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'meta' => 'array',
        'allocated_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function rentCharge(): BelongsTo
    {
        return $this->belongsTo(RentCharge::class);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::VALID, self::FAILED, self::CANCELLED, self::EXPIRED, self::UNATTEMPTED], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'tran_id' => $this->tran_id,
            'lease_id' => $this->lease_id,
            'rent_charge_id' => $this->rent_charge_id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'method' => $this->method,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
