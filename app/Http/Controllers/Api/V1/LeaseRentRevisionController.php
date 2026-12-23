<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LeaseRentRevisionResource;
use App\Models\Lease;
use App\Models\LeaseRentRevision;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;

class LeaseRentRevisionController extends Controller
{
    public function index(Lease $lease): JsonResponse
    {
        $this->authorize('view', $lease);

        $ordered = LeaseRentRevision::query()
            ->where('lease_id', $lease->id)
            ->orderBy('effective_from')
            ->orderBy('id')
            ->get();

        $previousById = [];
        $previous = null;

        foreach ($ordered as $revision) {
            $previousById[$revision->id] = $previous;
            $previous = (string) $revision->monthly_rent;
        }

        $revisions = LeaseRentRevision::query()
            ->where('lease_id', $lease->id)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (LeaseRentRevision $revision): LeaseRentRevisionResource => new LeaseRentRevisionResource(
                $revision,
                $previousById[$revision->id] ?? null,
                $lease->rent_increment_mode,
            ));

        return ApiResponse::paginated($revisions);
    }
}
