<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ReviewRentIncrementProposalAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRentIncrementProposalRequest;
use App\Http\Resources\Api\V1\RentIncrementProposalResource;
use App\Models\Lease;
use App\Models\RentIncrementProposal;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RentIncrementProposalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', RentIncrementProposal::class);

        $proposals = RentIncrementProposal::with('lease.unit.property')
            ->where('status', $request->query('status', 'pending'))
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($proposals);
    }

    public function store(
        StoreRentIncrementProposalRequest $request,
        OrganizationContext $context,
    ): JsonResponse {
        $this->authorize('create', RentIncrementProposal::class);

        $data = $request->validated();
        $organizationId = $context->current()->organizationId;
        $lease = $organizationId === null
            ? null
            : Lease::query()
                ->where('organization_id', $organizationId)
                ->find($data['lease_id']);

        abort_unless($lease !== null, 404);

        if ($lease->incrementProposals()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages([
                'lease_id' => 'This lease already has a pending rent increment proposal.',
            ]);
        }

        $proposal = RentIncrementProposal::create([
            'organization_id' => $lease->organization_id,
            'lease_id' => $lease->id,
            'current_rent' => $lease->rentEffectiveOn(now()),
            'proposed_rent' => round((float) $data['proposed_rent'], 2),
            'effective_from' => $lease->next_increment_due_date ?? now()->startOfDay(),
            'basis' => 'Manual proposal',
            'note' => $data['note'] ?? null,
            'status' => 'pending',
        ]);

        return ApiResponse::success(
            new RentIncrementProposalResource($proposal->load('lease.unit.property')),
            'Rent increment proposal created.',
            201,
        );
    }

    public function approve(RentIncrementProposal $proposal, Request $request, ReviewRentIncrementProposalAction $action)
    {
        $this->authorize('update', $proposal);

        // override_type/override_value let a manager edit the system's suggested
        // amount before approving — either a flat new rent or a different %.
        $data = $request->validate([
            'override_type' => ['nullable', 'in:fixed,percentage'],
            'override_value' => ['required_with:override_type', 'nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->approve(
            $proposal,
            $request->user(),
            $data['override_type'] ?? null,
            isset($data['override_value']) ? (float) $data['override_value'] : null,
            $data['note'] ?? null,
        );

        return response()->json([
            'status' => 'approved',
            'approved_rent' => $proposal->fresh()->approved_rent,
        ]);
    }

    public function reject(RentIncrementProposal $proposal, Request $request, ReviewRentIncrementProposalAction $action)
    {
        $this->authorize('update', $proposal);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->reject($proposal, $request->user(), $data['note'] ?? null);

        return response()->json(['status' => 'rejected']);
    }
}
