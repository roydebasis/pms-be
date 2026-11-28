<?php

namespace App\Shared;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function error(
        string $message,
        string $errorCode,
        int $statusCode = 400,
        array $errors = []
    ): JsonResponse {
        return response()->json([
            'status' => 'error',
            'error_code' => $errorCode,
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);
    }

    public static function success(
        mixed $data = [],
        string $message = 'Success',
        int $statusCode = 200
    ): JsonResponse {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    /**
     * List endpoints use one envelope: `data` is always the item array, with
     * pagination state in top-level `meta` and `links`.
     *
     * @template T
     *
     * @param  LengthAwarePaginator<T>  $paginator
     */
    public static function paginated(
        LengthAwarePaginator $paginator,
        string $message = 'Success'
    ): JsonResponse {
        /** @var list<T> $items */
        $items = $paginator->items();

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }
}
