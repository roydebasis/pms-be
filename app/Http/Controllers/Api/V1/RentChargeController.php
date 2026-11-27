<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRentChargeRequest;
use App\Http\Resources\Api\V1\RentChargeResource;
use App\Jobs\DeliverInvoiceJob;
use App\Models\Lease;
use App\Models\RentCharge;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;

class RentChargeController extends Controller
{
    public function store(StoreRentChargeRequest $request): JsonResponse
    {
        $this->authorize('create', RentCharge::class);

        $data = $request->validated();
        $lease = Lease::findOrFail($data['lease_id']);

        $charge = RentCharge::create([...$data, 'organization_id' => $lease->organization_id]);

        return ApiResponse::success(new RentChargeResource($charge), 'Charge created.', 201);
    }

    public function resendInvoice(RentCharge $rentCharge): JsonResponse
    {
        $this->authorize('resendInvoice', $rentCharge);

        $rentCharge->update([
            'invoice_delivery_status' => 'not_sent',
            'invoice_delivery_failed_at' => null,
        ]);
        DeliverInvoiceJob::dispatch($rentCharge);

        return ApiResponse::success([], 'Invoice resend queued.');
    }
}
