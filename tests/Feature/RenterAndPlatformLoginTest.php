<?php

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\OrganizationRenter;
use App\Models\PlatformAdmin;
use App\Models\RenterInvitation;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

function loginTenant(bool $verified = true): Tenant
{
    $tenant = Tenant::create([
        'name' => 'Login Tenant',
        'email' => 'login-'.fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
    ]);

    if ($verified) {
        $tenant->forceFill(['email_verified_at' => now()])->save();
    }

    return $tenant;
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('logs a tenant in and issues a working renter token', function () {
    $tenant = loginTenant();

    $response = $this->postJson('/api/v1/renter/auth/login', [
        'email' => mb_strtoupper($tenant->email),
        'password' => 'password',
    ])->assertOk()->assertJsonPath('data.token_type', 'Bearer');

    expect($response->json('data.tenant.id'))->toBe($tenant->id)
        ->and($response->json('data.tenant.email'))->toBe($tenant->email);

    $this->withToken($response->json('data.token'))
        ->getJson('/api/v1/renter/dashboard')->assertOk();
});

it('returns 401 invalid credentials for unknown email or wrong password', function (string $case) {
    $tenant = loginTenant();

    $payload = match ($case) {
        'unknown' => ['email' => 'nobody@example.test', 'password' => 'password'],
        'password' => ['email' => $tenant->email, 'password' => 'wrong-password'],
    };

    $this->postJson('/api/v1/renter/auth/login', $payload)
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'INVALID_CREDENTIALS')
        ->assertJsonPath('message', 'The provided credentials are incorrect.');
})->with(['unknown', 'password']);

it('rejects a malformed renter login payload with 422', function () {
    $this->postJson('/api/v1/renter/auth/login', [])->assertUnprocessable();
});

it('lets an unverified tenant log in but still blocks invitation acceptance', function () {
    $tenant = loginTenant(false);
    $organization = Organization::factory()->create();
    $profile = OrganizationRenter::factory()->for($organization)->create();
    $invitation = RenterInvitation::factory()->for($organization)->create([
        'email' => $tenant->email,
        'email_normalized' => mb_strtolower($tenant->email),
        'organization_renter_id' => $profile->id,
    ]);
    $invitation->forceFill(['invitation_token_hash' => hash('sha256', 'plain-invite-token')])->save();

    $response = $this->postJson('/api/v1/renter/auth/login', [
        'email' => $tenant->email,
        'password' => 'password',
    ])->assertOk();

    expect($response->json('data.tenant.email_verified_at'))->toBeNull();

    $this->withToken($response->json('data.token'))
        ->postJson("/api/v1/renter/invitations/{$invitation->id}/accept", [
            'token' => 'plain-invite-token',
            'consent' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('rotates renter tokens on login', function () {
    $tenant = loginTenant();

    $first = $this->postJson('/api/v1/renter/auth/login', [
        'email' => $tenant->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');

    $second = $this->postJson('/api/v1/renter/auth/login', [
        'email' => $tenant->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');

    expect($second)->not->toBe($first);

    $this->withToken($first)->getJson('/api/v1/renter/dashboard')->assertUnauthorized();
    $this->flushHeaders();
    $this->app['auth']->forgetGuards();
    $this->withToken($second)->getJson('/api/v1/renter/dashboard')->assertOk();
});

it('logs a platform admin in with abilities and a working token', function () {
    $admin = PlatformAdmin::factory()->lead()->create(['password' => Hash::make('password')]);

    $response = $this->postJson('/api/v1/platform/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->assertJsonPath('data.token_type', 'Bearer');

    expect($response->json('data.admin.role'))->toBe('lead')
        ->and($response->json('data.abilities'))->toContain('platform.organizations.view');

    $this->withToken($response->json('data.token'))
        ->getJson('/api/v1/platform/me')->assertOk()->assertJsonPath('data.id', $admin->id);
});

it('returns 401 invalid credentials for wrong password and inactive admins', function (string $case) {
    $admin = PlatformAdmin::factory()->admin()->create(['password' => Hash::make('password')]);

    $payload = match ($case) {
        'unknown' => ['email' => 'nobody@example.test', 'password' => 'password'],
        'password' => ['email' => $admin->email, 'password' => 'wrong-password'],
        'inactive' => ['email' => $admin->email, 'password' => 'password'],
    };

    if ($case === 'inactive') {
        $admin->update(['is_active' => false]);
    }

    $this->postJson('/api/v1/platform/auth/login', $payload)
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'INVALID_CREDENTIALS')
        ->assertJsonPath('message', 'The provided credentials are incorrect.');
})->with(['unknown', 'password', 'inactive']);

it('rejects a malformed platform login payload with 422', function () {
    $this->postJson('/api/v1/platform/auth/login', [])->assertUnprocessable();
});

it('keeps staff, renter and platform tokens on separate surfaces', function () {
    $organization = Organization::factory()->create();
    $staff = User::factory()->create();
    $membership = OrganizationMembership::factory()->for($staff)->for($organization, 'organization')->create();
    $staff->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());
    $issued = $staff->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $renter = loginTenant();
    $renterToken = $renter->createToken('renter')->plainTextToken;
    $admin = PlatformAdmin::factory()->lead()->create();
    $platformToken = $admin->createToken('platform')->plainTextToken;

    $request = function (string $token, string $path) {
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson($path);
    };

    // Positive controls: each token works on its own surface.
    $request($issued->plainTextToken, '/api/v1/dashboard/summary')->assertOk();
    $request($renterToken, '/api/v1/renter/dashboard')->assertOk();
    $request($platformToken, '/api/v1/platform/me')->assertOk();

    // All cross-surface directions are rejected.
    $request($issued->plainTextToken, '/api/v1/renter/dashboard')->assertUnauthorized();
    $request($issued->plainTextToken, '/api/v1/platform/me')->assertUnauthorized();
    $request($renterToken, '/api/v1/dashboard/summary')->assertUnauthorized();
    $request($renterToken, '/api/v1/platform/me')->assertUnauthorized();
    $request($platformToken, '/api/v1/dashboard/summary')->assertUnauthorized();
    $request($platformToken, '/api/v1/renter/dashboard')->assertUnauthorized();
});

it('rotates platform tokens on login', function () {
    $admin = PlatformAdmin::factory()->lead()->create(['password' => Hash::make('password')]);

    $first = $this->postJson('/api/v1/platform/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');

    $second = $this->postJson('/api/v1/platform/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');

    expect($second)->not->toBe($first);

    $this->withToken($first)->getJson('/api/v1/platform/me')->assertUnauthorized();
    $this->flushHeaders();
    $this->app['auth']->forgetGuards();
    $this->withToken($second)->getJson('/api/v1/platform/me')->assertOk();
});

it('uses the configured token expiry on both surfaces', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00'));

    try {
        config()->set('sanctum.expiry_days', 3);
        $tenant = loginTenant();
        $admin = PlatformAdmin::factory()->lead()->create(['password' => Hash::make('password')]);

        $this->postJson('/api/v1/renter/auth/login', [
            'email' => $tenant->email,
            'password' => 'password',
        ])->assertOk();
        $this->postJson('/api/v1/platform/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk();

        $expected = Carbon::parse('2026-12-03 12:00:00')->toISOString();

        expect($tenant->tokens()->first()->expires_at?->toISOString())->toBe($expected)
            ->and($admin->tokens()->first()->expires_at?->toISOString())->toBe($expected);
    } finally {
        Carbon::setTestNow();
    }
});
