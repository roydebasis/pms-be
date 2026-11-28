<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Reporting\ReportService;
use App\Modules\Reporting\XlsxWriter;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const TYPES = ['monthly-income', 'property-income', 'income-vs-expense'];

    public function __construct(private readonly ReportService $reports) {}

    public function monthlyIncome(Request $request, OrganizationContext $context): JsonResponse
    {
        $this->authorize('reports.view');

        return ApiResponse::success($this->build('monthly-income', $request, $context));
    }

    public function propertyIncome(Request $request, OrganizationContext $context): JsonResponse
    {
        $this->authorize('reports.view');

        return ApiResponse::success($this->build('property-income', $request, $context));
    }

    public function incomeVsExpense(Request $request, OrganizationContext $context): JsonResponse
    {
        $this->authorize('reports.view');

        return ApiResponse::success($this->build('income-vs-expense', $request, $context));
    }

    public function export(Request $request, OrganizationContext $context): StreamedResponse|Response
    {
        $this->authorize('reports.export');

        $data = $request->validate([
            'type' => ['required', 'in:monthly-income,property-income,income-vs-expense'],
            'format' => ['required', 'in:csv,xlsx'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'property_id' => ['nullable', 'integer'],
        ]);

        $report = $this->build($data['type'], $request, $context);

        return $data['format'] === 'csv'
            ? $this->csv($report, $data['type'])
            : $this->xlsx($report, $data['type']);
    }

    /**
     * @return array{type: string, columns: list<string>, rows: list<array<string, string>>, totals: array<string, string>}
     */
    private function build(string $type, Request $request, OrganizationContext $context): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'property_id' => ['nullable', 'integer'],
        ]);

        $organizationId = (int) $context->current()->organizationId;
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $propertyId = isset($filters['property_id']) ? (int) $filters['property_id'] : null;

        $report = match ($type) {
            'monthly-income' => $this->reports->monthlyIncome($organizationId, $from, $to, $propertyId),
            'property-income' => $this->reports->propertyIncome($organizationId, $from, $to, $propertyId),
            'income-vs-expense' => $this->reports->incomeVsExpense($organizationId, $from, $to, $propertyId),
        };

        return ['type' => $type, ...$report];
    }

    /**
     * @param  array{columns: list<string>, rows: list<array<string, string>>}  $report
     */
    private function csv(array $report, string $type): StreamedResponse
    {
        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $report['columns']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, array_map(fn (string $column): string => (string) ($row[$column] ?? ''), $report['columns']));
            }

            fclose($handle);
        }, $type.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array{columns: list<string>, rows: list<array<string, string>>}  $report
     */
    private function xlsx(array $report, string $type): Response
    {
        $path = tempnam(sys_get_temp_dir(), 'zoniq-report-');
        abort_unless($path !== false, 500, 'Unable to allocate workbook.');

        (new XlsxWriter)->write($path, $report['columns'], $report['rows']);

        return response()->download($path, $type.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
