<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;

class DocumentCategoryController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $types = (array) config('documents.types', []);

        $categories = [];

        foreach ($types as $value => $type) {
            /** @var array{label: string, visibility: string} $type */
            $categories[] = [
                'value' => $value,
                'label' => $type['label'],
                'visibility' => $type['visibility'],
            ];
        }

        return ApiResponse::success($categories);
    }
}
