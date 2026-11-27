<?php

namespace App\Exceptions;

use App\Enums\ApiErrorCode;
use App\Shared\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InsufficientCreditException extends Exception
{
    public function __construct(string $message = 'You have exceeded your credit limit.')
    {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse
    {
        return ApiResponse::error(
            message: $this->getMessage(),
            errorCode: ApiErrorCode::InsufficientCredit->value,
            statusCode: 402,
        );
    }
}
