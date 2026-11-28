<?php

namespace App\Http\Controllers\Api\V1\Webhook;

use App\Http\Controllers\Controller;
use App\Modules\Billing\SslCommerzPaymentService;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Public SSLCommerz callbacks. No auth guard: IPN is authenticated by calling
 * SSLCommerz's Order Validation API, never by trusting the incoming payload.
 */
class SslCommerzWebhookController extends Controller
{
    public function ipn(Request $request, SslCommerzPaymentService $service): JsonResponse
    {
        try {
            $session = $service->handleIpn($request->all());

            return ApiResponse::success(['received' => true, 'status' => $session->status]);
        } catch (ValidationException) {
            // Do not leak record existence to an untrusted caller.
            return ApiResponse::success(['received' => false, 'status' => 'ignored']);
        }
    }

    public function success(Request $request, SslCommerzPaymentService $service): JsonResponse
    {
        return $this->redirect($request, $service, 'VALID');
    }

    public function fail(Request $request, SslCommerzPaymentService $service): JsonResponse
    {
        return $this->redirect($request, $service, 'FAILED');
    }

    public function cancel(Request $request, SslCommerzPaymentService $service): JsonResponse
    {
        return $this->redirect($request, $service, 'CANCELLED');
    }

    private function redirect(
        Request $request,
        SslCommerzPaymentService $service,
        string $status,
    ): JsonResponse {
        $service->handleRedirect($status, (string) $request->input('tran_id', ''));

        // Browser redirects are advisory; the frontend should read final state
        // from the session endpoint or wait for IPN.
        return ApiResponse::success(['received' => true, 'status' => $status]);
    }
}
