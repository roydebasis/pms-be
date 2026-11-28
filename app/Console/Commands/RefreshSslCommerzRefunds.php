<?php

namespace App\Console\Commands;

use App\Modules\Audit\AuditRecorder;
use App\Modules\Billing\SslCommerzPaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:refresh-sslcommerz-refunds')]
#[Description('Refresh SSLCommerz refund statuses and apply completed refunds.')]
class RefreshSslCommerzRefunds extends Command
{
    public function handle(SslCommerzPaymentService $service): int
    {
        $count = $service->refreshRefunds();

        app(AuditRecorder::class)->record(
            'payment_refund',
            null,
            'sslcommerz.refunds_refreshed',
            null,
            ['applied' => $count],
        );

        if ($this->output !== null) {
            $this->info("Applied {$count} SSLCommerz refund(s).");
        }

        return self::SUCCESS;
    }
}
