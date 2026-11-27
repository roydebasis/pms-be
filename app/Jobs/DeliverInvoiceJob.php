<?php

namespace App\Jobs;

use App\Actions\GenerateInvoicePdfAction;
use App\Models\RentCharge;
use App\Models\RenterAuditLog;
use App\Models\Role;
use App\Models\User;
use App\Notifications\InvoiceDeliveryFailed;
use App\Notifications\RentInvoiceAvailable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class DeliverInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public RentCharge $charge) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [15 * 60, 60 * 60];
    }

    public function handle(GenerateInvoicePdfAction $pdf): void
    {
        $charge = $this->charge;
        $path = $pdf->execute($charge);

        $tenants = $charge->lease->tenants()->withoutGlobalScopes()->get();

        foreach ($tenants as $tenant) {
            $tenant->notify(new RentInvoiceAvailable($charge, $path));
        }

        $charge->update([
            'invoice_delivery_status' => 'sent',
            'invoice_delivery_failed_at' => null,
        ]);
        RenterAuditLog::create([
            'event_type' => 'invoice.delivered',
            'actor_type' => 'system',
            'organization_id' => $charge->organization_id,
            'meta' => ['rent_charge_id' => $charge->id, 'recipients' => $tenants->count()],
            'created_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $charge = $this->charge->fresh();

        if ($charge === null || $charge->invoice_delivery_status === 'sent') {
            return;
        }

        $charge->update([
            'invoice_delivery_status' => 'failed',
            'invoice_delivery_failed_at' => now(),
        ]);

        $roleIds = Role::where('organization_id', $charge->organization_id)
            ->whereIn('name', ['org_admin', 'owner'])
            ->pluck('id');

        User::whereHas('roles', fn ($q) => $q->whereIn('roles.id', $roleIds))
            ->get()
            ->each(fn (User $admin) => $admin->notify(new InvoiceDeliveryFailed($charge, $exception->getMessage())));

        RenterAuditLog::create([
            'event_type' => 'invoice.delivery_failed',
            'actor_type' => 'system',
            'organization_id' => $charge->organization_id,
            'meta' => ['rent_charge_id' => $charge->id, 'error' => $exception->getMessage()],
            'created_at' => now(),
        ]);
    }
}
