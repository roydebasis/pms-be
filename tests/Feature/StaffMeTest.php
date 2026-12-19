<?php

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\PlatformAdmin;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('returns staff identity and active-organization-scoped access data', function () {
    $user = User::factory()->create([
        'name' => 'Staff Member',
        'email' => 'staff-me@example.test',
        'phone' => '+8801700000099',
    ]);
    $first = Organization::factory()->create(['name' => 'First Org']);
    $second = Organization::factory()->create(['name' => 'Second Org']);
    $inactive = Organization::factory()->create(['name' => 'Inactive Org']);

    OrganizationMembership::factory()->for($user)->for($first, 'organization')->create();
    OrganizationMembership::factory()->for($user)->for($second, 'organization')->create();
    OrganizationMembership::factory()->for($user)->for($inactive, 'organization')->inactive()->create();

    $firstRole = Role::where('organization_id', $first->id)->where('name', 'org_admin')->firstOrFail();
    $secondRole = Role::where('organization_id', $second->id)->where('name', 'manager')->firstOrFail();
    $user->assignRole($firstRole);
    $user->assignRole($secondRole);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk();

    expect($login->json('data.active_organization_id'))->toBe($first->id);

    $token = $login->json('data.token');

    $this->withToken($token)
        ->postJson("/api/v1/organizations/{$second->id}/activate")
        ->assertOk();

    $response = $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'Staff Member')
        ->assertJsonPath('data.email', 'staff-me@example.test')
        ->assertJsonPath('data.phone', '+8801700000099')
        ->assertJsonPath('data.active_organization_id', $second->id);

    expect($response->json('data.organizations'))->toHaveCount(2)
        ->and(array_column($response->json('data.organizations'), 'id'))
        ->toBe([$first->id, $second->id])
        ->and($response->json('data.roles'))
        ->toBe([['id' => $secondRole->id, 'name' => 'manager']])
        ->and($response->json('data.permissions'))
        ->toContain('rent_increment_proposals.review')
        ->not->toContain('users.delete');
});

it('returns 401 when no staff token is provided', function () {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'UNAUTHENTICATED');
});

it('rejects platform and renter tokens', function () {
    $platformAdmin = PlatformAdmin::factory()->create();
    $platformToken = $platformAdmin->createToken('test')->plainTextToken;

    $tenant = Tenant::create([
        'name' => 'Me Endpoint Renter',
        'email' => fake()->unique()->safeEmail(),
        'password' => 'password',
        'email_verified_at' => now(),
    ]);
    $renterToken = $tenant->createToken('test')->plainTextToken;

    $this->withToken($platformToken)->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'UNAUTHENTICATED');

    $this->app['auth']->forgetGuards();

    $this->withToken($renterToken)->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'UNAUTHENTICATED');
});
