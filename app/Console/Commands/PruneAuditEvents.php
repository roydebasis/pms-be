<?php

namespace App\Console\Commands;

use App\Models\AuditEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('audit:prune')]
#[Description('Delete audit events older than the configured retention window.')]
class PruneAuditEvents extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('renter.audit.retention_days', 365));

        // Query-builder delete intentionally bypasses the append-only model guard.
        $deleted = AuditEvent::query()->where('created_at', '<', $cutoff)->delete();

        if ($this->output !== null) {
            $this->info("Pruned {$deleted} audit event(s).");
        }

        return self::SUCCESS;
    }
}
