<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOccupantRequest;
use App\Http\Requests\Api\V1\UpdateOccupantRequest;
use App\Http\Resources\Api\V1\OccupantResource;
use App\Models\Lease;
use App\Models\LeaseOccupant;
use App\Models\RenterAuditLog;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;

class OccupantController extends Controller
{
    public function index(Lease $lease): JsonResponse
    {
        $this->authorize('view', $lease);

        $occupants = $lease->occupants()
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (LeaseOccupant $occupant): OccupantResource => new OccupantResource($occupant));

        return ApiResponse::paginated($occupants);
    }

    public function store(StoreOccupantRequest $request, Lease $lease): JsonResponse
    {
        $this->authorize('update', $lease);

        $occupant = $lease->occupants()->create([
            ...$request->validated(),
            'organization_id' => $lease->organization_id,
        ]);

        return ApiResponse::success(new OccupantResource($occupant), 'Occupant added.', 201);
    }

    public function show(Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('view', $lease);
        $this->assertWithinLease($lease, $occupant);

        return ApiResponse::success(new OccupantResource($occupant));
    }

    public function update(UpdateOccupantRequest $request, Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('update', $lease);
        $this->assertWithinLease($lease, $occupant);

        $occupant->update($request->validated());

        return ApiResponse::success(new OccupantResource($occupant->fresh()), 'Occupant updated.');
    }

    public function destroy(Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('update', $lease);
        $this->assertWithinLease($lease, $occupant);

        $occupant->delete();

        return ApiResponse::success([], 'Occupant removed.');
    }

    public function document(Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('view', $lease);
        $this->assertWithinLease($lease, $occupant);

        RenterAuditLog::create([
            'event_type' => 'occupant.document_viewed',
            'actor_type' => 'user',
            'actor_id' => auth()->id(),
            'organization_id' => $occupant->organization_id,
            'lease_id' => $lease->id,
            'meta' => ['occupant_id' => $occupant->id],
            'created_at' => now(),
        ]);

        return ApiResponse::success([
            'occupant_id' => $occupant->id,
            'document_type' => $occupant->identity_document_type,
            'document_number' => $occupant->identity_document_number,
        ]);
    }

    private function assertWithinLease(Lease $lease, LeaseOccupant $occupant): void
    {
        abort_unless(
            (int) $occupant->lease_id === $lease->id
                && (int) $occupant->organization_id === (int) $lease->organization_id,
            404,
        );
    }
}
