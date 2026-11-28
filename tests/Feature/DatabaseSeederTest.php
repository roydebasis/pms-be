<?php

use App\Models\Lease;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

it('seeds a real global tenant and links it to the demo lease', function () {
    $this->seed(DatabaseSeeder::class);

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
