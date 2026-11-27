<?php

namespace App\Console\Commands;

use App\Enums\InvitationStatus;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('renter:expire-invitations')]
#[Description('Mark pending renter invitations past their expiry as expired.')]
class ExpireRenterInvitations extends Command
{
    public function handle(): int
    {
        $expired = RenterInvitation::query()
            ->where('status', InvitationStatus::PENDING)
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($expired as $invitation) {
            $invitation->update(['status' => InvitationStatus::EXPIRED]);
            RenterAuditLog::create([
                'event_type' => 'invitation.expired',
                'actor_type' => 'system',
                'organization_id' => $invitation->organization_id,
                'meta' => ['invitation_id' => $invitation->id],
                'created_at' => now(),
            ]);
        }

        $this->info("Expired {$expired->count()} invitation(s).");

        return self::SUCCESS;
    }
}
