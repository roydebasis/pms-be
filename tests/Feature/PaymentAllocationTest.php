<?php

use App\Actions\AllocatePaymentAction;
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
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

function paymentLease(Organization $organization): Lease
{
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();

    return Lease::factory()->for($unit)->create();
}

function paymentStaff(Organization $organization): User
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $role = Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail();
    $user->assignRole($role);

    return $user;
}

function paymentToken(Organization $organization): string
{
    $issued = paymentStaff($organization)->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('allocates partial then full payments and tracks overpayment', function () {
    $organization = Organization::factory()->create();
    $lease = paymentLease($organization);
    $charge = RentCharge::factory()->for($lease)->create(['amount_due' => 1000]);
    $staff = paymentStaff($organization);
    $action = app(AllocatePaymentAction::class);

    $action->execute([
        'organization_id' => $organization->id, 'lease_id' => $lease->id,
        'rent_charge_id' => $charge->id, 'amount' => 400, 'method' => 'cash',
        'status' => 'succeeded', 'paid_by_user_id' => $staff->id,
    ]);
    expect($charge->fresh()->status)->toBe('partial')
        ->and((float) $charge->fresh()->amount_paid)->toBe(400.0);

    $second = $action->execute([
        'organization_id' => $organization->id, 'lease_id' => $lease->id,
        'rent_charge_id' => $charge->id, 'amount' => 800, 'method' => 'cash',
        'status' => 'succeeded', 'paid_by_user_id' => $staff->id,
    ]);
    expect($charge->fresh()->status)->toBe('paid')
        ->and((float) $charge->fresh()->amount_paid)->toBe(1000.0)
        ->and((float) $second->meta['unallocated'])->toBe(200.0);
});

it('records a renter-paid payment through the staff API', function () {
    $organization = Organization::factory()->create();
    $lease = paymentLease($organization);
    $tenant = Tenant::create([
        'name' => 'Payer', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);
    $this->withToken(paymentToken($organization));

    $response = $this->postJson('/api/v1/payments', [
        'lease_id' => $lease->id, 'amount' => 500, 'method' => 'bkash',
        'paid_by_tenant_id' => $tenant->id,
    ])->assertCreated()->assertJsonPath('data.currency', 'BDT');

    expect(Payment::findOrFail($response->json('data.id'))->payer()->is($tenant))->toBeTrue();
});

it('rejects a charge from another lease and records refunds as negative rows', function () {
    $organization = Organization::factory()->create();
    $lease = paymentLease($organization);
    $otherLease = paymentLease($organization);
    $charge = RentCharge::factory()->for($otherLease)->create(['amount_due' => 500]);
    $staff = paymentStaff($organization);
    $action = app(AllocatePaymentAction::class);

    expect(fn () => $action->execute([
        'organization_id' => $organization->id, 'lease_id' => $lease->id,
        'rent_charge_id' => $charge->id, 'amount' => 100, 'method' => 'cash',
        'status' => 'succeeded', 'paid_by_user_id' => $staff->id,
    ]))->toThrow(ValidationException::class);

    $action->execute([
        'organization_id' => $organization->id, 'lease_id' => $otherLease->id,
        'rent_charge_id' => $charge->id, 'amount' => 100, 'method' => 'cash',
        'status' => 'succeeded', 'paid_by_user_id' => $staff->id,
    ]);
    $refund = $action->execute([
        'organization_id' => $organization->id, 'lease_id' => $otherLease->id,
        'rent_charge_id' => $charge->id, 'amount' => 50, 'method' => 'cash',
        'status' => 'refunded', 'paid_by_user_id' => $staff->id,
    ]);

    expect((float) $refund->amount)->toBe(-50.0)
        ->and((float) $charge->fresh()->amount_paid)->toBe(50.0);
});
