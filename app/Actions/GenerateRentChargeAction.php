<?php

namespace App\Actions;

use App\Models\Lease;
use App\Models\RentCharge;
use App\Modules\Localization\Money;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Creates the RentCharge for a given billing period, prorating the amount
 * when the period is a partial month (e.g. tenant moves in mid-month).
 *
 * Uses Lease::rentEffectiveOn() rather than lease.monthly_rent directly, so
 * that charges generated for a past period always reflect the rent that
 * was actually in force then — even if the rent has since been increased.
 * This is what keeps historical invoices/reports correct after a rent change.
 */
class GenerateRentChargeAction
{
    public function execute(Lease $lease, Carbon $periodStart, Carbon $periodEnd): RentCharge
    {
        if (RentCharge::where('lease_id', $lease->id)
            ->whereDate('period_start', $periodStart->toDateString())
            ->exists()) {
            throw ValidationException::withMessages([
                'period_start' => 'A charge already exists for this lease and period.',
            ]);
        }

        $rateForPeriod = $lease->rentEffectiveOn($periodStart);

        $daysInMonth = $periodStart->daysInMonth;
        $daysBilled = $periodStart->diffInDays($periodEnd) + 1;

        $isFullMonth = $daysBilled >= $daysInMonth;

        $amountDue = $isFullMonth
            ? $rateForPeriod
            : round(($rateForPeriod / $daysInMonth) * $daysBilled, 2);

        $money = app(Money::class);
        $vat = $money->vat($amountDue, $lease->organization_id);

        return RentCharge::create([
            'organization_id' => $lease->organization_id,
            'lease_id' => $lease->id,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'due_date' => $periodStart->copy()->day(min($lease->rent_due_day, $periodStart->daysInMonth)),
            'amount_due' => $money->format($amountDue),
            'currency' => $money->currencyFor($lease->organization_id),
            'vat_rate' => $vat['rate'],
            'vat_amount' => $vat['amount'],
            'status' => 'pending',
        ]);
    }
}
