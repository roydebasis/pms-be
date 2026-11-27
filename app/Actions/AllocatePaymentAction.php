<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\RentCharge;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a payment and allocates it across the lease's oldest open charges.
 */
class AllocatePaymentAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Payment
    {
        $lease = Lease::findOrFail($data['lease_id']);
        $amount = (float) $data['amount'];
        $isRefund = ($data['status'] ?? PaymentStatus::SUCCEEDED->value) === PaymentStatus::REFUNDED->value;
        $chargeId = $data['rent_charge_id'] ?? null;

        return DB::transaction(function () use ($data, $lease, $amount, $isRefund, $chargeId): Payment {
            $charges = $chargeId !== null
                ? collect([RentCharge::where('id', $chargeId)->lockForUpdate()->firstOrFail()])
                : $lease->rentCharges()->where('status', '!=', 'paid')->orderBy('due_date')->lockForUpdate()->get();

            foreach ($charges as $charge) {
                if ((int) $charge->lease_id !== $lease->id) {
                    throw ValidationException::withMessages([
                        'rent_charge_id' => 'The charge belongs to another lease.',
                    ]);
                }
            }

            $remaining = $isRefund ? -abs($amount) : abs($amount);

            foreach ($charges as $charge) {
                if ($remaining == 0.0) {
                    break;
                }

                $allocated = $isRefund
                    ? -min(abs($remaining), (float) $charge->amount_paid)
                    : min($remaining, max(0.0, (float) $charge->amount_due - (float) $charge->amount_paid));

                if ($allocated == 0.0) {
                    continue;
                }

                $newPaid = (float) $charge->amount_paid + $allocated;
                $charge->update([
                    'amount_paid' => max(0, round($newPaid, 2)),
                    'status' => $this->chargeStatus($charge, $newPaid),
                ]);
                $remaining -= $allocated;
            }

            $payer = [];

            if (! empty($data['paid_by_tenant_id'])) {
                Tenant::findOrFail($data['paid_by_tenant_id']);
                $payer['paid_by_tenant_id'] = $data['paid_by_tenant_id'];
            } else {
                User::findOrFail($data['paid_by_user_id']);
                $payer['paid_by_user_id'] = $data['paid_by_user_id'];
            }

            return Payment::create([
                ...collect($data)->only([
                    'organization_id', 'lease_id', 'rent_charge_id', 'amount', 'currency',
                    'method', 'status', 'stripe_payment_intent_id', 'stripe_charge_id', 'meta',
                ])->all(),
                ...$payer,
                'amount' => $isRefund ? -abs($amount) : abs($amount),
                'meta' => array_merge((array) ($data['meta'] ?? []), [
                    'unallocated' => round($remaining, 2),
                ]),
            ]);
        });
    }

    private function chargeStatus(RentCharge $charge, float $newPaid): string
    {
        if ($newPaid <= 0) {
            return 'pending';
        }

        return $newPaid >= (float) $charge->amount_due ? 'paid' : 'partial';
    }
}
