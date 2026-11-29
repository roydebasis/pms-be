<?php

use App\Models\AuditEvent;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\RentIncrementProposal;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Tests\TestCase;

uses(TestCase::class);

/**
 * @return array{0: string, 1: User}
 */
function dashboardStaff(Organization $organization, bool $fullAccess = true): array
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();

    if ($fullAccess) {
        $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());
    } else {
        $user->givePermissionTo('reports.view');
    }

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return [$issued->plainTextToken, $user];
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('returns org-scoped kpis and permitted sections', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $occupiedUnit = Unit::factory()->for($property)->create([
        'organization_id' => $organization->id,
        'status' => 'occupied',
    ]);
    Unit::factory()->for($property)->create(['organization_id' => $organization->id]);
    $lease = Lease::factory()->for($occupiedUnit)->create([
        'organization_id' => $organization->id,
        'status' => 'active',
    ]);

    RentCharge::factory()->for($lease)->create([
        'organization_id' => $organization->id,
        'amount_due' => 1000,
        'amount_paid' => 400,
        'vat_amount' => 0,
        'late_fee_applied' => 0,
        'due_date' => now()->subDay()->toDateString(),
        'status' => 'pending',
    ]);
    Payment::factory()->for($lease)->create([
        'organization_id' => $organization->id,
        'amount' => 600,
        'status' => 'succeeded',
        'created_at' => now(),
    ]);
    RentIncrementProposal::create([
        'organization_id' => $organization->id,
        'lease_id' => $lease->id,
        'current_rent' => 25000,
        'proposed_rent' => 27500,
        'effective_from' => now()->addMonth()->toDateString(),
        'basis' => 'percentage',
        'status' => 'pending',
    ]);
    AuditEvent::factory()->for($organization)->create(['action' => 'lease.created']);
    MaintenanceRequest::factory()->for($occupiedUnit)->create([
        'organization_id' => $organization->id,
        'status' => 'open',
        'sla_due_at' => now()->addHours(2),
    ]);

    [$token, $dashboardUser] = dashboardStaff($organization);
    expect($dashboardUser->can('rent_increment_proposals.review'))->toBeTrue();
    $response = $this->withToken($token)->getJson('/api/v1/dashboard/summary')->assertOk();

    expect($response->json('data.currency'))->toBe('BDT')
        ->and($response->json('data.period.from'))->toBe(now()->startOfMonth()->toDateString())
        ->and($response->json('data.kpis.total_properties'))->toBe(1)
        ->and($response->json('data.kpis.total_units'))->toBe(2)
        ->and($response->json('data.kpis.occupied_units'))->toBe(1)
        ->and($response->json('data.kpis.occupancy_rate'))->toBe(50)
        ->and($response->json('data.kpis.active_leases'))->toBe(1)
        ->and($response->json('data.kpis.rent_collected_this_month'))->toBe('600.00')
        ->and($response->json('data.kpis.outstanding_dues'))->toBe('600.00')
        ->and($response->json('data.kpis.overdue_charges'))->toBe(1)
        ->and($response->json('data.rent_approval_queue.count'))->toBe(1)
        ->and($response->json('data.rent_approval_queue.items.0.proposed_rent'))->toBe('27500.00')
        ->and($response->json('data.recent_payments'))->not->toBeNull()
        ->and($response->json('data.activity_feed.0.event_type'))->toBe('lease.created')
        ->and($response->json('data.maintenance_watchlist'))->not->toBeNull();
});

it('returns null for sections the caller cannot access', function () {
    $organization = Organization::factory()->create();
    [$token] = dashboardStaff($organization, false);

    $response = $this->withToken($token)->getJson('/api/v1/dashboard/summary')->assertOk();

    expect($response->json('data.kpis.total_units'))->toBe(0)
        ->and($response->json('data.kpis.occupancy_rate'))->toBe(0)
        ->and($response->json('data.rent_approval_queue'))->toBeNull()
        ->and($response->json('data.recent_payments'))->toBeNull()
        ->and($response->json('data.activity_feed'))->toBeNull()
        ->and($response->json('data.maintenance_watchlist'))->toBeNull();
});

it('forbids callers without reports view and rejects unauthenticated requests', function () {
    $organization = Organization::factory()->create();
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $this->withToken($issued->plainTextToken)->getJson('/api/v1/dashboard/summary')->assertForbidden();
    $this->flushHeaders();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/dashboard/summary')->assertUnauthorized();
});

it('never includes another organization data', function () {
    $organization = Organization::factory()->create();
    $foreignOrg = Organization::factory()->create();
    $foreignProperty = Property::factory()->for($foreignOrg)->create();
    Unit::factory()->for($foreignProperty)->create([
        'organization_id' => $foreignOrg->id,
        'status' => 'occupied',
    ]);
    $foreignLease = Lease::factory()->for($foreignProperty->units()->first())->create([
        'organization_id' => $foreignOrg->id,
        'status' => 'active',
    ]);
    Payment::factory()->for($foreignLease)->create([
        'organization_id' => $foreignOrg->id,
        'amount' => 99000,
        'status' => 'succeeded',
    ]);

    [$token] = dashboardStaff($organization);
    $response = $this->withToken($token)->getJson('/api/v1/dashboard/summary')->assertOk();

    expect($response->json('data.kpis.total_units'))->toBe(0)
        ->and($response->json('data.kpis.active_leases'))->toBe(0)
        ->and($response->json('data.kpis.rent_collected_this_month'))->toBe('0.00');
});

it('returns empty arrays for permitted sections on an empty organization', function () {
    $organization = Organization::factory()->create();
    [$token] = dashboardStaff($organization);

    $response = $this->withToken($token)->getJson('/api/v1/dashboard/summary')->assertOk();

    expect($response->json('data.rent_approval_queue'))->toBe(['count' => 0, 'items' => []])
        ->and($response->json('data.recent_payments'))->toBe([])
        ->and($response->json('data.activity_feed'))->toBe([])
        ->and($response->json('data.maintenance_watchlist'))->toBe([]);
});

it('gates each section independently', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create(['organization_id' => $organization->id]);
    $lease = Lease::factory()->for($unit)->create(['organization_id' => $organization->id]);
    $payment = Payment::factory()->for($lease)->create([
        'organization_id' => $organization->id,
        'status' => 'succeeded',
        'amount' => 1200,
    ]);

    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->givePermissionTo('reports.view');
    $user->givePermissionTo('payments.view');
    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $response = $this->withToken($issued->plainTextToken)
        ->getJson('/api/v1/dashboard/summary')->assertOk();

    expect($response->json('data.recent_payments'))->not->toBeNull()
        ->and($response->json('data.recent_payments.0.id'))->toBe($payment->id)
        ->and($response->json('data.recent_payments.0.amount'))->toBe('1200.00')
        ->and($response->json('data.rent_approval_queue'))->toBeNull()
        ->and($response->json('data.activity_feed'))->toBeNull()
        ->and($response->json('data.maintenance_watchlist'))->toBeNull();
});

it('limits bounded sections to five rows in deterministic order', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create(['organization_id' => $organization->id]);
    $lease = Lease::factory()->for($unit)->create(['organization_id' => $organization->id]);

    for ($amount = 100; $amount <= 600; $amount += 100) {
        $payment = Payment::factory()->for($lease)->create([
            'organization_id' => $organization->id,
            'status' => 'succeeded',
            'amount' => $amount,
        ]);
        $payment->forceFill(['created_at' => now()->subMinutes(7 - ($amount / 100))])->save();
    }

    [$token] = dashboardStaff($organization);
    $response = $this->withToken($token)->getJson('/api/v1/dashboard/summary')->assertOk();

    expect($response->json('data.recent_payments'))->toHaveCount(5)
        ->and($response->json('data.recent_payments.0.amount'))->toBe('600.00')
        ->and($response->json('data.recent_payments.4.amount'))->toBe('200.00');
});

it('uses the organization currency override and stays read-only', function () {
    $organization = Organization::factory()->create([
        'settings' => ['currency' => 'USD'],
    ]);
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create(['organization_id' => $organization->id]);
    $lease = Lease::factory()->for($unit)->create([
        'organization_id' => $organization->id,
        'status' => 'draft',
    ]);

    [$token] = dashboardStaff($organization);
    $response = $this->withToken($token)->getJson('/api/v1/dashboard/summary')->assertOk();

    expect($response->json('data.currency'))->toBe('USD')
        ->and($lease->fresh()->status)->toBe('draft');
});
