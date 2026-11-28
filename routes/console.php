<?php

use App\Jobs\ApplyDueRentIncrementsJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ApplyDueRentIncrementsJob)->dailyAt('02:00');

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('renter:expire-invitations')->hourly();
Schedule::command('support:expire-grants')->hourly();
Schedule::command('reminders:rent-due')->dailyAt('08:00');
Schedule::command('reminders:lease-expiry')->dailyAt('08:30');
Schedule::command('audit:prune')->dailyAt('03:00');
Schedule::command('payments:reconcile-sslcommerz')->hourly();
Schedule::command('payments:refresh-sslcommerz-refunds')->hourly();
Schedule::command('rent:post-late-fees')->daily();
Schedule::command('rent:generate-charges')->monthlyOn(
    (int) config('billing.invoice.day_of_month', 1),
    (string) config('billing.invoice.time', '09:00'),
);
Schedule::command('invoices:deliver')->monthlyOn(
    (int) config('billing.invoice.day_of_month', 1),
    (string) config('billing.invoice.time', '09:00'),
);
