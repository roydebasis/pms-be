<?php

use App\Enums\InvitationStatus;
use App\Enums\LeaseRenterRole;
use App\Enums\TenancyAccessStatus;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\Organization;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('removed the compatibility view while keeping the legacy pivot data', function () {
    expect(Schema::hasTable('lease_tenants_legacy'))->toBeTrue()
        ->and(DB::selectOne("SELECT COUNT(*) AS c FROM sqlite_master WHERE type = 'view' AND name = 'lease_tenants'")->c)->toBe(0);

    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();
    $tenant = Tenant::create([
        'name' => 'Tom', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);

    $legacyBefore = DB::table('lease_tenants_legacy')->count();
    $lease->attachTenant($tenant, true);

    $membership = LeaseRenter::firstOrFail();
    expect($membership->renter_role)->toBe(LeaseRenterRole::PRIMARY)
        ->and($membership->invitation_status)->toBe(InvitationStatus::ACCEPTED)
        ->and($membership->tenancy_access_status)->toBe(TenancyAccessStatus::ACTIVE)
        ->and($membership->organization_id)->toBe($organization->id);

    expect($membership->renter_role)->toBe(LeaseRenterRole::PRIMARY)
        ->and(DB::table('lease_tenants_legacy')->count())->toBe($legacyBefore)
        ->and($lease->fresh()->tenants->first()->is($tenant))->toBeTrue();
});

it('enforces one primary tenant through the new membership table', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();
    $lease->attachTenant(Tenant::create([
        'name' => 'First', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]), true);

    expect(fn () => $lease->attachTenant(Tenant::create([
        'name' => 'Second', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]), true))->toThrow(ValidationException::class);

    expect($lease->renters()->where('renter_role', LeaseRenterRole::PRIMARY)->count())->toBe(1);
});
