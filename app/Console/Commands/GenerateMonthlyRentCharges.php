<?php

namespace App\Console\Commands;

use App\Actions\GenerateRentChargeAction;
use App\Models\Lease;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('rent:generate-charges')]
#[Description('Generate monthly rent charges for active leases.')]
class GenerateMonthlyRentCharges extends Command
{
    public function __construct(private readonly GenerateRentChargeAction $generator)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $periodStart = now()->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $created = 0;

        Lease::withoutGlobalScopes()
            ->where('status', 'active')
            ->orderBy('id')
            ->chunkById(100, function ($leases) use ($periodStart, $periodEnd, &$created): void {
                foreach ($leases as $lease) {
                    try {
                        $this->generator->execute($lease, $periodStart, $periodEnd);
                        $created++;
                    } catch (ValidationException) {
                        // Idempotent: this period was already generated.
                    }
                }
            });

        $this->info("Created {$created} charge(s).");

        return self::SUCCESS;
    }
}
