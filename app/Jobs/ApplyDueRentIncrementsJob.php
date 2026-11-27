<?php

namespace App\Jobs;

use App\Actions\ApplyRentIncrementAction;
use App\Actions\RaiseRentIncrementProposalAction;
use App\Models\Lease;
use App\Models\RentIncrementProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ApplyDueRentIncrementsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(
        ApplyRentIncrementAction $applyRentIncrement,
        RaiseRentIncrementProposalAction $raiseProposal,
    ): void {
        // Global scope is org-based and relies on auth() — this job runs outside
        // a request, so bypass it explicitly and iterate every org's leases.
        Lease::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereIn('rent_increment_mode', ['auto', 'manual_approval'])
            ->whereNotNull('next_increment_due_date')
            ->where('next_increment_due_date', '<=', now()->addDays(60)->toDateString())
            ->chunkById(100, function ($leases) use ($applyRentIncrement, $raiseProposal) {
                foreach ($leases as $lease) {
                    $this->processLease($lease, $applyRentIncrement, $raiseProposal);
                }
            });
    }

    private function processLease(
        Lease $lease,
        ApplyRentIncrementAction $applyRentIncrement,
        RaiseRentIncrementProposalAction $raiseProposal,
    ): void {
        $dueDate = $lease->next_increment_due_date;

        if ($lease->rent_increment_mode === 'auto') {
            if ($dueDate->isAfter(now()->toDateString())) {
                return;
            }
        } elseif ($lease->rent_increment_mode === 'manual_approval') {
            $leadDays = (int) ($lease->rent_increment_proposal_lead_days ?? 7);

            if ($dueDate->copy()->subDays($leadDays)->isAfter(now()->toDateString())) {
                return;
            }
        }

        if ($lease->rent_increment_mode === 'auto') {
            $newRent = $lease->calculateNextRent();

            $applyRentIncrement->execute(
                $lease,
                $newRent,
                $lease->next_increment_due_date,
                'Auto-applied annual increment',
            );

            $lease->update([
                'next_increment_due_date' => $lease->next_increment_due_date
                    ->copy()
                    ->addMonths($lease->rent_increment_frequency_months),
            ]);

            return;
        }

        if ($lease->rent_increment_mode === 'manual_approval') {
            $alreadyPending = RentIncrementProposal::withoutGlobalScopes()
                ->where('lease_id', $lease->id)
                ->where('status', 'pending')
                ->exists();

            if (! $alreadyPending) {
                $raiseProposal->execute($lease);
            }
            // If one's already pending, leave next_increment_due_date as-is —
            // it only advances once a reviewer approves or rejects (see
            // ReviewRentIncrementProposalAction), so we don't spam duplicates.
        }
    }
}
