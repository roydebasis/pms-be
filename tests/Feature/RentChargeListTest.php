<?php

use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

afterEach(function () {
    Carbon::setTestNow();
});

function rentChargeListToken(Organization $organization, string $roleName = 'org_admin'): string
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();

    $role = Role::where('organization_id', $organization->id)
        ->where('name', $roleName)
        ->firstOrFail();

    $user->assignRole($role);

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

/**
 * @return array{0: Lease, 1: Tenant, 2: Property}
 */
function rentChargeListLease(
    Organization $organization,
    string $propertyName,
    string $unitNumber,
    string $tenantName,
    string $email,
    ?string $phone = null,
): array {
    $property = Property::factory()->for($organization)->create(['name' => $propertyName]);
    $unit = Unit::factory()->for($property)->create(['unit_number' => $unitNumber]);
    $lease = Lease::factory()->for($unit)->create(['status' => 'active']);
    $tenant = Tenant::create([
        'name' => $tenantName,
        'email' => $email,
        'phone' => $phone,
        'password' => 'password',
        'email_verified_at' => now(),
    ]);

    $lease->attachTenant($tenant, true);

    return [$lease, $tenant, $property];
}

/**
 * @return list<int>
 */
function rentChargeListIds(TestResponse $response): array
{
    return collect($response->json('data'))->pluck('id')->all();
}

it('lists staff rent charges with billing context and filters', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00'));

    $organization = Organization::factory()->create();
    $token = rentChargeListToken($organization);

    [$alexLease, , $maple] = rentChargeListLease(
        $organization,
        'Maple Court',
        'A-1',
        'Alex Tenant',
        'alex@example.test',
        '+8801700000001',
    );
    [$bethLease] = rentChargeListLease(
        $organization,
        'Oak Towers',
        'B-2',
        'Beth Renter',
        'beth@example.test',
        '+8801700000002',
    );
    [$caraLease] = rentChargeListLease(
        $organization,
        'Cedar Park',
        'C-3',
        'Cara Resident',
        'cara@example.test',
        '+8801700000003',
    );

    $futurePending = RentCharge::factory()->for($alexLease)->create([
        'period_start' => '2026-12-01',
        'period_end' => '2026-12-31',
        'due_date' => '2026-12-25',
        'amount_due' => 1000,
        'status' => 'pending',
    ]);
    $paidCharge = RentCharge::factory()->for($alexLease)->create([
        'period_start' => '2026-11-01',
        'period_end' => '2026-11-30',
        'due_date' => '2026-12-05',
        'amount_due' => 2000,
        'amount_paid' => 2000,
        'status' => 'paid',
    ]);
    $pastDuePending = RentCharge::factory()->for($bethLease)->create([
        'period_start' => '2026-11-01',
        'period_end' => '2026-11-30',
        'due_date' => '2026-11-15',
        'amount_due' => 3000,
        'status' => 'pending',
    ]);
    $futurePartial = RentCharge::factory()->for($caraLease)->create([
        'period_start' => '2026-12-01',
        'period_end' => '2026-12-31',
        'due_date' => '2026-12-31',
        'amount_due' => 4000,
        'amount_paid' => 1000,
        'status' => 'partial',
    ]);

    Payment::factory()->for($alexLease)->create([
        'rent_charge_id' => $paidCharge->id,
        'amount' => 2000,
        'status' => 'succeeded',
    ]);

    $all = $this->withToken($token)->getJson('/api/v1/rent-charges')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('meta.total', 4);

    expect(rentChargeListIds($all))->toBe([
        $futurePartial->id,
        $futurePending->id,
        $paidCharge->id,
        $pastDuePending->id,
    ]);

    $rows = collect($all->json('data'))->keyBy('id');

    expect($rows[$futurePending->id]['lease']['id'])->toBe($alexLease->id)
        ->and($rows[$futurePending->id]['tenant']['name'])->toBe('Alex Tenant')
        ->and($rows[$futurePending->id]['unit']['unit_number'])->toBe('A-1')
        ->and($rows[$futurePending->id]['property']['name'])->toBe('Maple Court')
        ->and($rows[$paidCharge->id]['payment']['amount'])->toBe('2000.00')
        ->and($rows[$paidCharge->id]['payment']['status'])->toBe('succeeded');

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?q=Alex')->assertOk()))
        ->toBe([$futurePending->id, $paidCharge->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?q=A-1')->assertOk()))
        ->toBe([$futurePending->id, $paidCharge->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?q=Maple')->assertOk()))
        ->toBe([$futurePending->id, $paidCharge->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?q='.urlencode('#CHG-'.str_pad((string) $futurePending->id, 4, '0', STR_PAD_LEFT)))->assertOk()))
        ->toBe([$futurePending->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?status=paid')->assertOk()))
        ->toBe([$paidCharge->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?status=pending')->assertOk()))
        ->toBe([$futurePartial->id, $futurePending->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?status=overdue')->assertOk()))
        ->toBe([$pastDuePending->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?resident='.urlencode('+8801700000001'))->assertOk()))
        ->toBe([$futurePending->id, $paidCharge->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?property_id='.$maple->id)->assertOk()))
        ->toBe([$futurePending->id, $paidCharge->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?due_from=2026-12-01&due_to=2026-12-31')->assertOk()))
        ->toBe([$futurePartial->id, $futurePending->id, $paidCharge->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?amount_min=2500&amount_max=3500')->assertOk()))
        ->toBe([$pastDuePending->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?preset=this_month')->assertOk()))
        ->toBe([$futurePartial->id, $futurePending->id, $paidCharge->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?preset=last_month')->assertOk()))
        ->toBe([$pastDuePending->id]);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?preset=this_year')->assertOk()))
        ->toHaveCount(4);

    expect(rentChargeListIds($this->withToken($token)->getJson('/api/v1/rent-charges?preset=all_time')->assertOk()))
        ->toHaveCount(4);
});

it('does not list rent charges from another organization', function () {
    $organization = Organization::factory()->create();
    $otherOrganization = Organization::factory()->create();
    $token = rentChargeListToken($organization);

    [$lease] = rentChargeListLease($organization, 'Own Property', 'A-1', 'Own Tenant', 'own@example.test');
    $ownCharge = RentCharge::factory()->for($lease)->create(['due_date' => '2026-12-25']);

    [$otherLease] = rentChargeListLease($otherOrganization, 'Other Property', 'Z-9', 'Other Tenant', 'other@example.test');
    $otherCharge = RentCharge::factory()->for($otherLease)->create(['due_date' => '2026-12-25']);

    $response = $this->withToken($token)->getJson('/api/v1/rent-charges')
        ->assertOk()
        ->assertJsonPath('meta.total', 1);

    expect(rentChargeListIds($response))->toBe([$ownCharge->id])
        ->and(rentChargeListIds($response))->not->toContain($otherCharge->id);
});

it('validates filter values and date or amount ranges', function () {
    $organization = Organization::factory()->create();
    $token = rentChargeListToken($organization);

    $this->withToken($token)->getJson('/api/v1/rent-charges?status=unknown')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    $this->withToken($token)->getJson('/api/v1/rent-charges?due_from=2026-12-31&due_to=2026-12-01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('due_to');

    $this->withToken($token)->getJson('/api/v1/rent-charges?amount_min=500&amount_max=100')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('amount_max');
});

it('requires authentication and rent-charge view permission', function () {
    $organization = Organization::factory()->create();

    $this->getJson('/api/v1/rent-charges')
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'UNAUTHENTICATED');

    $this->withToken(rentChargeListToken($organization, 'maintenance_staff'))
        ->getJson('/api/v1/rent-charges')
        ->assertForbidden();
});
