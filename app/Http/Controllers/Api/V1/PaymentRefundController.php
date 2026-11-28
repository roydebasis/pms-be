<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePaymentRefundRequest;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Modules\Billing\SslCommerzPaymentService;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentRefundController extends Controller
{
    public function store(
        StorePaymentRefundRequest $request,
        Payment $payment,
        SslCommerzPaymentService $service,
    ): JsonResponse {
        $this->authorize('view', $payment);

        $data = $request->validated();
        $refund = $service->initiateRefund(
            $payment,
            (float) $data['amount'],
            $data['remarks'],
            'user',
            $request->user('sanctum')->id,
        );

        return ApiResponse::success($refund->toApiArray(), 'Refund initiated.', 201);
    }

    public function index(Request $request, Payment $payment): JsonResponse
    {
        $this->authorize('view', $payment);

        $refunds = $payment->refunds()
            ->latest()
            ->paginate(20)
            ->through(fn (PaymentRefund $refund): array => $refund->toApiArray());

        return ApiResponse::paginated($refunds);
    }

    public function show(PaymentRefund $paymentRefund): JsonResponse
    {
        $this->authorize('view', $paymentRefund->payment);

        return ApiResponse::success($paymentRefund->toApiArray());
    }
}
