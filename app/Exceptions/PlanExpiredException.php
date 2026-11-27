<?php

namespace App\Exceptions;

use App\Enums\ApiErrorCode;
use App\Shared\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanExpiredException extends Exception
{
    public function __construct(string $message = 'Your plan has expired.')
    {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse
    {
        return ApiResponse::error(
            message: $this->getMessage(),
            errorCode: ApiErrorCode::PlanExpired->value,
            statusCode: 402,
        );
    }
}
