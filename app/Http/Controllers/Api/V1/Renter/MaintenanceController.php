<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MaintenanceCommentResource;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceRequestComment;
use App\Models\Tenant;
use App\Models\Unit;
use App\Shared\ApiResponse;
use App\Shared\Authorization\LeaseVisibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $leaseIds = LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->pluck('id');

        $requests = MaintenanceRequest::whereIn('unit_id', Lease::whereIn('id', $leaseIds)->pluck('unit_id'))
            ->latest()
            ->paginate(20)
            ->through(fn (MaintenanceRequest $request): array => [
                'id' => $request->id, 'title' => $request->title,
                'priority' => $request->priority, 'status' => $request->status,
                'sla_due_at' => $request->sla_due_at?->toISOString(),
            ]);

        return ApiResponse::paginated($requests);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $data = $request->validate([
            'unit_id' => ['required', 'exists:units,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'in:plumbing,electrical,hvac,appliance,structural,pest,other'],
            'priority' => ['required', 'in:low,medium,high,emergency'],
        ]);

        $visibleUnitIds = Lease::whereIn('id', LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->pluck('id'))
            ->pluck('unit_id');
        abort_unless($visibleUnitIds->contains((int) $data['unit_id']), 404);

        $unit = Unit::findOrFail($data['unit_id']);
        $maintenance = MaintenanceRequest::create([
            ...$data,
            'organization_id' => $unit->organization_id,
            'reported_by_tenant_id' => $tenant->id,
            'sla_due_at' => now()->addHours(MaintenanceRequest::SLA_HOURS[$data['priority']]),
        ]);

        return ApiResponse::success(['id' => $maintenance->id, 'title' => $maintenance->title], 'Request created.', 201);
    }

    public function comments(Request $request, MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $visibleUnitIds = Lease::whereIn('id', LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->pluck('id'))
            ->pluck('unit_id');
        abort_unless($visibleUnitIds->contains((int) $maintenanceRequest->unit_id), 404);

        $comments = $maintenanceRequest->comments()
            ->with(['user:id,name', 'tenant:id,name'])
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (MaintenanceRequestComment $comment): MaintenanceCommentResource => new MaintenanceCommentResource($comment));

        return ApiResponse::paginated($comments);
    }

    public function comment(Request $request, MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $visibleUnitIds = Lease::whereIn('id', LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->pluck('id'))
            ->pluck('unit_id');
        abort_unless($visibleUnitIds->contains((int) $maintenanceRequest->unit_id), 404);

        $data = $request->validate(['body' => ['required', 'string']]);
        $comment = $maintenanceRequest->comments()->create([
            'tenant_id' => $tenant->id,
            'body' => $data['body'],
        ]);

        return ApiResponse::success(['id' => $comment->id, 'body' => $comment->body], 'Comment added.', 201);
    }
}
