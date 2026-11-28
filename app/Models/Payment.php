<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Payment extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'lease_id', 'rent_charge_id', 'paid_by_user_id',
        'paid_by_tenant_id', 'amount', 'currency', 'method', 'status',
        'stripe_payment_intent_id', 'stripe_charge_id', 'meta',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            $isRefund = $payment->status === PaymentStatus::REFUNDED->value;

            if ($isRefund ? (float) $payment->amount >= 0 : (float) $payment->amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payments must be positive; refunds must be negative.',
                ]);
            }

            if ($payment->rent_charge_id === null) {
                return;
            }

            $charge = RentCharge::find($payment->rent_charge_id);

            if ($charge === null
                || (int) $charge->lease_id !== (int) $payment->lease_id
                || (int) $charge->organization_id !== (int) $payment->organization_id) {
                throw ValidationException::withMessages([
                    'rent_charge_id' => 'The charge must belong to the same lease and organization.',
                ]);
            }
        });
    }

    protected $casts = [
        'amount' => 'decimal:2',
        'meta' => 'array',
    ];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function rentCharge(): BelongsTo
    {
        return $this->belongsTo(RentCharge::class);
    }

    /** @return HasMany<PaymentProof> */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class);
    }

    /** @return HasMany<PaymentRefund> */
    public function refunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class);
    }

    /**
     * DQ-05: a payment may be made by staff or by a renter. Two nullable FKs
     * keep the schema portable across MySQL and SQLite.
     */
    public function payer(): ?Authenticatable
    {
        if ($this->paid_by_tenant_id !== null) {
            return Tenant::find($this->paid_by_tenant_id);
        }

        if ($this->paid_by_user_id !== null) {
            return User::find($this->paid_by_user_id);
        }

        return null;
    }
}
