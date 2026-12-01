<?php

use App\Enums\InvitationStatus;
use App\Enums\LeaseRenterRole;
use App\Enums\RenterProfileStatus;
use App\Enums\TenancyAccessStatus;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Policies\RenterLeasePolicy;
use App\Shared\Authorization\LeaseVisibility;
use App\Shared\Authorization\RenterLeaseAccess;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

function accessTenant(): Tenant
{
    return Tenant::create([
        'name' => 'Renter', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);
}

function accessLease(Organization $organization): Lease
{
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();

    return Lease::factory()->for($unit)->create();
}

function accessMembership(Tenant $tenant, Lease $lease, array $attributes = []): LeaseRenter
{
    $profile = OrganizationRenter::where('organization_id', $lease->organization_id)
        ->where('tenant_id', $tenant->id)
        ->first();

    if ($profile === null) {
        $profile = OrganizationRenter::create([
            'organization_id' => $lease->organization_id,
            'name' => $tenant->name,
            'email' => $tenant->email,
            'phone' => $tenant->phone ?? '',
            'status' => RenterProfileStatus::LINKED,
        ]);
        $profile->tenant_id = $tenant->id;
        $profile->save();
    }

    return LeaseRenter::factory()->for($lease)->for($profile, 'profile')->create(array_merge([
        'renter_role' => LeaseRenterRole::PRIMARY,
        'invitation_status' => InvitationStatus::ACCEPTED,
        'tenancy_access_status' => TenancyAccessStatus::ACTIVE,
        'effective_from' => now()->subMonth(),
        'effective_to' => now()->addMonth(),
    ], $attributes));
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('allows an active accepted tenancy for reads and writes', function () {
    $organization = Organization::factory()->create();
    $tenant = accessTenant();
    $lease = accessLease($organization);
    accessMembership($tenant, $lease);

    expect(RenterLeaseAccess::can($tenant, $lease))->toBeTrue()
        ->and(RenterLeaseAccess::can($tenant, $lease, LeaseVisibility::WRITE))->toBeTrue()
        ->and(app(RenterLeasePolicy::class)->view($tenant, $lease))->toBeTrue();
});

it('denies pending revoked inactive and out-of-window tenancies', function (array $attributes, bool $view, bool $write) {
    $organization = Organization::factory()->create();
    $tenant = accessTenant();
    $lease = accessLease($organization);
    accessMembership($tenant, $lease, $attributes);

    expect(RenterLeaseAccess::can($tenant, $lease))->toBe($view)
        ->and(RenterLeaseAccess::can($tenant, $lease, LeaseVisibility::WRITE))->toBe($write);
})->with([
    'pending invitation' => [['invitation_status' => InvitationStatus::PENDING], false, false],
    'revoked' => [['tenancy_access_status' => TenancyAccessStatus::REVOKED], false, false],
    'ended' => [['tenancy_access_status' => TenancyAccessStatus::ENDED], false, false],
    'read only' => [['tenancy_access_status' => TenancyAccessStatus::READ_ONLY], true, false],
    'future window' => [['effective_from' => now()->addMonth()], false, false],
    'past window' => [['effective_to' => now()->subMonth()], false, false],
]);

it('keeps list and detail checks in parity', function () {
    $organization = Organization::factory()->create();
    $tenant = accessTenant();
    $visible = accessLease($organization);
    accessMembership($tenant, $visible);
    $hidden = accessLease($organization);
    accessMembership($tenant, $hidden, ['tenancy_access_status' => TenancyAccessStatus::REVOKED]);

    $listed = LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->pluck('id')->all();

    expect($listed)->toContain($visible->id)
        ->and($listed)->not->toContain($hidden->id)
        ->and(RenterLeaseAccess::can($tenant, $visible))->toBeTrue()
        ->and(RenterLeaseAccess::can($tenant, $hidden))->toBeFalse();
});

it('keeps list and detail access on exact tenancy window boundaries', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-01 12:00:00'));

    try {
        $organization = Organization::factory()->create();
        $tenant = accessTenant();

        $startingToday = accessLease($organization);
        accessMembership($tenant, $startingToday, ['effective_from' => now()->toDateString()]);

        $endingToday = accessLease($organization);
        accessMembership($tenant, $endingToday, ['effective_to' => now()->toDateString()]);

        $future = accessLease($organization);
        accessMembership($tenant, $future, ['effective_from' => now()->addDay()->toDateString()]);

        $past = accessLease($organization);
        accessMembership($tenant, $past, ['effective_to' => now()->subDay()->toDateString()]);

        $visible = LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->pluck('id')->all();

        expect($visible)->toContain($startingToday->id)
            ->and($visible)->toContain($endingToday->id)
            ->and($visible)->not->toContain($future->id)
            ->and($visible)->not->toContain($past->id)
            ->and(RenterLeaseAccess::can($tenant, $startingToday))->toBeTrue()
            ->and(RenterLeaseAccess::can($tenant, $endingToday))->toBeTrue()
            ->and(RenterLeaseAccess::can($tenant, $future))->toBeFalse()
            ->and(RenterLeaseAccess::can($tenant, $past))->toBeFalse();
    } finally {
        Carbon::setTestNow();
    }
});

it('denies a tenant from another organization', function () {
    $organization = Organization::factory()->create();
    $other = Organization::factory()->create();
    $tenant = accessTenant();
    $lease = accessLease($organization);
    $foreignProfile = OrganizationRenter::factory()->for($other)->create(['tenant_id' => $tenant->id]);

    LeaseRenter::factory()->for($lease)->for($foreignProfile, 'profile')->create([
        'invitation_status' => InvitationStatus::ACCEPTED,
        'tenancy_access_status' => TenancyAccessStatus::ACTIVE,
    ]);

    $listed = LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->pluck('id')->all();

    expect(RenterLeaseAccess::can($tenant, $lease))->toBeFalse()
        ->and($listed)->not->toContain($lease->id);
});
