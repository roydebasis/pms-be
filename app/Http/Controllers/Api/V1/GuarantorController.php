<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreGuarantorRequest;
use App\Http\Requests\Api\V1\UpdateGuarantorRequest;
use App\Http\Resources\Api\V1\GuarantorResource;
use App\Models\Lease;
use App\Models\LeaseGuarantor;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;

class GuarantorController extends Controller
{
    public function index(Lease $lease): JsonResponse
    {
        $this->authorize('view', $lease);

        $guarantors = $lease->guarantors()
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (LeaseGuarantor $guarantor): GuarantorResource => new GuarantorResource($guarantor));

        return ApiResponse::paginated($guarantors);
    }

    public function store(StoreGuarantorRequest $request, Lease $lease): JsonResponse
    {
        $this->authorize('update', $lease);

        $guarantor = $lease->guarantors()->create([
            ...$request->validated(),
            'organization_id' => $lease->organization_id,
        ]);

        return ApiResponse::success(new GuarantorResource($guarantor), 'Guarantor added.', 201);
    }

    public function show(Lease $lease, LeaseGuarantor $guarantor): JsonResponse
    {
        $this->authorize('view', $lease);
        $this->assertWithinLease($lease, $guarantor);

        return ApiResponse::success(new GuarantorResource($guarantor));
    }

    public function update(UpdateGuarantorRequest $request, Lease $lease, LeaseGuarantor $guarantor): JsonResponse
    {
        $this->authorize('update', $lease);
        $this->assertWithinLease($lease, $guarantor);

        $guarantor->update($request->validated());

        return ApiResponse::success(new GuarantorResource($guarantor->fresh()), 'Guarantor updated.');
    }

    public function destroy(Lease $lease, LeaseGuarantor $guarantor): JsonResponse
    {
        $this->authorize('update', $lease);
        $this->assertWithinLease($lease, $guarantor);

        $guarantor->delete();

        return ApiResponse::success([], 'Guarantor removed.');
    }

    private function assertWithinLease(Lease $lease, LeaseGuarantor $guarantor): void
    {
        abort_unless(
            (int) $guarantor->lease_id === $lease->id
                && (int) $guarantor->organization_id === (int) $lease->organization_id,
            404,
        );
    }
}
