<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MaintenanceCommentResource;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceRequestComment;
use App\Models\Unit;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaintenanceRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MaintenanceRequest::class);

        $requests = MaintenanceRequest::query()
            ->when($request->query('status'), fn ($q, string $status) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->through(fn (MaintenanceRequest $request): array => [
                'id' => $request->id, 'unit_id' => $request->unit_id, 'title' => $request->title,
                'category' => $request->category, 'priority' => $request->priority,
                'status' => $request->status, 'sla_due_at' => $request->sla_due_at?->toISOString(),
            ]);

        return ApiResponse::paginated($requests);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', MaintenanceRequest::class);

        $data = $request->validate([
            'unit_id' => ['required', 'exists:units,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'in:plumbing,electrical,hvac,appliance,structural,pest,other'],
            'priority' => ['required', 'in:low,medium,high,emergency'],
        ]);

        $unit = Unit::findOrFail($data['unit_id']);
        $maintenance = MaintenanceRequest::create([
            ...$data,
            'organization_id' => $unit->organization_id,
            'reported_by_user_id' => $request->user('sanctum')->id,
            'sla_due_at' => now()->addHours(MaintenanceRequest::SLA_HOURS[$data['priority']]),
        ]);

        return ApiResponse::success(['id' => $maintenance->id, 'title' => $maintenance->title], 'Request created.', 201);
    }

    public function show(MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        $this->authorize('view', $maintenanceRequest);

        return ApiResponse::success([
            'id' => $maintenanceRequest->id, 'title' => $maintenanceRequest->title,
            'description' => $maintenanceRequest->description, 'status' => $maintenanceRequest->status,
            'comments' => $maintenanceRequest->comments()->with('user:id,name')->get()->map(fn ($c): array => [
                'id' => $c->id, 'body' => $c->body, 'author' => $c->user?->name ?? 'Renter',
            ])->all(),
        ]);
    }

    public function update(Request $request, MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        $this->authorize('update', $maintenanceRequest);

        $data = $request->validate([
            'status' => ['sometimes', 'in:open,in_progress,on_hold,resolved,closed'],
            'assigned_to_user_id' => ['nullable', 'exists:users,id'],
        ]);

        if (($data['status'] ?? null) === 'resolved') {
            $data['resolved_at'] = now();
        }

        $maintenanceRequest->update($data);

        return ApiResponse::success(['id' => $maintenanceRequest->id, 'status' => $maintenanceRequest->status], 'Request updated.');
    }

    public function comments(Request $request, MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        $this->authorize('view', $maintenanceRequest);

        $comments = $maintenanceRequest->comments()
            ->with(['user:id,name', 'tenant:id,name'])
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (MaintenanceRequestComment $comment): MaintenanceCommentResource => new MaintenanceCommentResource($comment));

        return ApiResponse::paginated($comments);
    }

    public function comment(Request $request, MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        $this->authorize('update', $maintenanceRequest);

        $data = $request->validate(['body' => ['required', 'string']]);
        $comment = $maintenanceRequest->comments()->create([
            'user_id' => $request->user('sanctum')->id,
            'body' => $data['body'],
        ]);

        return ApiResponse::success(['id' => $comment->id, 'body' => $comment->body], 'Comment added.', 201);
    }
}
