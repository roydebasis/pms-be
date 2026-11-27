<?php

namespace App\Console\Commands;

use App\Models\RentCharge;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('rent:post-late-fees')]
#[Description('Post a one-time late fee on overdue charges after the grace period.')]
class PostLateFees extends Command
{
    public function handle(): int
    {
        $count = 0;

        RentCharge::withoutGlobalScopes()
            ->where('status', '!=', 'paid')
            ->where('due_date', '<', now()->subDays(3))
            ->where('late_fee_applied', 0)
            ->with('lease')
            ->chunkById(100, function ($charges) use (&$count): void {
                foreach ($charges as $charge) {
                    $lease = $charge->lease;
                    $grace = (int) ($lease->late_fee_grace_days ?? 3);

                    if ($charge->due_date->gt(now()->subDays($grace))) {
                        continue;
                    }

                    $fee = $lease->late_fee_type === 'percentage'
                        ? round((float) $charge->amount_due * (float) $lease->late_fee_amount / 100, 2)
                        : (float) $lease->late_fee_amount;

                    if ($fee <= 0) {
                        continue;
                    }

                    DB::transaction(function () use ($charge, $fee): void {
                        $charge->update([
                            'late_fee_applied' => $fee,
                            'amount_due' => (float) $charge->amount_due + $fee,
                        ]);
                    });
                    $count++;
                }
            });

        $this->info("Posted {$count} late fee(s).");

        return self::SUCCESS;
    }
}
