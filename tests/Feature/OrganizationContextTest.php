<?php

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Fixtures\CaptureContextJob;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    Route::middleware(['api', 'auth:sanctum', 'resolve.organization'])
        ->get('/__test/context', fn () => response()->json([
            'organization_id' => Context::getHidden('active_organization_id'),
        ]));
});

it('returns available organizations and an active organization on login', function () {
    $user = User::factory()->create();
    $first = Organization::factory()->create(['name' => 'First Org']);
    $second = Organization::factory()->create(['name' => 'Second Org']);
    OrganizationMembership::factory()->for($user)->for($first, 'organization')->create();
    OrganizationMembership::factory()->for($user)->for($second, 'organization')->create();

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk();

    expect($response->json('data.active_organization_id'))->toBe($first->id)
        ->and($response->json('data.organizations'))->toHaveCount(2)
        ->and($response->json('data.token'))->toBeString();
});

it('switches the active organization for the current token only', function () {
    $user = User::factory()->create();
    $first = Organization::factory()->create(['name' => 'First Org']);
    $second = Organization::factory()->create(['name' => 'Second Org']);
    OrganizationMembership::factory()->for($user)->for($first, 'organization')->create();
    OrganizationMembership::factory()->for($user)->for($second, 'organization')->create();

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk();
    $token = $login->json('data.token');

    $otherTokenIssued = $user->createToken('other');
    $otherTokenIssued->accessToken->active_organization_id = $first->id;
    $otherTokenIssued->accessToken->save();
    $otherToken = $otherTokenIssued->plainTextToken;

    $this->withToken($token)->getJson('/__test/context')->assertJsonPath('organization_id', $first->id);

    $this->withToken($token)
        ->postJson("/api/v1/organizations/{$second->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.active_organization_id', $second->id);

    $this->withToken($token)->getJson('/__test/context')->assertJsonPath('organization_id', $second->id);
    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)->getJson('/__test/context')->assertJsonPath('organization_id', $first->id);
});

it('returns 404 when activating an organization the user does not belong to', function () {
    $user = User::factory()->create();
    $own = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    OrganizationMembership::factory()->for($user)->for($own, 'organization')->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->postJson("/api/v1/organizations/{$foreign->id}/activate")
        ->assertNotFound();
});

it('scopes model queries and auto-fill to the resolved organization', function () {
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    Property::create(['organization_id' => $first->id, 'name' => 'First', 'type' => 'residential', 'address_line_1' => '1 Main', 'city' => 'Dhaka', 'postal_code' => '1000', 'country' => 'BD']);
    Property::create(['organization_id' => $second->id, 'name' => 'Second', 'type' => 'residential', 'address_line_1' => '2 Main', 'city' => 'Dhaka', 'postal_code' => '1000', 'country' => 'BD']);

    Context::addHidden('active_organization_id', $second->id);

    $created = Property::create(['name' => 'Third', 'type' => 'residential', 'address_line_1' => '3 Main', 'city' => 'Dhaka', 'postal_code' => '1000', 'country' => 'BD']);

    expect($created->organization_id)->toBe($second->id)
        ->and(Property::query()->pluck('name')->all())->toBe(['Second', 'Third']);

    Context::forgetHidden('active_organization_id');
});

it('propagates the active organization to queued jobs', function () {
    $organization = Organization::factory()->create();
    CaptureContextJob::$organizationId = null;
    Context::addHidden('active_organization_id', $organization->id);

    CaptureContextJob::dispatch();

    expect(CaptureContextJob::$organizationId)->toBe($organization->id);

    Context::forgetHidden('active_organization_id');
});

it('does not use users.organization_id as scoping authority', function () {
    $legacy = Organization::factory()->create();
    $membership = Organization::factory()->create();
    $user = User::factory()->create();
    $user->forceFill(['organization_id' => $legacy->id])->save();
    OrganizationMembership::factory()->for($user)->for($membership, 'organization')->create();

    Context::forgetHidden('active_organization_id');
    Sanctum::actingAs($user, ['*'], 'sanctum');

    $this->getJson('/__test/context')->assertJsonPath('organization_id', $membership->id);
});
