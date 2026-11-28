<?php

namespace App\Actions;

use App\Enums\InvitationStatus;
use App\Enums\LeaseRenterRole;
use App\Enums\TenancyAccessStatus;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\OrganizationRenter;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Atomic renter association: invitation state, profile link and tenancy access
 * commit together. Never called without explicit renter consent.
 */
class AssociateRenterAction
{
    public function execute(RenterInvitation $invitation, Tenant $tenant, bool $consentConfirmed): RenterInvitation
    {
        if ($tenant->email_verified_at === null) {
            throw ValidationException::withMessages(['email' => 'Verify your email before accepting an invitation.']);
        }

        if (! $consentConfirmed) {
            throw ValidationException::withMessages(['consent' => 'Explicit consent is required.']);
        }

        return DB::transaction(function () use ($invitation, $tenant): RenterInvitation {
            $locked = RenterInvitation::where('id', $invitation->id)
                ->where('status', InvitationStatus::PENDING)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw ValidationException::withMessages(['invitation' => 'This invitation is no longer available.']);
            }

            $profile = OrganizationRenter::where('id', $locked->organization_renter_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($profile->tenant_id !== null && $profile->tenant_id !== $tenant->id) {
                throw ValidationException::withMessages(['email' => 'This profile is already linked to another account.']);
            }

            $profile->associateTenant($tenant, true);

            $locked->update([
                'status' => InvitationStatus::ACCEPTED,
                'accepted_at' => now(),
            ]);

            $leaseId = $locked->context['lease_id'] ?? null;

            if ($leaseId !== null) {
                $membership = LeaseRenter::where('organization_renter_id', $profile->id)
                    ->where('lease_id', $leaseId)
                    ->first();

                if ($membership === null) {
                    $lease = Lease::withoutGlobalScopes()->findOrFail($leaseId);
                    LeaseRenter::create([
                        'organization_id' => $profile->organization_id,
                        'lease_id' => $lease->id,
                        'organization_renter_id' => $profile->id,
                        'tenant_id' => $tenant->id,
                        'renter_role' => LeaseRenterRole::CO_TENANT,
                        'invitation_status' => InvitationStatus::ACCEPTED,
                        'tenancy_access_status' => TenancyAccessStatus::ACTIVE,
                        'effective_from' => now()->toDateString(),
                    ]);
                } else {
                    $membership->update([
                        'invitation_status' => InvitationStatus::ACCEPTED,
                        'tenancy_access_status' => TenancyAccessStatus::ACTIVE,
                    ]);
                }
            }

            RenterAuditLog::create([
                'event_type' => 'profile.linked',
                'actor_type' => 'tenant',
                'actor_id' => $tenant->id,
                'organization_id' => $profile->organization_id,
                'tenant_id' => $tenant->id,
                'organization_renter_id' => $profile->id,
                'meta' => ['invitation_id' => $locked->id],
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }
}
