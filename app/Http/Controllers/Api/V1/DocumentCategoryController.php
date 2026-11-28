<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;

class DocumentCategoryController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $labels = [
            'lease' => 'Lease document',
            'tenant' => 'Tenant document',
            'property' => 'Property document',
            'other' => 'Other',
        ];

        $categories = array_map(
            fn (string $category): array => ['value' => $category, 'label' => $labels[$category]],
            Document::CATEGORIES,
        );

        return ApiResponse::success($categories);
    }
}
