<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\PaymentRefundFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @use HasFactory<PaymentRefundFactory>
 */
class PaymentRefund extends Model
{
    use BelongsToOrganization, HasFactory;

    public const PENDING = 'pending';

    public const PROCESSING = 'processing';

    public const REFUNDED = 'refunded';

    public const CANCELLED = 'cancelled';

    public const FAILED = 'failed';

    protected $fillable = [
        'organization_id', 'payment_id', 'refund_trans_id', 'refund_ref_id',
        'amount', 'remarks', 'status', 'requested_by_type', 'requested_by_id',
        'applied_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'applied_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::REFUNDED, self::CANCELLED, self::FAILED], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'refund_trans_id' => $this->refund_trans_id,
            'refund_ref_id' => $this->refund_ref_id,
            'amount' => $this->amount,
            'remarks' => $this->remarks,
            'status' => $this->status,
            'applied' => $this->applied_at !== null,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
