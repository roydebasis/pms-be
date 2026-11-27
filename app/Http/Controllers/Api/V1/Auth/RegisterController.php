<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\LandlordRegisterAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, LandlordRegisterAction $landlordRegisterAction): JsonResponse
    {
        $data = $landlordRegisterAction->execute($request->validated());

        return ApiResponse::success(
            data: [
                'user' => [
                    'id' => $data['user']->id,
                    'email' => $data['user']->email,
                ],
                'organizations' => $data['organizations'],
                'active_organization_id' => $data['active_organization_id'],
                'token' => $data['token'],
                'token_type' => 'Bearer',
            ],
            message: 'Registration successful',
            statusCode: 201,
        );
    }
}
