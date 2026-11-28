<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\LeaseRenter;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditEventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $membershipIds = LeaseRenter::query()
            ->whereIn('organization_renter_id', $tenant->organizationRenters()->pluck('id'))
            ->pluck('id');

        $events = AuditEvent::query()
            ->where(function ($query) use ($tenant, $membershipIds): void {
                $query->where('actor_type', 'tenant')->where('actor_id', $tenant->id)
                    ->orWhere(fn ($inner) => $inner
                        ->where('entity_type', LeaseRenter::class)
                        ->whereIn('entity_id', $membershipIds));
            })
            ->latest('created_at')
            ->paginate(20)
            ->through(fn (AuditEvent $event): array => $event->toApiArray());

        return ApiResponse::paginated($events);
    }
}
