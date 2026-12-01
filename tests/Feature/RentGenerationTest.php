<?php

use App\Actions\GenerateRentChargeAction;
use App\Models\Lease;
use App\Models\LeaseRentRevision;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

function chargeLease(Organization $organization): Lease
{
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();

    return Lease::factory()->for($unit)->create([
        'monthly_rent' => 1650, 'rent_due_day' => 1, 'status' => 'active',
    ]);
}

function chargeAdminToken(Organization $organization): string
{
    $admin = User::factory()->create();
    OrganizationMembership::factory()->for($admin)->for($organization, 'organization')->create();
    $role = Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail();
    $admin->assignRole($role);
    $issued = $admin->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('generates a full month charge and prorates a partial period', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00'));

    try {
        $action = app(GenerateRentChargeAction::class);
        $lease = chargeLease(Organization::factory()->create());

        $full = $action->execute($lease, now()->startOfMonth(), now()->endOfMonth());
        expect((float) $full->amount_due)->toBe(1650.0)
            ->and($full->due_date->day)->toBe(1);

        $partialLease = chargeLease(Organization::factory()->create());
        $partial = $action->execute(
            $partialLease,
            now()->startOfMonth(),
            now()->startOfMonth()->addDays(15),
        );
        expect((float) $partial->amount_due)->toBe(880.0);
    } finally {
        Carbon::setTestNow();
    }
});

it('prorates by the actual number of days in the month', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-01 12:00:00'));

    try {
        $action = app(GenerateRentChargeAction::class);
        $lease = chargeLease(Organization::factory()->create());
        $partial = $action->execute(
            $lease,
            now()->startOfMonth(),
            now()->startOfMonth()->addDays(15),
        );

        // 1650 / 31 * 16; December has 31 days, so the 30-day case does not apply.
        expect((float) $partial->amount_due)->toBe(851.61);
    } finally {
        Carbon::setTestNow();
    }
});

it('uses the historical rate from the revision effective on the period start', function () {
    Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));

    try {
        $lease = chargeLease(Organization::factory()->create());
        LeaseRentRevision::create([
            'organization_id' => $lease->organization_id,
            'lease_id' => $lease->id,
            'monthly_rent' => 1500,
            'effective_from' => now()->subMonths(3),
            'reason' => 'Initial',
        ]);
        $lease->update(['monthly_rent' => 2000]);

        $charge = app(GenerateRentChargeAction::class)->execute(
            $lease,
            now()->subMonths(2)->startOfMonth(),
            now()->subMonths(2)->endOfMonth(),
        );

        expect((float) $charge->amount_due)->toBe(1500.0);
    } finally {
        Carbon::setTestNow();
    }
});

it('guards duplicate periods and is idempotent through the command', function () {
    $lease = chargeLease(Organization::factory()->create());
    $action = app(GenerateRentChargeAction::class);
    $action->execute($lease, now()->startOfMonth(), now()->endOfMonth());

    expect(fn () => $action->execute($lease, now()->startOfMonth(), now()->endOfMonth()))
        ->toThrow(ValidationException::class);

    Artisan::call('rent:generate-charges');
    expect(RentCharge::where('lease_id', $lease->id)->count())->toBe(1);
});

it('creates a manual charge through the staff API', function () {
    $organization = Organization::factory()->create();
    $lease = chargeLease($organization);
    $this->withToken(chargeAdminToken($organization));

    $this->postJson('/api/v1/rent-charges', [
        'lease_id' => $lease->id,
        'period_start' => now()->addMonth()->startOfMonth()->toDateString(),
        'period_end' => now()->addMonth()->endOfMonth()->toDateString(),
        'due_date' => now()->addMonth()->startOfMonth()->toDateString(),
        'amount_due' => 500,
    ])->assertCreated()->assertJsonPath('data.amount_due', '500.00');
});
