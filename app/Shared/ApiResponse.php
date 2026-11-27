<?php

namespace App\Shared;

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
}
