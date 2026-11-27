<?php

namespace App\Console\Commands;

use App\Models\RenterAuditLog;
use App\Models\SupportGrant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('support:expire-grants')]
#[Description('Audit support grants past their expiry time.')]
class ExpireSupportGrants extends Command
{
    public function handle(): int
    {
        $count = 0;

        SupportGrant::query()
            ->whereNull('revoked_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($grants) use (&$count): void {
                foreach ($grants as $grant) {
                    RenterAuditLog::firstOrCreate([
                        'event_type' => 'support_grant.expired',
                        'actor_type' => 'system',
                        'organization_id' => $grant->organization_id,
                        'meta' => ['grant_id' => $grant->id],
                        'created_at' => $grant->expires_at,
                    ]);
                    $count++;
                }
            });

        $this->info("Audited {$count} expired grant(s).");

        return self::SUCCESS;
    }
}
