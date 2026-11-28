<?php

namespace App\Console\Commands;

use App\Modules\Audit\AuditRecorder;
use App\Modules\Billing\SslCommerzPaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:reconcile-sslcommerz')]
#[Description('Resolve pending SSLCommerz sessions using the transaction query API.')]
class ReconcileSslCommerzPayments extends Command
{
    public function handle(SslCommerzPaymentService $service): int
    {
        $count = $service->reconcilePending();

        app(AuditRecorder::class)->record(
            'payment_session',
            null,
            'sslcommerz.reconciled',
            null,
            ['count' => $count],
        );

        if ($this->output !== null) {
            $this->info("Reconciled {$count} SSLCommerz session(s).");
        }

        return self::SUCCESS;
    }
}
