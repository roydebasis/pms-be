<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePaymentSessionRequest;
use App\Models\Payment;
use App\Models\PaymentSession;
use App\Modules\Billing\SslCommerzPaymentService;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SslCommerzController extends Controller
{
    public function store(StorePaymentSessionRequest $request, SslCommerzPaymentService $service): JsonResponse
    {
        $this->authorize('create', Payment::class);

        $data = $request->validated();
        $payerType = isset($data['paid_by_tenant_id']) ? 'tenant' : 'user';
        $payerId = (int) ($data['paid_by_tenant_id'] ?? $data['paid_by_user_id']);

        $result = $service->createSession($data, $payerType, $payerId);

        return ApiResponse::success([
            ...$result['session']->toApiArray(),
            'session_key' => $result['response']['sessionkey'] ?? null,
            'redirect_url' => $result['response']['GatewayPageURL'],
            'logo' => $result['response']['storeLogo'] ?? null,
        ], 'SSLCommerz session created.', 201);
    }

    public function show(Request $request, PaymentSession $paymentSession): JsonResponse
    {
        $this->authorize('viewAny', Payment::class);

        return ApiResponse::success($paymentSession->toApiArray());
    }
}
