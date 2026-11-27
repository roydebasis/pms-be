<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $invitation = RenterInvitation::findPendingByToken($data['token']);

        if ($invitation === null) {
            return ApiResponse::error('This invitation is no longer available.', 'INVITATION_INVALID', 404);
        }

        if (Tenant::whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->exists()) {
            throw ValidationException::withMessages(['email' => 'An account already exists; please sign in instead.']);
        }

        $tenant = Tenant::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'renter.auth.verify',
            now()->addMinutes(60),
            ['tenant' => $tenant->id],
        );

        RenterAuditLog::create([
            'event_type' => 'tenant.registered',
            'actor_type' => 'tenant',
            'actor_id' => $tenant->id,
            'meta' => ['invitation_id' => $invitation->id],
            'created_at' => now(),
        ]);

        return ApiResponse::success([
            'tenant' => ['id' => $tenant->id, 'email' => $tenant->email],
            'token' => $tenant->createToken('renter')->plainTextToken,
            'token_type' => 'Bearer',
            'verification_url' => $verificationUrl,
        ], 'Renter account created. Verify your email before accepting invitations.', 201);
    }

    public function verify(Request $request, Tenant $tenant): JsonResponse
    {
        $tenant->forceFill(['email_verified_at' => now()])->save();

        RenterAuditLog::create([
            'event_type' => 'tenant.email_verified',
            'actor_type' => 'tenant',
            'actor_id' => $tenant->id,
            'tenant_id' => $tenant->id,
            'created_at' => now(),
        ]);

        return ApiResponse::success(['email_verified_at' => $tenant->email_verified_at?->toISOString()], 'Email verified.');
    }
}
