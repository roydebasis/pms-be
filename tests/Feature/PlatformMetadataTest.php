<?php

use App\Models\Lease;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\SupportGrant;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('returns only whitelisted organization metadata to a platform admin', function () {
    $admin = PlatformAdmin::factory()->admin()->create();
    $organization = Organization::factory()->create(['name' => 'Acme', 'billing_email' => 'billing@acme.test']);
    $unit = Unit::factory()->for($organization)->create();
    $lease = Lease::factory()->for($unit)->create();
    Payment::factory()->for($lease)->create();

    $token = $admin->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->getJson('/api/v1/platform/organizations')
        ->assertOk()
        ->assertJsonPath('status', 'success');

    expect(array_keys($response->json('data.0')))->toBe([
        'id', 'name', 'slug', 'billing_email', 'subscription_status',
        'trial_ends_at', 'plan_id', 'plan_name',
    ])
        ->and($response->json('data.0.name'))->toBe('Acme')
        ->and($response->json('data.0'))->not->toHaveKey('lease')
        ->and($response->json('data.0'))->not->toHaveKey('payments');
});

it('limits agents to organizations with an active support grant', function () {
    $agent = PlatformAdmin::factory()->create();
    $granted = Organization::factory()->create(['name' => 'Granted']);
    $foreign = Organization::factory()->create(['name' => 'Foreign']);
    SupportGrant::factory()->for($agent, 'platformAdmin')->for($granted)->create();
    $token = $agent->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->getJson('/api/v1/platform/organizations')->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.name'))->toBe('Granted');

    $this->withToken($token)
        ->getJson("/api/v1/platform/organizations/{$foreign->id}")
        ->assertNotFound();
});

it('rejects staff and renter tokens on the platform surface', function () {
    $staff = User::factory()->create();
    $renter = Tenant::create([
        'name' => 'Renter', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);

    $this->withToken($staff->createToken('test')->plainTextToken)
        ->getJson('/api/v1/platform/organizations')->assertUnauthorized();
    $this->withToken($renter->createToken('test')->plainTextToken)
        ->getJson('/api/v1/platform/organizations')->assertUnauthorized();
});

it('requires plan abilities for plan reads and writes', function () {
    $admin = PlatformAdmin::factory()->admin()->create();
    $agent = PlatformAdmin::factory()->create();
    Plan::factory()->create(['name' => 'Growth', 'slug' => 'growth']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/platform/plans')->assertOk()
        ->assertJsonPath('data.0.name', 'Growth');

    $this->app['auth']->forgetGuards();
    $this->withToken($agent->createToken('test')->plainTextToken)
        ->getJson('/api/v1/platform/plans')->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->withToken($agent->createToken('test')->plainTextToken)
        ->postJson('/api/v1/platform/plans', ['name' => 'X'])
        ->assertForbidden();
});

it('allows an admin to create, update and delete plans', function () {
    $admin = PlatformAdmin::factory()->admin()->create();
    $token = $admin->createToken('test')->plainTextToken;

    $created = $this->withToken($token)->postJson('/api/v1/platform/plans', [
        'name' => 'Pro',
        'slug' => 'pro',
        'amount' => 1999,
        'currency' => 'BDT',
        'billing_interval' => 'monthly',
        'trial_days' => 7,
    ])->assertCreated();

    $planId = $created->json('data.id');
    expect($created->json('data.currency'))->toBe('BDT');

    $this->withToken($token)->putJson("/api/v1/platform/plans/{$planId}", [
        'name' => 'Pro Plus',
        'slug' => 'pro',
        'amount' => 2999,
        'currency' => 'BDT',
        'billing_interval' => 'monthly',
        'trial_days' => 7,
    ])->assertOk()->assertJsonPath('data.name', 'Pro Plus');

    $this->withToken($token)->deleteJson("/api/v1/platform/plans/{$planId}")->assertOk();

    expect(Plan::where('slug', 'pro')->exists())->toBeFalse();
});
