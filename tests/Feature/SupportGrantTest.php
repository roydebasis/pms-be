<?php

use App\Models\Organization;
use App\Models\PlatformAdmin;
use App\Models\RenterAuditLog;
use App\Models\SupportGrant;
use Database\Seeders\PermissionSeeder;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('lets a platform admin create a grant and an agent see only the granted organization', function () {
    $admin = PlatformAdmin::factory()->admin()->create();
    $agent = PlatformAdmin::factory()->create();
    $granted = Organization::factory()->create(['name' => 'Granted']);
    $other = Organization::factory()->create(['name' => 'Other']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/platform/support-grants', [
            'platform_admin_id' => $agent->id,
            'organization_id' => $granted->id,
            'expires_at' => now()->addDay()->toISOString(),
            'reason' => 'Ticket 123',
        ])->assertCreated()->assertJsonPath('data.is_active', true);

    $this->app['auth']->forgetGuards();
    $agentToken = $agent->createToken('test')->plainTextToken;
    $this->withToken($agentToken)->getJson('/api/v1/platform/organizations')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Granted');

    $this->withToken($agentToken)->getJson("/api/v1/platform/organizations/{$other->id}")->assertNotFound();
});

it('denies access immediately after revocation', function () {
    $agent = PlatformAdmin::factory()->create();
    $organization = Organization::factory()->create();
    $grant = SupportGrant::factory()->for($agent, 'platformAdmin')->for($organization)->create();
    $admin = PlatformAdmin::factory()->admin()->create();

    $this->app['auth']->forgetGuards();
    $this->withToken($agent->createToken('test')->plainTextToken)
        ->getJson("/api/v1/platform/organizations/{$organization->id}")->assertOk();

    $this->app['auth']->forgetGuards();
    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson("/api/v1/platform/support-grants/{$grant->id}/revoke")->assertOk();

    $this->app['auth']->forgetGuards();
    $this->withToken($agent->createToken('test')->plainTextToken)
        ->getJson("/api/v1/platform/organizations/{$organization->id}")->assertNotFound();

    expect(RenterAuditLog::where('event_type', 'support_grant.revoked')->exists())->toBeTrue();
});

it('does not allow agents to create or revoke grants', function () {
    $agent = PlatformAdmin::factory()->create();
    $organization = Organization::factory()->create();

    $this->withToken($agent->createToken('test')->plainTextToken)
        ->postJson('/api/v1/platform/support-grants', [
            'platform_admin_id' => $agent->id,
            'organization_id' => $organization->id,
            'expires_at' => now()->addDay()->toISOString(),
            'reason' => 'Self grant',
        ])->assertForbidden();
});
