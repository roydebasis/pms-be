<?php

use App\Enums\RenterProfileStatus;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->organizationA = Organization::create([
        'name' => 'Org A '.fake()->unique()->numberBetween(1, 100000),
        'billing_email' => 'billing-a@example.test',
    ]);
    $this->organizationB = Organization::create([
        'name' => 'Org B '.fake()->unique()->numberBetween(1, 100000),
        'billing_email' => 'billing-b@example.test',
    ]);

    $this->staffA = User::factory()->create(['organization_id' => $this->organizationA->id]);
    $this->staffB = User::factory()->create(['organization_id' => $this->organizationB->id]);
});

it('lists only renter profiles belonging to the authenticated organization', function () {
    OrganizationRenter::factory()->for($this->organizationA, 'organization')->count(2)->create([
        'email' => fn () => fake()->unique()->safeEmail(),
    ]);
    $foreign = OrganizationRenter::factory()->for($this->organizationB, 'organization')->create();

    Sanctum::actingAs($this->staffA);

    $response = $this->getJson("/api/v1/organizations/{$this->organizationA->id}/renters")
        ->assertOk()
        ->assertJsonPath('status', 'success');

    $ids = collect($response->json('data.data'))->pluck('id');
    expect($ids)->toHaveCount(2)
        ->and($ids)->not->toContain($foreign->id);
});

it('returns 404 for a renter profile from another organization', function () {
    $foreign = OrganizationRenter::factory()->for($this->organizationB, 'organization')->create();

    Sanctum::actingAs($this->staffA);

    $this->getJson("/api/v1/organizations/{$this->organizationA->id}/renters/{$foreign->id}")
        ->assertNotFound();
});

it('returns 404 when listing through another organization route', function () {
    Sanctum::actingAs($this->staffA);

    $this->getJson("/api/v1/organizations/{$this->organizationB->id}/renters")
        ->assertNotFound();
});

it('rejects a duplicate email within the same organization', function () {
    OrganizationRenter::factory()->for($this->organizationA, 'organization')->create([
        'email' => 'Duplicate@Example.test',
    ]);

    Sanctum::actingAs($this->staffA);

    $this->postJson("/api/v1/organizations/{$this->organizationA->id}/renters", [
        'name' => 'Another Renter',
        'email' => 'duplicate@example.test',
        'phone' => '555-0100',
    ])->assertUnprocessable()->assertJsonPath('error_code', 'VALIDATION_ERROR');
});

it('allows the same email at a different organization', function () {
    OrganizationRenter::factory()->for($this->organizationA, 'organization')->create([
        'email' => 'shared@example.test',
    ]);

    Sanctum::actingAs($this->staffB);

    $this->postJson("/api/v1/organizations/{$this->organizationB->id}/renters", [
        'name' => 'Other Org Renter',
        'email' => 'shared@example.test',
        'phone' => '555-0200',
    ])->assertCreated();
});

it('ignores a client supplied tenant id on profile creation', function () {
    $tenant = Tenant::create([
        'name' => 'Global Renter',
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);

    Sanctum::actingAs($this->staffA);

    $response = $this->postJson("/api/v1/organizations/{$this->organizationA->id}/renters", [
        'name' => 'New Renter',
        'email' => 'new-renter@example.test',
        'phone' => '555-0300',
        'tenant_id' => $tenant->id,
        'status' => 'linked',
    ])->assertCreated();

    $profile = OrganizationRenter::findOrFail($response->json('data.id'));
    expect($profile->tenant_id)->toBeNull()
        ->and($profile->status)->toBe(RenterProfileStatus::UNLINKED);
});

it('refuses association without a verified email or explicit consent', function () {
    $profile = OrganizationRenter::factory()->for($this->organizationA, 'organization')->create();
    $unverified = Tenant::create([
        'name' => 'Unverified Renter',
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
    ]);

    expect(fn () => $profile->associateTenant($unverified, true))
        ->toThrow(ValidationException::class);

    $verified = Tenant::create([
        'name' => 'Verified Renter',
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);

    expect(fn () => $profile->associateTenant($verified, false))
        ->toThrow(ValidationException::class);
});

it('links a verified tenant only after consent and refuses relinking', function () {
    $profile = OrganizationRenter::factory()->for($this->organizationA, 'organization')->create();
    $tenant = Tenant::create([
        'name' => 'Verified Renter',
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);
    $other = Tenant::create([
        'name' => 'Other Renter',
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);

    $profile->associateTenant($tenant, true);

    expect($profile->fresh()->status)->toBe(RenterProfileStatus::LINKED)
        ->and($profile->tenant_id)->toBe($tenant->id)
        ->and(fn () => $profile->associateTenant($other, true))->toThrow(ValidationException::class);
});

it('does not expose a global renter search endpoint', function () {
    Sanctum::actingAs($this->staffA);

    $this->getJson('/api/v1/renters')->assertNotFound();
});
