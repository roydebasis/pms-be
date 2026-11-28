<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreLeaseRequest;
use App\Http\Requests\Api\V1\TerminateLeaseRequest;
use App\Http\Requests\Api\V1\UpdateLeaseRequest;
use App\Http\Resources\Api\V1\LeaseResource;
use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lease::class);

        $leases = Lease::query()
            ->with('unit', 'tenants')
            ->when($request->query('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->query('unit_id'), fn ($query, string $unitId) => $query->where('unit_id', $unitId))
            ->latest()
            ->paginate(20)
            ->through(fn (Lease $lease): LeaseResource => new LeaseResource($lease));

        return ApiResponse::paginated($leases);
    }

    public function store(StoreLeaseRequest $request): JsonResponse
    {
        $this->authorize('create', Lease::class);

        $data = $request->validated();
        $tenantRows = $data['tenants'] ?? [];
        unset($data['tenants']);

        $unit = Unit::findOrFail($data['unit_id']);

        $lease = DB::transaction(function () use ($data, $unit, $tenantRows): Lease {
            $lease = Lease::create([...$data, 'organization_id' => $unit->organization_id]);

            foreach ($tenantRows as $row) {
                $lease->attachTenant(Tenant::findOrFail($row['tenant_id']), (bool) $row['is_primary']);
            }

            return $lease;
        });

        return ApiResponse::success(
            new LeaseResource($lease->load('unit', 'tenants')),
            'Lease created.',
            201,
        );
    }

    public function show(Lease $lease): JsonResponse
    {
        $this->authorize('view', $lease);

        return ApiResponse::success(
            new LeaseResource($lease->load('unit', 'tenants', 'rentRevisions')),
        );
    }

    public function update(UpdateLeaseRequest $request, Lease $lease): JsonResponse
    {
        $this->authorize('update', $lease);

        $lease->update($request->validated());

        return ApiResponse::success(new LeaseResource($lease->fresh()->load('unit', 'tenants')), 'Lease updated.');
    }

    public function destroy(Lease $lease): JsonResponse
    {
        $this->authorize('delete', $lease);

        $lease->delete();

        return ApiResponse::success([], 'Lease deleted.');
    }

    public function terminate(TerminateLeaseRequest $request, Lease $lease): JsonResponse
    {
        $this->authorize('terminate', $lease);

        $lease->update([
            'status' => 'terminated',
            'end_date' => $request->validated('end_date') ?? $lease->end_date,
        ]);

        return ApiResponse::success(new LeaseResource($lease->fresh()->load('unit', 'tenants')), 'Lease terminated.');
    }
}
