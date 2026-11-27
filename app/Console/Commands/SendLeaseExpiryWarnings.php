<?php

namespace App\Console\Commands;

use App\Models\Lease;
use App\Models\RenterAuditLog;
use App\Notifications\LeaseExpiryWarning;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reminders:lease-expiry')]
#[Description('Notify tenants of leases expiring soon.')]
class SendLeaseExpiryWarnings extends Command
{
    public function handle(): int
    {
        $window = now()->addDays((int) config('renter.reminders.lease_expiry_days', 30));
        $count = 0;

        Lease::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereBetween('end_date', [now()->toDateString(), $window->toDateString()])
            ->chunkById(100, function ($leases) use (&$count): void {
                foreach ($leases as $lease) {
                    $sent = RenterAuditLog::where('event_type', 'reminder.lease_expiry')
                        ->where('meta->lease_id', $lease->id)
                        ->where('meta->date', now()->toDateString())
                        ->exists();

                    if ($sent) {
                        continue;
                    }

                    foreach ($lease->tenants as $tenant) {
                        $tenant->notify(new LeaseExpiryWarning($lease));
                    }

                    RenterAuditLog::create([
                        'event_type' => 'reminder.lease_expiry',
                        'actor_type' => 'system',
                        'organization_id' => $lease->organization_id,
                        'meta' => ['lease_id' => $lease->id, 'date' => now()->toDateString()],
                        'created_at' => now(),
                    ]);
                    $count++;
                }
            });

        if ($this->output !== null) {
            $this->info("Sent {$count} lease-expiry reminder(s).");
        }

        return self::SUCCESS;
    }
}
