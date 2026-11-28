<?php

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\RenterAuditLog;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Tests\TestCase;

uses(TestCase::class);

function vacancyTokenFor(Organization $organization): string
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('computes vacancy duration and resets it on occupancy', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create([
        'type' => 'shop',
        'floor' => null,
        'status' => 'vacant',
        'vacant_since' => now()->subDays(10),
    ]);

    $this->withToken(vacancyTokenFor($organization))
        ->getJson('/api/v1/units/vacant')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $unit->id)
        ->assertJsonPath('data.0.type', 'shop')
        ->assertJsonPath('data.0.vacancy_duration_days', 10)
        ->assertJsonPath('data.0.floor', null);

    $this->withToken(vacancyTokenFor($organization))
        ->putJson("/api/v1/units/{$unit->id}", ['status' => 'occupied'])
        ->assertOk()
        ->assertJsonPath('data.vacant_since', null)
        ->assertJsonPath('data.vacancy_duration_days', 0);

    expect($unit->fresh()->vacant_since)->toBeNull()
        ->and(RenterAuditLog::where('event_type', 'unit.status_changed')->exists())->toBeTrue();
});

it('lists no foreign organization vacancies and validates unit type', function () {
    $owned = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $foreignProperty = Property::factory()->for($foreign)->create();
    Unit::factory()->for($foreignProperty)->create(['status' => 'vacant']);

    $token = vacancyTokenFor($owned);

    $this->withToken($token)->getJson('/api/v1/units/vacant')
        ->assertOk()->assertJsonCount(0, 'data');

    $property = Property::factory()->for($owned)->create();
    $this->withToken($token)->postJson("/api/v1/properties/{$property->id}/units", [
        'unit_number' => 'A-1',
        'type' => 'penthouse',
        'bedrooms' => 2,
        'bathrooms' => 1,
        'base_rent' => '1000.00',
        'status' => 'vacant',
    ])->assertUnprocessable()->assertJsonValidationErrors(['type']);
});
