<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUnitRequest;
use App\Http\Requests\Api\V1\UpdateUnitRequest;
use App\Http\Resources\Api\V1\UnitResource;
use App\Models\Property;
use App\Models\RenterAuditLog;
use App\Models\Unit;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index(Request $request, Property $property): JsonResponse
    {
        $this->authorize('view', $property);

        $units = $property->units()
            ->when($request->query('status'), fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('unit_number')
            ->paginate(20)
            ->through(fn (Unit $unit): UnitResource => new UnitResource($unit));

        return ApiResponse::paginated($units);
    }

    public function store(StoreUnitRequest $request, Property $property): JsonResponse
    {
        $this->authorize('create', Unit::class);

        $unit = $property->units()->create([
            ...$request->validated(),
            'organization_id' => $property->organization_id,
        ]);

        return ApiResponse::success(new UnitResource($unit), 'Unit created.', 201);
    }

    public function vacant(): JsonResponse
    {
        $this->authorize('viewAny', Unit::class);

        $units = Unit::query()
            ->with('property:id,name')
            ->where('status', 'vacant')
            ->orderBy('vacant_since')
            ->paginate(20)
            ->through(fn (Unit $unit): UnitResource => new UnitResource($unit));

        return ApiResponse::paginated($units);
    }

    public function show(Unit $unit): JsonResponse
    {
        $this->authorize('view', $unit);

        return ApiResponse::success(new UnitResource($unit));
    }

    public function update(UpdateUnitRequest $request, Unit $unit): JsonResponse
    {
        $this->authorize('update', $unit);

        $before = $unit->status;
        $unit->update($request->validated());

        if ($unit->status !== $before) {
            RenterAuditLog::create([
                'event_type' => 'unit.status_changed',
                'actor_type' => 'user',
                'actor_id' => $request->user('sanctum')->id,
                'organization_id' => $unit->organization_id,
                'meta' => ['unit_id' => $unit->id, 'from' => $before, 'to' => $unit->status],
                'created_at' => now(),
            ]);
        }

        return ApiResponse::success(new UnitResource($unit->fresh()), 'Unit updated.');
    }

    public function destroy(Unit $unit): JsonResponse
    {
        $this->authorize('delete', $unit);

        $unit->delete();

        return ApiResponse::success([], 'Unit deleted.');
    }
}
