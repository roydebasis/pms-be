<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRentChargeRequest;
use App\Http\Resources\Api\V1\RentChargeResource;
use App\Jobs\DeliverInvoiceJob;
use App\Models\Lease;
use App\Models\RentCharge;
use App\Shared\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RentChargeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', RentCharge::class);

        $filters = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', Rule::in(['all', 'paid', 'pending', 'overdue'])],
            'resident' => ['sometimes', 'nullable', 'string', 'max:255'],
            'property_id' => ['sometimes', 'nullable', 'integer'],
            'due_from' => ['sometimes', 'nullable', 'date'],
            'due_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:due_from'],
            'amount_min' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'amount_max' => ['sometimes', 'nullable', 'numeric', 'min:0', 'gte:amount_min'],
            'preset' => ['sometimes', 'nullable', Rule::in([
                'all_time', 'this_month', 'last_month', 'this_year',
            ])],
        ]);

        $this->applyPreset($filters);

        $query = RentCharge::query()
            ->with([
                'lease:id,unit_id,status',
                'lease.unit:id,property_id,unit_number',
                'lease.unit.property:id,name',
                'lease.tenants:id,name,email,phone',
                'lease.renters.profile:id,name,email,phone',
                'payments' => function ($query): void {
                    $query->select('id', 'rent_charge_id', 'amount', 'currency', 'status', 'created_at')
                        ->orderByDesc('created_at')
                        ->orderByDesc('id');
                },
            ]);

        $status = $filters['status'] ?? 'all';

        if ($status !== 'all') {
            $this->applyStatus($query, $status);
        }

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $this->applySearch($query, $search);
        }

        $resident = trim((string) ($filters['resident'] ?? ''));

        if ($resident !== '') {
            $this->applyResidentFilter($query, $resident);
        }

        if (($filters['property_id'] ?? null) !== null) {
            $query->whereHas('lease.unit', function (Builder $unitQuery) use ($filters): void {
                $unitQuery->where('property_id', $filters['property_id']);
            });
        }

        if (($filters['due_from'] ?? null) !== null) {
            $query->whereDate('due_date', '>=', $filters['due_from']);
        }

        if (($filters['due_to'] ?? null) !== null) {
            $query->whereDate('due_date', '<=', $filters['due_to']);
        }

        if (($filters['amount_min'] ?? null) !== null) {
            $query->where('amount_due', '>=', $filters['amount_min']);
        }

        if (($filters['amount_max'] ?? null) !== null) {
            $query->where('amount_due', '<=', $filters['amount_max']);
        }

        $charges = $query
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (RentCharge $charge): RentChargeResource => new RentChargeResource($charge));

        return ApiResponse::paginated($charges);
    }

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

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyPreset(array &$filters): void
    {
        if (($filters['preset'] ?? null) === null) {
            return;
        }

        [$from, $to] = match ($filters['preset']) {
            'this_month' => [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ],
            'last_month' => [
                now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                now()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            'this_year' => [
                now()->startOfYear()->toDateString(),
                now()->endOfYear()->toDateString(),
            ],
            default => [null, null],
        };

        $filters['due_from'] ??= $from;
        $filters['due_to'] ??= $to;
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    private function applyStatus(Builder $query, string $status): void
    {
        match ($status) {
            'paid' => $query->where('status', 'paid'),
            'overdue' => $query
                ->where('status', '!=', 'paid')
                ->whereDate('due_date', '<', now()->toDateString()),
            'pending' => $query
                ->whereIn('status', ['pending', 'partial'])
                ->whereDate('due_date', '>=', now()->toDateString()),
            default => null,
        };
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $like = '%'.$search.'%';
        $invoiceId = $this->invoiceIdFromSearch($search);

        $query->where(function (Builder $query) use ($like, $invoiceId): void {
            $query
                ->whereHas('lease.tenants', function (Builder $tenantQuery) use ($like): void {
                    $this->applyResidentText($tenantQuery, $like);
                })
                ->orWhereHas('lease.renters.profile', function (Builder $profileQuery) use ($like): void {
                    $this->applyResidentText($profileQuery, $like);
                })
                ->orWhereHas('lease.unit', function (Builder $unitQuery) use ($like): void {
                    $unitQuery->where('unit_number', 'like', $like);
                })
                ->orWhereHas('lease.unit.property', function (Builder $propertyQuery) use ($like): void {
                    $propertyQuery->where('name', 'like', $like);
                });

            if ($invoiceId !== null) {
                $query->orWhere('rent_charges.id', $invoiceId);
            }
        });
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    private function applyResidentFilter(Builder $query, string $resident): void
    {
        $like = '%'.$resident.'%';

        $query->where(function (Builder $query) use ($like): void {
            $query
                ->whereHas('lease.tenants', function (Builder $tenantQuery) use ($like): void {
                    $this->applyResidentText($tenantQuery, $like);
                })
                ->orWhereHas('lease.renters.profile', function (Builder $profileQuery) use ($like): void {
                    $this->applyResidentText($profileQuery, $like);
                });
        });
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function applyResidentText(Builder $query, string $like): void
    {
        $query
            ->where('name', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orWhere('phone', 'like', $like);
    }

    private function invoiceIdFromSearch(string $search): ?int
    {
        if (preg_match('/^#?CHG-?0*(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return ctype_digit($search) ? (int) $search : null;
    }
}
