<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\AllocatePaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePaymentRequest;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Lease;
use App\Models\Payment;
use App\Modules\Localization\Money;
use App\Shared\ApiResponse;
use App\Shared\Contracts\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Payment::class);

        $payments = Payment::query()
            ->when($request->query('lease_id'), fn ($q, string $id) => $q->where('lease_id', $id))
            ->when($request->query('status'), fn ($q, string $status) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->through(fn (Payment $payment): PaymentResource => new PaymentResource($payment));

        return ApiResponse::paginated($payments);
    }

    public function createIntent(Request $request, PaymentGateway $gateway): JsonResponse
    {
        $this->authorize('create', Payment::class);

        $data = $request->validate([
            'lease_id' => ['required', 'exists:leases,id'],
            'rent_charge_id' => ['nullable', 'exists:rent_charges,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'paid_by_user_id' => ['required_without:paid_by_tenant_id', 'exists:users,id'],
            'paid_by_tenant_id' => ['required_without:paid_by_user_id', 'exists:tenants,id'],
        ]);

        $organizationId = Lease::findOrFail($data['lease_id'])->organization_id;
        $currency = $data['currency'] ?? app(Money::class)->currencyFor($organizationId);
        $intent = $gateway->createIntent((int) round($data['amount'] * 100), $currency, [
            'lease_id' => $data['lease_id'],
            'rent_charge_id' => $data['rent_charge_id'] ?? '',
            'paid_by_user_id' => $data['paid_by_user_id'] ?? '',
            'paid_by_tenant_id' => $data['paid_by_tenant_id'] ?? '',
        ]);

        return ApiResponse::success([
            'payment_intent_id' => $intent['id'],
            'client_secret' => $intent['client_secret'],
        ], 'Payment intent created.');
    }

    public function store(StorePaymentRequest $request, AllocatePaymentAction $action): JsonResponse
    {
        $this->authorize('create', Payment::class);

        $data = $request->validated();
        $data['organization_id'] = Lease::findOrFail($data['lease_id'])->organization_id;
        $data['currency'] ??= app(Money::class)->currencyFor($data['organization_id']);
        $reference = $data['reference'] ?? null;
        unset($data['reference']);

        if ($reference !== null) {
            $data['meta'] = array_merge((array) ($data['meta'] ?? []), ['reference' => $reference]);
        }

        $payment = $action->execute($data);

        return ApiResponse::success(new PaymentResource($payment), 'Payment recorded.', 201);
    }
}
