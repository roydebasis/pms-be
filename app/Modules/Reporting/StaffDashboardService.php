<?php

namespace App\Modules\Reporting;

use App\Enums\PaymentStatus;
use App\Models\AuditEvent;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\RentIncrementProposal;
use App\Models\Unit;
use App\Models\User;
use App\Modules\Localization\Money;
use Illuminate\Support\Carbon;

/**
 * Read-only staff dashboard projection. Every query is explicitly scoped to
 * the active organization; client input cannot widen that boundary (AD-15).
 */
final class StaffDashboardService
{
    private const SECTION_LIMIT = 5;

    public function __construct(private readonly Money $money) {}

    /**
     * @return array<string, mixed>
     */
    public function summarize(int $organizationId, User $user): array
    {
        $organization = Organization::findOrFail($organizationId);
        $from = now()->startOfMonth();
        $to = now()->endOfMonth();

        $propertyCount = Property::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->count();

        $unitQuery = Unit::withoutGlobalScopes()->where('organization_id', $organizationId);
        $totalUnits = (clone $unitQuery)->count();
        $occupiedUnits = (clone $unitQuery)->where('status', 'occupied')->count();

        $activeLeases = Lease::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('status', 'active')
            ->count();

        $collected = (float) (Payment::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('status', PaymentStatus::SUCCEEDED->value)
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount'));

        // amount_due + vat + late fee - paid, floored at zero, in one portable query.
        $balanceExpression = 'amount_due + COALESCE(vat_amount, 0) + COALESCE(late_fee_applied, 0) - amount_paid';
        $outstanding = (float) (RentCharge::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('status', '!=', 'paid')
            ->selectRaw("SUM(CASE WHEN {$balanceExpression} > 0 THEN {$balanceExpression} ELSE 0 END) as total")
            ->value('total') ?? 0);

        $overdueCharges = RentCharge::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('status', '!=', 'paid')
            ->where('due_date', '<', now()->toDateString())
            ->count();

        return [
            'currency' => $this->money->currencyFor($organization),
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'kpis' => [
                'total_properties' => $propertyCount,
                'total_units' => $totalUnits,
                'occupied_units' => $occupiedUnits,
                'occupancy_rate' => $totalUnits > 0 ? round($occupiedUnits / $totalUnits * 100, 1) : 0.0,
                'active_leases' => $activeLeases,
                'rent_collected_this_month' => $this->money->format($collected),
                'outstanding_dues' => $this->money->format($outstanding),
                'overdue_charges' => $overdueCharges,
            ],
            'rent_approval_queue' => $user->hasPermissionTo('rent_increment_proposals.review', 'web')
                ? $this->approvalQueue($organizationId)
                : null,
            'recent_payments' => $user->hasPermissionTo('payments.view', 'web')
                ? $this->recentPayments($organizationId)
                : null,
            'activity_feed' => $user->hasPermissionTo('audit.view', 'web')
                ? $this->activityFeed($organizationId)
                : null,
            'maintenance_watchlist' => $user->hasPermissionTo('maintenance_requests.view', 'web')
                ? $this->maintenanceWatchlist($organizationId)
                : null,
        ];
    }

    /**
     * @return array{count: int, items: list<array<string, mixed>>}
     */
    private function approvalQueue(int $organizationId): array
    {
        $query = RentIncrementProposal::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('status', 'pending');

        return [
            'count' => (clone $query)->count(),
            'items' => $query->latest()->orderBy('id', 'desc')->limit(self::SECTION_LIMIT)->get([
                'id', 'lease_id', 'proposed_rent', 'created_at',
            ])->map(fn (RentIncrementProposal $proposal): array => [
                'id' => $proposal->id,
                'lease_id' => $proposal->lease_id,
                'proposed_rent' => (string) $proposal->proposed_rent,
                'created_at' => $this->timestamp($proposal->created_at),
            ])->all(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentPayments(int $organizationId): array
    {
        return Payment::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('status', PaymentStatus::SUCCEEDED->value)
            ->latest()
            ->orderBy('id', 'desc')
            ->limit(self::SECTION_LIMIT)
            ->get(['id', 'amount', 'method', 'created_at'])
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'amount' => $this->money->format((float) $payment->amount),
                'method' => $payment->method,
                'paid_at' => $this->timestamp($payment->created_at),
            ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function activityFeed(int $organizationId): array
    {
        return AuditEvent::where('organization_id', $organizationId)
            ->latest('created_at')
            ->orderBy('id', 'desc')
            ->limit(self::SECTION_LIMIT)
            ->get(['action', 'created_at'])
            ->map(fn (AuditEvent $event): array => [
                'event_type' => $event->action,
                'created_at' => $this->timestamp($event->created_at),
            ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function maintenanceWatchlist(int $organizationId): array
    {
        return MaintenanceRequest::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereIn('status', ['open', 'in_progress', 'on_hold'])
            ->orderBy('sla_due_at')
            ->orderBy('id')
            ->limit(self::SECTION_LIMIT)
            ->get(['id', 'title', 'status', 'sla_due_at'])
            ->map(fn (MaintenanceRequest $request): array => [
                'id' => $request->id,
                'title' => $request->title,
                'status' => $request->status,
                'sla_due_at' => $this->timestamp($request->sla_due_at),
            ])->all();
    }

    private function timestamp(?Carbon $timestamp): ?string
    {
        return $timestamp?->toISOString();
    }
}
