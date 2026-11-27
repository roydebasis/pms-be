<?php

use App\Enums\PlatformAdminRole;
use App\Models\Organization;
use App\Models\PlatformAdmin;
use App\Models\SupportGrant;
use App\Models\User;
use App\Shared\Authorization\PlatformAbilities;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('returns the authenticated platform admin and its abilities', function () {
    $admin = PlatformAdmin::factory()->lead()->create();
    $token = $admin->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->getJson('/api/v1/platform/me')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data.id', $admin->id)
        ->assertJsonPath('data.role', 'lead');

    expect($response->json('data.abilities'))->toContain(PlatformAbilities::ORGANIZATIONS_VIEW)
        ->and($response->json('data.abilities'))->toContain(PlatformAbilities::PLANS_MANAGE);
});

it('returns 401 when a staff token calls a platform endpoint', function () {
    $staff = User::factory()->create();
    $token = $staff->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/platform/me')->assertUnauthorized();
});

it('returns 401 when a platform token calls a staff endpoint', function () {
    $admin = PlatformAdmin::factory()->admin()->create();
    $token = $admin->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/properties')->assertUnauthorized();
});

it('enforces explicit abilities through the platform middleware', function (PlatformAdminRole $role, int $status) {
    Route::middleware(['api', 'auth:platform', 'platform.ability:'.PlatformAbilities::PLANS_MANAGE])
        ->get('/__test/platform-plans', fn () => response()->json(['ok' => true]));

    $admin = PlatformAdmin::factory()->create(['role' => $role]);
    $token = $admin->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/__test/platform-plans')->assertStatus($status);
})->with([
    [PlatformAdminRole::ADMIN, 200],
    [PlatformAdminRole::LEAD, 200],
    [PlatformAdminRole::AGENT, 403],
]);

it('limits agent organization visibility to active support grants', function () {
    $agent = PlatformAdmin::factory()->create(['role' => PlatformAdminRole::AGENT]);
    $organization = Organization::factory()->create();

    expect($agent->canViewOrganization($organization->id))->toBeFalse();

    SupportGrant::factory()->for($agent, 'platformAdmin')->for($organization)->create();

    expect($agent->fresh()->canViewOrganization($organization->id))->toBeTrue();

    SupportGrant::factory()->for($agent, 'platformAdmin')->for($organization)->expired()->create();
    SupportGrant::factory()->for($agent, 'platformAdmin')->for($organization)->revoked()->create();

    expect($agent->fresh()->canViewOrganization($organization->id))->toBeTrue()
        ->and(SupportGrant::query()->active()->count())->toBe(1);
});

it('denies platform abilities to staff users and inactive admins', function () {
    $staff = User::factory()->create();
    $inactive = PlatformAdmin::factory()->admin()->inactive()->create();

    expect(Gate::forUser($staff)->allows(PlatformAbilities::ORGANIZATIONS_VIEW))->toBeFalse()
        ->and(Gate::forUser($inactive)->allows(PlatformAbilities::ORGANIZATIONS_VIEW))->toBeFalse();
});

it('removed the legacy platform flag from users', function () {
    expect(Schema::hasColumn('users', 'is_platform_admin'))->toBeFalse();
});
