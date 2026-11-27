<?php

use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

function staffTokenFor(Organization $organization, bool $withRole = true): string
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();

    if ($withRole) {
        $role = Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail();
        $user->assignRole($role);
    }

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

function makeTenant(string $name): Tenant
{
    return Tenant::create([
        'name' => $name,
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('performs full property CRUD within the active organization', function () {
    $organization = Organization::factory()->create();
    $token = staffTokenFor($organization);
    $this->withToken($token);

    $created = $this->postJson('/api/v1/properties', [
        'name' => 'Riverside',
        'type' => 'residential',
        'address_line_1' => '1 River St',
        'city' => 'Dhaka',
        'country' => 'BD',
    ])->assertCreated()->assertJsonPath('data.name', 'Riverside');
    $id = $created->json('data.id');

    $this->getJson('/api/v1/properties')->assertOk()->assertJsonPath('data.0.name', 'Riverside');
    $this->getJson("/api/v1/properties/{$id}")->assertOk()->assertJsonPath('data.occupancy_rate', 0);

    $this->putJson("/api/v1/properties/{$id}", [
        'name' => 'Riverside Two',
        'type' => 'residential',
        'address_line_1' => '1 River St',
        'city' => 'Dhaka',
        'country' => 'BD',
    ])->assertOk()->assertJsonPath('data.name', 'Riverside Two');

    $this->deleteJson("/api/v1/properties/{$id}")->assertOk();
    expect(Property::withTrashed()->findOrFail($id)->trashed())->toBeTrue();
});

it('rejects client supplied organization ids and cross-organization property ids', function () {
    $own = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $this->withToken(staffTokenFor($own));

    $this->postJson('/api/v1/properties', [
        'organization_id' => $foreign->id,
        'name' => 'Bad', 'type' => 'residential',
        'address_line_1' => '1 Main', 'city' => 'Dhaka', 'country' => 'BD',
    ])->assertUnprocessable()->assertJsonPath('error_code', 'VALIDATION_ERROR');

    $foreignProperty = Property::factory()->for($foreign)->create();
    $this->getJson("/api/v1/properties/{$foreignProperty->id}")->assertNotFound();
});

it('denies resource access to a member without permissions', function () {
    $organization = Organization::factory()->create();
    $this->withToken(staffTokenFor($organization, false));

    $this->getJson('/api/v1/properties')->assertForbidden();
});

it('manages units through the nested property routes', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $this->withToken(staffTokenFor($organization));

    $created = $this->postJson("/api/v1/properties/{$property->id}/units", [
        'unit_number' => '101', 'bedrooms' => 2, 'bathrooms' => 1,
        'square_feet' => 850, 'base_rent' => 25000, 'status' => 'vacant',
    ])->assertCreated();
    $unitId = $created->json('data.id');

    expect(Unit::findOrFail($unitId)->organization_id)->toBe($organization->id);

    $this->getJson("/api/v1/properties/{$property->id}/units")->assertOk()
        ->assertJsonPath('data.0.unit_number', '101');
    $this->getJson("/api/v1/units/{$unitId}")->assertOk();
    $this->putJson("/api/v1/units/{$unitId}", [
        'unit_number' => '101', 'bedrooms' => 3, 'bathrooms' => 1,
        'base_rent' => 28000, 'status' => 'vacant',
    ])->assertOk()->assertJsonPath('data.bedrooms', 3);

    $this->postJson("/api/v1/properties/{$property->id}/units", [
        'unit_number' => '101', 'bedrooms' => 1, 'bathrooms' => 1,
        'base_rent' => 20000, 'status' => 'vacant',
    ])->assertUnprocessable();

    $this->deleteJson("/api/v1/units/{$unitId}")->assertOk();
});

it('creates leases with tenants, enforces one primary and terminates them', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $primary = makeTenant('Primary');
    $coTenant = makeTenant('Co-tenant');
    $this->withToken(staffTokenFor($organization));

    $payload = [
        'unit_id' => $unit->id,
        'start_date' => now()->startOfMonth()->toDateString(),
        'end_date' => now()->addYear()->endOfMonth()->toDateString(),
        'monthly_rent' => 25000,
        'rent_due_day' => 1,
        'tenants' => [
            ['tenant_id' => $primary->id, 'is_primary' => true],
            ['tenant_id' => $coTenant->id, 'is_primary' => false],
        ],
    ];

    $created = $this->postJson('/api/v1/leases', $payload)->assertCreated();
    $leaseId = $created->json('data.id');
    expect($created->json('data.tenants'))->toHaveCount(2);

    $this->postJson('/api/v1/leases', [
        ...$payload,
        'tenants' => [
            ['tenant_id' => $primary->id, 'is_primary' => true],
            ['tenant_id' => $coTenant->id, 'is_primary' => true],
        ],
    ])->assertUnprocessable()->assertJsonPath('error_code', 'VALIDATION_ERROR');

    $this->getJson('/api/v1/leases?status=active')->assertOk();
    $this->getJson("/api/v1/leases/{$leaseId}")->assertOk()->assertJsonPath('data.unit.id', $unit->id);
    $this->putJson("/api/v1/leases/{$leaseId}", ['monthly_rent' => 28000, 'rent_due_day' => 1])
        ->assertOk()->assertJsonPath('data.monthly_rent', '28000.00');

    $this->postJson("/api/v1/leases/{$leaseId}/terminate", [])->assertOk()
        ->assertJsonPath('data.status', 'terminated');

    $this->deleteJson("/api/v1/leases/{$leaseId}")->assertOk();
    expect(Lease::find($leaseId))->toBeNull();
});

it('rejects a lease that points at another organization unit', function () {
    $own = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $foreignUnit = Unit::factory()->for($foreign)->create();
    $this->withToken(staffTokenFor($own));

    $this->postJson('/api/v1/leases', [
        'unit_id' => $foreignUnit->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addYear()->toDateString(),
        'monthly_rent' => 25000,
        'rent_due_day' => 1,
    ])->assertNotFound();
});
