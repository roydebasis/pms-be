<?php

namespace App\Console\Commands;

use App\Jobs\DeliverInvoiceJob;
use App\Models\RentCharge;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('invoices:deliver')]
#[Description('Queue invoice delivery for charges due today.')]
class DeliverRentInvoices extends Command
{
    public function handle(): int
    {
        $count = 0;

        RentCharge::withoutGlobalScopes()
            ->where('due_date', '<=', now()->toDateString())
            ->where('invoice_delivery_status', 'not_sent')
            ->orderBy('id')
            ->chunkById(100, function ($charges) use (&$count): void {
                foreach ($charges as $charge) {
                    DeliverInvoiceJob::dispatch($charge);
                    $count++;
                }
            });

        $this->info("Queued {$count} invoice(s).");

        return self::SUCCESS;
    }
}
