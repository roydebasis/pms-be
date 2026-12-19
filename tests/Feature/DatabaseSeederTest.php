<?php

use App\Models\Lease;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

it('seeds only base system data by default', function () {
    $this->seed(DatabaseSeeder::class);

    expect(DB::table('permissions')->count())->toBeGreaterThan(0)
        ->and(DB::table('plans')->count())->toBeGreaterThan(0)
        ->and(DB::table('organizations')->count())->toBe(0)
        ->and(User::count())->toBe(0)
        ->and(Tenant::count())->toBe(0);
});

it('seeds demo data when the demo seeder is run explicitly', function () {
    $this->seed(DemoDataSeeder::class);

    $tenant = Tenant::where('email', 'tenant@acme.test')->firstOrFail();

    $memberships = DB::table('lease_renters')
        ->join('organization_renters', 'organization_renters.id', '=', 'lease_renters.organization_renter_id')
        ->where('organization_renters.tenant_id', $tenant->id)
        ->count();

    expect(Tenant::count())->toBe(1)
        ->and($memberships)->toBe(1)
        ->and(Lease::firstOrFail()->tenants->first()->is($tenant))->toBeTrue()
        ->and(User::where('email', 'tenant@acme.test')->exists())->toBeFalse();
});
