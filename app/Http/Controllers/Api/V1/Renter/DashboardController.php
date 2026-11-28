<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RenterLeaseResource;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use App\Shared\Authorization\LeaseVisibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $leases = LeaseVisibility::scopeForTenant(Lease::query(), $tenant)
            ->with('unit.property')
            ->orderBy('id')
            ->get();
        $leaseIds = $leases->pluck('id');

        $collected = Payment::whereIn('lease_id', $leaseIds)
            ->where('status', 'succeeded')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');

        $outstanding = RentCharge::whereIn('lease_id', $leaseIds)
            ->where('status', '!=', 'paid')
            ->get()
            ->sum(fn (RentCharge $charge) => max(0, (float) $charge->amount_due - (float) $charge->amount_paid));

        $propertyIds = $leases->pluck('unit.property_id')->filter()->unique()->all();
        $properties = Property::whereIn('id', $propertyIds)
            ->withCount([
                'units',
                'units as occupied_units_count' => fn ($query) => $query->where('status', 'occupied'),
            ])->get();
        $totalUnits = $properties->sum('units_count');
        $occupied = $properties->sum('occupied_units_count');
        $occupancy = $totalUnits > 0 ? round($occupied / $totalUnits * 100, 1) : 0.0;

        return ApiResponse::success([
            'rent_collected_this_month' => (string) round((float) $collected, 2),
            'outstanding_dues' => number_format($outstanding, 2, '.', ''),
            'occupancy_rate' => $occupancy,
            'leases' => RenterLeaseResource::collection($leases),
        ]);
    }

    public function leases(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $leases = LeaseVisibility::scopeForTenant(Lease::query(), $tenant)
            ->with('unit.property')
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (Lease $lease): RenterLeaseResource => new RenterLeaseResource($lease));

        return ApiResponse::paginated($leases);
    }
}
