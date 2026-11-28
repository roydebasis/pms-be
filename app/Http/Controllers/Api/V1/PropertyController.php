<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePropertyRequest;
use App\Http\Requests\Api\V1\UpdatePropertyRequest;
use App\Http\Resources\Api\V1\PropertyResource;
use App\Models\Property;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Property::class);

        $properties = Property::query()
            ->with('units')
            ->when($request->query('type'), fn ($query, string $type) => $query->where('type', $type))
            ->latest()
            ->paginate(20)
            ->through(fn (Property $property): PropertyResource => new PropertyResource($property));

        return ApiResponse::paginated($properties);
    }

    public function store(StorePropertyRequest $request): JsonResponse
    {
        $this->authorize('create', Property::class);

        $property = Property::create($request->validated());

        return ApiResponse::success(new PropertyResource($property), 'Property created.', 201);
    }

    public function show(Property $property): JsonResponse
    {
        $this->authorize('view', $property);

        return ApiResponse::success(new PropertyResource($property->load('units')));
    }

    public function update(UpdatePropertyRequest $request, Property $property): JsonResponse
    {
        $this->authorize('update', $property);

        $property->update($request->validated());

        return ApiResponse::success(new PropertyResource($property->fresh()), 'Property updated.');
    }

    public function destroy(Property $property): JsonResponse
    {
        $this->authorize('delete', $property);

        $property->delete();

        return ApiResponse::success([], 'Property deleted.');
    }
}
