<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\InviteRenterAction;
use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRenterInvitationRequest;
use App\Http\Resources\Api\V1\RenterInvitationResource;
use App\Models\Organization;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RenterInvitationController extends Controller
{
    public function index(Request $request, OrganizationContext $context): JsonResponse
    {
        $this->assertPermission($request);

        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,accepted,declined,expired,cancelled'],
        ]);

        $organizationId = $context->current()->organizationId;

        $invitations = RenterInvitation::query()
            ->with('profile')
            ->where('organization_id', $organizationId)
            ->when(
                $filters['status'] ?? null,
                fn ($query, string $status) => $query->where('status', $status),
            )
            ->latest('id')
            ->paginate(20)
            ->through(fn (RenterInvitation $invitation): RenterInvitationResource => new RenterInvitationResource($invitation));

        return ApiResponse::paginated($invitations);
    }

    public function store(
        StoreRenterInvitationRequest $request,
        InviteRenterAction $action,
        OrganizationContext $context,
    ): JsonResponse {
        $this->assertPermission($request);

        $organizationId = $context->current()->organizationId;
        $organization = Organization::findOrFail($organizationId);
        $data = $request->validated();

        $result = $action->execute(
            $organization,
            $request->user('sanctum'),
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['lease_id'] ?? null,
        );

        return ApiResponse::success([
            'invitation' => new RenterInvitationResource($result['invitation']),
            'invitation_token' => $result['token'],
        ], $result['message'], 201);
    }

    public function resend(
        RenterInvitation $renterInvitation,
        Request $request,
        OrganizationContext $context,
    ): JsonResponse {
        $this->assertPermission($request);
        $this->assertInOrganization($renterInvitation, $context);

        abort_unless($renterInvitation->isPending(), 422, 'Only pending invitations can be resent.');

        $token = Str::random(64);

        DB::transaction(function () use ($renterInvitation, $token, $request): void {
            $renterInvitation->update([
                'invitation_token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays((int) config('renter.invitation_ttl_days', 7)),
            ]);
            RenterAuditLog::create([
                'event_type' => 'invitation.resent',
                'actor_type' => 'user',
                'actor_id' => $request->user('sanctum')->id,
                'organization_id' => $renterInvitation->organization_id,
                'meta' => ['invitation_id' => $renterInvitation->id],
                'created_at' => now(),
            ]);
        });

        return ApiResponse::success([
            'invitation' => new RenterInvitationResource($renterInvitation->fresh()),
            'invitation_token' => $token,
        ], InviteRenterAction::UNIFORM_MESSAGE);
    }

    public function cancel(
        RenterInvitation $renterInvitation,
        Request $request,
        OrganizationContext $context,
    ): JsonResponse {
        $this->assertPermission($request);
        $this->assertInOrganization($renterInvitation, $context);

        abort_unless($renterInvitation->isPending(), 422, 'Only pending invitations can be cancelled.');

        $renterInvitation->update(['status' => InvitationStatus::CANCELLED]);
        RenterAuditLog::create([
            'event_type' => 'invitation.cancelled',
            'actor_type' => 'user',
            'actor_id' => $request->user('sanctum')->id,
            'organization_id' => $renterInvitation->organization_id,
            'meta' => ['invitation_id' => $renterInvitation->id],
            'created_at' => now(),
        ]);

        return ApiResponse::success([], 'Invitation cancelled.');
    }

    private function assertPermission(Request $request): void
    {
        abort_unless($request->user('sanctum')->hasPermissionTo('users.invite', 'web'), 403);
    }

    private function assertInOrganization(RenterInvitation $invitation, OrganizationContext $context): void
    {
        abort_unless(
            (int) $invitation->organization_id === $context->current()->organizationId,
            404,
        );
    }
}
