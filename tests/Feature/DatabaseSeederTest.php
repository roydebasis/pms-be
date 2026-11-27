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

    expect(Tenant::count())->toBe(1)
        ->and(DB::table('lease_tenants')->where('tenant_id', $tenant->id)->count())->toBe(1)
        ->and(Lease::firstOrFail()->tenants->first()->is($tenant))->toBeTrue()
        ->and(User::where('email', 'tenant@acme.test')->exists())->toBeFalse();
});
