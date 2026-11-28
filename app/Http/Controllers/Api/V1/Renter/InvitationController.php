<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Actions\AssociateRenterAction;
use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RenterInvitationResource;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenant = $this->tenant($request);
        $normalized = mb_strtolower(trim((string) $tenant->email));

        $invitations = RenterInvitation::where('email_normalized', $normalized)
            ->where('status', InvitationStatus::PENDING)
            ->where('expires_at', '>', now())
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (RenterInvitation $invitation): RenterInvitationResource => new RenterInvitationResource($invitation));

        return ApiResponse::paginated($invitations);
    }

    public function show(Request $request, RenterInvitation $renterInvitation): JsonResponse
    {
        $tenant = $this->tenant($request);
        abort_unless($this->belongsToTenant($renterInvitation, $tenant), 404);

        return ApiResponse::success(new RenterInvitationResource($renterInvitation));
    }

    public function accept(
        Request $request,
        RenterInvitation $renterInvitation,
        AssociateRenterAction $action,
    ): JsonResponse {
        $tenant = $this->tenant($request);
        abort_unless($this->belongsToTenant($renterInvitation, $tenant), 404);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'consent' => ['required', 'accepted'],
        ]);

        abort_unless(hash_equals(
            $renterInvitation->invitation_token_hash,
            hash('sha256', $data['token']),
        ), 404, 'This invitation is no longer available.');

        $invitation = $action->execute($renterInvitation, $tenant, true);

        return ApiResponse::success(
            new RenterInvitationResource($invitation),
            'Invitation accepted.',
        );
    }

    public function decline(Request $request, RenterInvitation $renterInvitation): JsonResponse
    {
        $tenant = $this->tenant($request);
        abort_unless($this->belongsToTenant($renterInvitation, $tenant), 404);

        DB::transaction(function () use ($renterInvitation, $tenant): void {
            $locked = RenterInvitation::where('id', $renterInvitation->id)
                ->where('status', InvitationStatus::PENDING)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw ValidationException::withMessages(['invitation' => 'This invitation is no longer available.']);
            }

            $locked->update(['status' => InvitationStatus::DECLINED]);
            RenterAuditLog::create([
                'event_type' => 'invitation.declined',
                'actor_type' => 'tenant',
                'actor_id' => $tenant->id,
                'tenant_id' => $tenant->id,
                'organization_id' => $locked->organization_id,
                'meta' => ['invitation_id' => $locked->id],
                'created_at' => now(),
            ]);
        });

        return ApiResponse::success([], 'Invitation declined.');
    }

    private function tenant(Request $request): Tenant
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');

        return $tenant;
    }

    private function belongsToTenant(RenterInvitation $invitation, Tenant $tenant): bool
    {
        return $invitation->email_normalized === mb_strtolower(trim((string) $tenant->email))
            && $invitation->isPending();
    }
}
