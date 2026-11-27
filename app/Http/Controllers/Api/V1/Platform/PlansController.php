<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Platform\StorePlanRequest;
use App\Http\Requests\Api\V1\Platform\UpdatePlanRequest;
use App\Models\Plan;
use App\Modules\Platform\ReadModels\PlanMetadata;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;

class PlansController extends Controller
{
    public function index(): JsonResponse
    {
        $plans = Plan::query()->orderBy('id')
            ->get()
            ->map(fn (Plan $plan): array => PlanMetadata::fromPlan($plan)->toArray())
            ->all();

        return ApiResponse::success($plans);
    }

    public function show(Plan $plan): JsonResponse
    {
        return ApiResponse::success(PlanMetadata::fromPlan($plan)->toArray());
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = Plan::create($request->validated());

        return ApiResponse::success(PlanMetadata::fromPlan($plan)->toArray(), 'Plan created.', 201);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): JsonResponse
    {
        $plan->update($request->validated());

        return ApiResponse::success(PlanMetadata::fromPlan($plan->fresh()), 'Plan updated.');
    }

    public function destroy(Plan $plan): JsonResponse
    {
        $plan->delete();

        return ApiResponse::success([], 'Plan deleted.');
    }
}
