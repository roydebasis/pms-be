<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Renter\StorePaymentSessionRequest;
use App\Models\Lease;
use App\Models\Tenant;
use App\Modules\Billing\SslCommerzPaymentService;
use App\Shared\ApiResponse;
use App\Shared\Authorization\RenterLeaseAccess;
use Illuminate\Http\JsonResponse;

class SslCommerzController extends Controller
{
    public function store(StorePaymentSessionRequest $request, SslCommerzPaymentService $service): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $data = $request->validated();

        $lease = Lease::withoutGlobalScopes()->findOrFail((int) $data['lease_id']);
        abort_unless(RenterLeaseAccess::can($tenant, $lease), 404);

        $result = $service->createSession($data, 'tenant', $tenant->id);

        return ApiResponse::success([
            ...$result['session']->toApiArray(),
            'session_key' => $result['response']['sessionkey'] ?? null,
            'redirect_url' => $result['response']['GatewayPageURL'],
            'logo' => $result['response']['storeLogo'] ?? null,
        ], 'SSLCommerz session created.', 201);
    }
}
