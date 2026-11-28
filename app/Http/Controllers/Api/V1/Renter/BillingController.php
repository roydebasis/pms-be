<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Http\Resources\Api\V1\RentChargeResource;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\RentCharge;
use App\Models\Tenant;
use App\Modules\Localization\Money;
use App\Shared\ApiResponse;
use App\Shared\Authorization\LeaseVisibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class BillingController extends Controller
{
    public function payments(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $leaseIds = $this->leaseIds($tenant);

        $payments = Payment::whereIn('lease_id', $leaseIds)
            ->latest()
            ->paginate(20)
            ->through(fn (Payment $payment): PaymentResource => new PaymentResource($payment));

        return ApiResponse::paginated($payments);
    }

    public function ledger(Request $request, Lease $lease): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless(LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->where('id', $lease->id)->exists(), 404);

        $currency = app(Money::class)->currencyFor($lease->organization_id);
        $charges = RentCharge::where('lease_id', $lease->id)
            ->where('currency', $currency)
            ->orderBy('due_date')
            ->get();
        $balanceDue = $charges->sum(fn (RentCharge $charge) => max(0, (float) $charge->amount_due - (float) $charge->amount_paid));

        return ApiResponse::success([
            'currency' => $currency,
            'balance_due' => number_format($balanceDue, 2, '.', ''),
            'charges' => RentChargeResource::collection($charges),
        ]);
    }

    /**
     * @return Collection<int, int>
     */
    private function leaseIds(Tenant $tenant): Collection
    {
        return LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->pluck('id');
    }
}
