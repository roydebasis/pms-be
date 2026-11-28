<?php

namespace App\Modules\Reporting;

use App\Enums\PaymentStatus;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Builder;

/**
 * Read-only aggregates. Every query is explicitly organization-scoped; client
 * filters can only narrow the result, never widen it.
 */
final class ReportService
{
    /**
     * @return array{columns: list<string>, rows: list<array<string, string>>, totals: array<string, string>}
     */
    public function monthlyIncome(int $organizationId, ?string $from, ?string $to, ?int $propertyId): array
    {
        $income = [];

        foreach ($this->payments($organizationId, $from, $to, $propertyId)->get() as $payment) {
            $period = $payment->created_at->format('Y-m');
            $income[$period] = ($income[$period] ?? 0.0) + (float) $payment->amount;
        }

        ksort($income);

        $rows = [];
        foreach ($income as $period => $amount) {
            $rows[] = ['period' => $period, 'income' => $this->money($amount)];
        }

        return [
            'columns' => ['period', 'income'],
            'rows' => $rows,
            'totals' => ['income' => $this->money(array_sum($income))],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<array<string, string>>, totals: array<string, string>}
     */
    public function propertyIncome(int $organizationId, ?string $from, ?string $to, ?int $propertyId): array
    {
        $income = [];
        $names = [];

        foreach ($this->payments($organizationId, $from, $to, $propertyId)->with('lease.unit.property')->get() as $payment) {
            $property = $payment->lease?->unit?->property;

            if ($property === null || (int) $property->organization_id !== $organizationId) {
                continue;
            }

            $key = (int) $property->id;
            $names[$key] = (string) $property->name;
            $income[$key] = ($income[$key] ?? 0.0) + (float) $payment->amount;
        }

        ksort($income);

        $rows = [];
        foreach ($income as $id => $amount) {
            $rows[] = [
                'property_id' => (string) $id,
                'property_name' => $names[$id],
                'income' => $this->money($amount),
            ];
        }

        return [
            'columns' => ['property_id', 'property_name', 'income'],
            'rows' => $rows,
            'totals' => ['income' => $this->money(array_sum($income))],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<array<string, string>>, totals: array<string, string>}
     */
    public function incomeVsExpense(int $organizationId, ?string $from, ?string $to, ?int $propertyId): array
    {
        $income = [];
        $expenses = [];

        foreach ($this->payments($organizationId, $from, $to, $propertyId)->get() as $payment) {
            $period = $payment->created_at->format('Y-m');
            $income[$period] = ($income[$period] ?? 0.0) + (float) $payment->amount;
        }

        foreach ($this->expenses($organizationId, $from, $to, $propertyId)->get() as $expense) {
            $period = $expense->spent_at->format('Y-m');
            $expenses[$period] = ($expenses[$period] ?? 0.0) + (float) $expense->amount;
        }

        $periods = array_unique([...array_keys($income), ...array_keys($expenses)]);
        sort($periods);

        $rows = [];
        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach ($periods as $period) {
            $periodIncome = $income[$period] ?? 0.0;
            $periodExpense = $expenses[$period] ?? 0.0;
            $totalIncome += $periodIncome;
            $totalExpense += $periodExpense;

            $rows[] = [
                'period' => $period,
                'income' => $this->money($periodIncome),
                'expense' => $this->money($periodExpense),
                'net' => $this->money($periodIncome - $periodExpense),
            ];
        }

        return [
            'columns' => ['period', 'income', 'expense', 'net'],
            'rows' => $rows,
            'totals' => [
                'income' => $this->money($totalIncome),
                'expense' => $this->money($totalExpense),
                'net' => $this->money($totalIncome - $totalExpense),
            ],
        ];
    }

    /**
     * @return Builder<Payment>
     */
    private function payments(int $organizationId, ?string $from, ?string $to, ?int $propertyId): Builder
    {
        $query = Payment::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('status', PaymentStatus::SUCCEEDED->value);

        if ($from !== null) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to !== null) {
            $query->whereDate('created_at', '<=', $to);
        }

        if ($propertyId !== null) {
            $unitIds = Unit::withoutGlobalScopes()->where('property_id', $propertyId)->pluck('id');
            $leaseIds = Lease::withoutGlobalScopes()->whereIn('unit_id', $unitIds)->pluck('id');
            $query->whereIn('lease_id', $leaseIds);
        }

        return $query;
    }

    /**
     * @return Builder<Expense>
     */
    private function expenses(int $organizationId, ?string $from, ?string $to, ?int $propertyId): Builder
    {
        $query = Expense::withoutGlobalScopes()->where('organization_id', $organizationId);

        if ($from !== null) {
            $query->where('spent_at', '>=', $from);
        }

        if ($to !== null) {
            $query->where('spent_at', '<=', $to);
        }

        if ($propertyId !== null) {
            $query->where('property_id', $propertyId);
        }

        return $query;
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
