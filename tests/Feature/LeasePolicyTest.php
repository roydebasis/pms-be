<?php

use App\Models\Lease;
use App\Models\Organization;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $organization = Organization::create([
        'name' => 'Policy Org '.fake()->unique()->numberBetween(1, 100000),
        'billing_email' => 'billing@example.test',
    ]);

    $property = Property::create([
        'organization_id' => $organization->id,
        'name' => 'Policy Property',
        'address_line_1' => '2 Policy Street',
        'city' => 'Austin',
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'property_id' => $property->id,
        'unit_number' => '201',
        'base_rent' => 1000,
    ]);

    $this->lease = Lease::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
        'monthly_rent' => 1000,
        'status' => 'active',
    ]);

    $this->user = User::factory()->create(['organization_id' => $organization->id]);
});

it('allows staff with leases view to view a lease', function () {
    $this->user->givePermissionTo('leases.view');

    expect(Gate::forUser($this->user)->allows('view', $this->lease))->toBeTrue()
        ->and(Gate::forUser($this->user)->allows('viewAny', Lease::class))->toBeTrue();
});

it('does not grant staff lease access through the renter-only permission', function () {
    $this->user->givePermissionTo('leases.view_own');

    expect(Gate::forUser($this->user)->allows('view', $this->lease))->toBeFalse()
        ->and(Gate::forUser($this->user)->allows('viewAny', Lease::class))->toBeFalse();
});
