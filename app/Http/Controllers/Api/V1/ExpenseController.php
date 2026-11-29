<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreExpenseRequest;
use App\Http\Requests\Api\V1\UpdateExpenseRequest;
use App\Models\Expense;
use App\Models\Property;
use App\Models\RenterAuditLog;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Expense::class);

        $expenses = Expense::query()
            ->with('property:id,name')
            ->when($request->query('property_id'), fn ($query, string $id) => $query->where('property_id', $id))
            ->when($request->query('category'), fn ($query, string $category) => $query->where('category', $category))
            ->when($request->query('from'), fn ($query, string $from) => $query->where('spent_at', '>=', $from))
            ->when($request->query('to'), fn ($query, string $to) => $query->where('spent_at', '<=', $to))
            ->orderByDesc('spent_at')
            ->paginate(20)
            ->through(fn (Expense $expense): array => $this->toArray($expense));

        return ApiResponse::paginated($expenses);
    }

    public function show(Expense $expense): JsonResponse
    {
        $this->authorize('view', $expense);

        return ApiResponse::success($this->toArray($expense->load('property:id,name')));
    }

    public function store(StoreExpenseRequest $request, OrganizationContext $context): JsonResponse
    {
        $this->authorize('create', Expense::class);
        $data = $request->validated();
        $this->assertPropertyInActiveOrganization((int) $data['property_id'], $context);

        $expense = Expense::create([...$data, 'organization_id' => $context->current()->organizationId]);
        $this->audit($expense, $request, 'expense.created');

        return ApiResponse::success($this->toArray($expense), 'Expense created.', 201);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense, OrganizationContext $context): JsonResponse
    {
        $this->authorize('update', $expense);
        $data = $request->validated();
        $before = $this->toArray($expense);

        if (isset($data['property_id'])) {
            $this->assertPropertyInActiveOrganization((int) $data['property_id'], $context);
        }

        $expense->update($data);
        $this->audit($expense, $request, 'expense.updated', ['before' => $before]);

        return ApiResponse::success($this->toArray($expense->fresh()), 'Expense updated.');
    }

    public function destroy(Request $request, Expense $expense): JsonResponse
    {
        $this->authorize('delete', $expense);
        $before = $this->toArray($expense);
        $expense->delete();
        $this->audit($expense, $request, 'expense.deleted', ['before' => $before]);

        return ApiResponse::success([], 'Expense deleted.');
    }

    public function uploadReceipt(Request $request, Expense $expense): JsonResponse
    {
        $this->authorize('receipt', $expense);

        $data = $request->validate([
            'file' => $this->uploads->rules('pdf,jpg,jpeg,png', 10240),
        ]);

        $path = $this->uploads->store($data['file'], 'expense-receipts/'.$expense->organization_id);
        $expense->update(['receipt_path' => $path]);
        $this->audit($expense, $request, 'expense.receipt.uploaded', ['path' => $path]);

        return ApiResponse::success(['receipt_path' => $path], 'Receipt uploaded.', 201);
    }

    public function receipt(Request $request, Expense $expense): JsonResponse
    {
        $this->authorize('receipt', $expense);
        abort_unless($expense->receipt_path !== null, 404, 'No receipt has been uploaded.');

        $this->audit($expense, $request, 'expense.receipt.linked');

        $ttl = now()->addMinutes((int) config('renter.documents.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            'url' => URL::temporarySignedRoute('expenses.receipt.serve', $ttl, [
                'expense' => $expense->id,
                'user_id' => $request->user('sanctum')->id,
            ]),
        ]);
    }

    public function serveReceipt(Request $request, Expense $expense): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $user = User::withoutGlobalScopes()->find($request->query('user_id'));
        abort_unless($user !== null, 404);
        abort_unless(
            $user->memberships()->active()->where('organization_id', $expense->organization_id)->exists()
                && $user->hasPermissionTo('expenses.view', 'web'),
            404,
        );

        abort_unless($this->uploads->exists($expense->receipt_path), 404);

        return $this->uploads->download($expense->receipt_path, 'receipt-'.$expense->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Expense $expense): array
    {
        return [
            'id' => $expense->id,
            'property_id' => $expense->property_id,
            'property_name' => $expense->property?->name,
            'category' => $expense->category,
            'amount' => $expense->amount,
            'spent_at' => $expense->spent_at?->toDateString(),
            'vendor' => $expense->vendor,
            'note' => $expense->note,
            'has_receipt' => $expense->receipt_path !== null,
        ];
    }

    private function assertPropertyInActiveOrganization(int $propertyId, OrganizationContext $context): void
    {
        $property = Property::withoutGlobalScopes()->findOrFail($propertyId);
        abort_unless((int) $property->organization_id === (int) $context->current()->organizationId, 404);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function audit(Expense $expense, Request $request, string $eventType, array $meta = []): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'user',
            'actor_id' => $request->user('sanctum')?->id,
            'organization_id' => $expense->organization_id,
            'meta' => [...$meta, 'expense_id' => $expense->id],
            'created_at' => now(),
        ]);
    }
}
