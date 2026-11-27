<?php

namespace App\Console\Commands;

use App\Models\RentCharge;
use App\Models\RenterAuditLog;
use App\Notifications\RentDueReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reminders:rent-due')]
#[Description('Notify tenants of rent due soon.')]
class SendRentDueReminders extends Command
{
    public function handle(): int
    {
        $window = now()->addDays((int) config('renter.reminders.rent_due_days', 3));
        $count = 0;

        RentCharge::withoutGlobalScopes()
            ->where('status', '!=', 'paid')
            ->whereBetween('due_date', [now()->toDateString(), $window->toDateString()])
            ->with('lease')
            ->chunkById(100, function ($charges) use (&$count): void {
                foreach ($charges as $charge) {
                    $sent = RenterAuditLog::where('event_type', 'reminder.rent_due')
                        ->where('meta->charge_id', $charge->id)
                        ->where('meta->date', now()->toDateString())
                        ->exists();

                    if ($sent) {
                        continue;
                    }

                    foreach ($charge->lease->tenants as $tenant) {
                        $tenant->notify(new RentDueReminder($charge));
                    }

                    RenterAuditLog::create([
                        'event_type' => 'reminder.rent_due',
                        'actor_type' => 'system',
                        'organization_id' => $charge->organization_id,
                        'meta' => ['charge_id' => $charge->id, 'date' => now()->toDateString()],
                        'created_at' => now(),
                    ]);
                    $count++;
                }
            });

        if ($this->output !== null) {
            $this->info("Sent {$count} rent-due reminder(s).");
        }

        return self::SUCCESS;
    }
}
