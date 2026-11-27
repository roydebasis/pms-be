<?php

namespace App\Actions;

use App\Enums\InvitationStatus;
use App\Enums\RenterInvitationType;
use App\Enums\RenterProfileStatus;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Staff-side invitation creation. The existence check is private and its result
 * is never returned to the caller (CONF-5).
 */
class InviteRenterAction
{
    public const UNIFORM_MESSAGE = 'If an account exists, instructions have been sent; otherwise an invitation to register has been sent.';

    /**
     * @return array{invitation: RenterInvitation, token: string, message: string}
     */
    public function execute(
        Organization $organization,
        User $invitedBy,
        string $name,
        string $email,
        string $phone,
        ?int $leaseId = null,
    ): array {
        $normalized = mb_strtolower(trim($email));
        $globalAccount = Tenant::whereRaw('LOWER(email) = ?', [$normalized])->first();
        $type = $globalAccount === null
            ? RenterInvitationType::NEW_RENTER
            : RenterInvitationType::EXISTING_RENTER;

        return DB::transaction(function () use (
            $organization, $invitedBy, $name, $email, $phone, $leaseId, $normalized, $type,
        ): array {
            $profile = OrganizationRenter::where('organization_id', $organization->id)
                ->where('email_normalized', $normalized)
                ->first();

            if ($profile !== null && $profile->tenant_id !== null && $profile->status === RenterProfileStatus::INACTIVE) {
                throw ValidationException::withMessages([
                    'email' => 'This profile is no longer active in this organization.',
                ]);
            }

            if ($profile === null) {
                $profile = OrganizationRenter::create([
                    'organization_id' => $organization->id,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'status' => RenterProfileStatus::UNLINKED,
                ]);
            }

            RenterInvitation::where('organization_renter_id', $profile->id)
                ->where('status', InvitationStatus::PENDING)
                ->update(['status' => InvitationStatus::CANCELLED]);

            $token = Str::random(64);
            $invitation = RenterInvitation::create([
                'organization_id' => $organization->id,
                'organization_renter_id' => $profile->id,
                'email' => $email,
                'invitation_token_hash' => hash('sha256', $token),
                'invitation_type' => $type,
                'status' => InvitationStatus::PENDING,
                'expires_at' => now()->addDays((int) config('renter.invitation_ttl_days', 7)),
                'invited_by_user_id' => $invitedBy->id,
                'context' => [
                    'organization_name' => $organization->name,
                    'lease_id' => $leaseId,
                ],
            ]);

            RenterAuditLog::create([
                'event_type' => 'invitation.created',
                'actor_type' => 'user',
                'actor_id' => $invitedBy->id,
                'organization_id' => $organization->id,
                'meta' => ['invitation_id' => $invitation->id],
                'created_at' => now(),
            ]);

            return [
                'invitation' => $invitation,
                'token' => $token,
                'message' => self::UNIFORM_MESSAGE,
            ];
        });
    }
}
