<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Shared\ApiResponse;
use App\Shared\Tenancy\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditEventController extends Controller
{
    public function index(Request $request, OrganizationContext $context): JsonResponse
    {
        $this->authorize('audit.view');

        $events = AuditEvent::query()
            ->where('organization_id', $context->current()->organizationId)
            ->when($request->query('entity_type'), fn ($query, string $type) => $query->where('entity_type', $type))
            ->when($request->query('entity_id'), fn ($query, string $id) => $query->where('entity_id', $id))
            ->when($request->query('from'), fn ($query, string $from) => $query->where('created_at', '>=', $from))
            ->when($request->query('to'), fn ($query, string $to) => $query->where('created_at', '<=', $to))
            ->latest('created_at')
            ->paginate(20)
            ->through(fn (AuditEvent $event): array => $event->toApiArray());

        return ApiResponse::paginated($events);
    }
}
