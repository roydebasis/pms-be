<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ReviewRentIncrementProposalAction;
use App\Http\Controllers\Controller;
use App\Models\RentIncrementProposal;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
