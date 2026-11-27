<?php

namespace App\Actions;

use App\Models\RentIncrementProposal;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TenantRentIncrementApproved;
use Illuminate\Validation\ValidationException;

class ReviewRentIncrementProposalAction
{
    public function __construct(
        private ApplyRentIncrementAction $applyRentIncrement,
    ) {}

    /**
     * @param  string|null  $overrideType  null (accept system's proposed_rent as-is),
     *                                     'fixed' (overrideValue is the new absolute rent),
     *                                     or 'percentage' (overrideValue is a % applied to current_rent).
     */
    public function approve(
        RentIncrementProposal $proposal,
        User $reviewer,
        ?string $overrideType = null,
        ?float $overrideValue = null,
        ?string $note = null,
    ): void {
        $this->assertPending($proposal);

        $finalRent = $this->resolveFinalRent($proposal, $overrideType, $overrideValue);

        // DQ-09: never re-bill retroactively. A late review takes effect today.
        $effectiveFrom = $proposal->effective_from->isAfter(now()->toDateString())
            ? $proposal->effective_from
            : now()->startOfDay();

        $this->applyRentIncrement->execute(
            $proposal->lease,
            $finalRent,
            $effectiveFrom,
            $overrideType
                ? "Manager-adjusted increment ({$overrideType})"
                : $proposal->basis,
        );

        $proposal->update([
            'status' => 'approved',
            'approved_rent' => $finalRent,
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $proposal->lease->update([
            'next_increment_due_date' => $effectiveFrom
                ->copy()
                ->addMonths($proposal->lease->rent_increment_frequency_months),
        ]);

        $this->notifyTenants($proposal);
    }

    public function reject(RentIncrementProposal $proposal, User $reviewer, ?string $note = null): void
    {
        $this->assertPending($proposal);

        $proposal->update([
            'status' => 'rejected',
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $proposal->lease->update([
            'next_increment_due_date' => now()->addMonth()->startOfMonth(),
        ]);
    }

    private function resolveFinalRent(RentIncrementProposal $proposal, ?string $overrideType, ?float $overrideValue): float
    {
        if ($overrideType === null) {
            return (float) $proposal->proposed_rent;
        }

        if ($overrideValue === null) {
            throw ValidationException::withMessages([
                'override_value' => 'An override value is required when overriding the proposed rent.',
            ]);
        }

        return match ($overrideType) {
            'fixed' => round($overrideValue, 2),
            'percentage' => round((float) $proposal->current_rent * (1 + $overrideValue / 100), 2),
            default => throw ValidationException::withMessages([
                'override_type' => 'override_type must be "fixed" or "percentage".',
            ]),
        };
    }

    private function notifyTenants(RentIncrementProposal $proposal): void
    {
        $proposal->lease->tenants->each(
            fn (Tenant $tenant) => $tenant->notify(new TenantRentIncrementApproved($proposal))
        );
    }

    private function assertPending(RentIncrementProposal $proposal): void
    {
        if ($proposal->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'This proposal has already been reviewed.',
            ]);
        }
    }
}
