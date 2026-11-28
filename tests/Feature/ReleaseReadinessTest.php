<?php

use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

function readinessTokenFor(Organization $organization): string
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

it('uses one paginated envelope for list endpoints', function () {
    $organization = Organization::factory()->create();
    Property::factory()->for($organization)->count(25)->create();

    $this->withToken(readinessTokenFor($organization))
        ->getJson('/api/v1/properties?page=2')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.total', 25)
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('links.next', null);
});

it('does not add a query per lease when listing leases', function () {
    $organization = Organization::factory()->create();

    foreach (range(1, 12) as $index) {
        $unit = Unit::factory()->for(Property::factory()->for($organization)->create())->create();
        Lease::factory()->for($unit)->create(['status' => 'active']);
    }

    DB::enableQueryLog();
    DB::flushQueryLog();

    $this->withToken(readinessTokenFor($organization))
        ->getJson('/api/v1/leases')
        ->assertOk()
        ->assertJsonCount(12, 'data');

    expect(count(DB::getQueryLog()))->toBeLessThan(25);
    DB::disableQueryLog();
});

it('returns 404 for cross-organization property and lease access', function () {
    $owned = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $foreignProperty = Property::factory()->for($foreign)->create();
    $foreignLease = Lease::factory()->for(Unit::factory()->for($foreignProperty)->create())->create();

    $this->withToken(readinessTokenFor($owned));

    $this->getJson("/api/v1/properties/{$foreignProperty->id}")->assertNotFound();
    $this->putJson("/api/v1/properties/{$foreignProperty->id}", ['name' => 'Hijack'])->assertNotFound();
    $this->deleteJson("/api/v1/properties/{$foreignProperty->id}")->assertNotFound();
    $this->getJson("/api/v1/leases/{$foreignLease->id}")->assertNotFound();
    $this->postJson("/api/v1/leases/{$foreignLease->id}/terminate", [])->assertNotFound();
});
