<?php

use App\Enums\PaymentStatus;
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
use App\Shared\ApiResponse;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    Route::middleware(['api', 'auth:sanctum', 'resolve.organization', 'check.plan'])
        ->get('/__test/plan', fn () => response()->json(['ok' => true]));
});

it('uses correct payment status labels', function () {
    expect(PaymentStatus::SUCCEEDED->label())->toBe('Paid')
        ->and(PaymentStatus::FAILED->label())->toBe('Failed')
        ->and(PaymentStatus::REFUNDED->label())->toBe('Refunded');
});

it('honours an explicit organization slug and generates one when absent', function () {
    $explicit = Organization::create([
        'name' => 'Explicit Org', 'slug' => 'custom-slug', 'billing_email' => 'explicit@example.test',
    ]);
    $generated = Organization::create([
        'name' => 'Generated Org', 'billing_email' => 'generated@example.test',
    ]);

    expect($explicit->slug)->toBe('custom-slug')
        ->and($generated->slug)->toBe('generated-org');
});

it('defaults error envelopes to an empty errors array', function () {
    $response = ApiResponse::error('Oops', 'VALIDATION_ERROR');

    expect($response->getData(true)['errors'])->toBe([]);
});

it('gates requests by the active organization subscription', function () {
    $active = Organization::factory()->create(['subscription_status' => 'active']);
    $expired = Organization::factory()->create([
        'subscription_status' => 'trialing',
        'trial_ends_at' => now()->subDay(),
    ]);
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($active, 'organization')->create();
    OrganizationMembership::factory()->for($user)->for($expired, 'organization')->create();

    $activeToken = $user->createToken('active');
    $activeToken->accessToken->active_organization_id = $active->id;
    $activeToken->accessToken->save();

    $expiredToken = $user->createToken('expired');
    $expiredToken->accessToken->active_organization_id = $expired->id;
    $expiredToken->accessToken->save();

    $this->withToken($activeToken->plainTextToken)->getJson('/__test/plan')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($expiredToken->plainTextToken)->getJson('/__test/plan')
        ->assertStatus(402)
        ->assertJsonPath('error_code', 'PLAN_EXPIRED');
});

it('denies cross-organization policy access', function () {
    $own = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($own, 'organization')->create();
    $role = Role::where('organization_id', $own->id)->where('name', 'org_admin')->firstOrFail();
    $user->assignRole($role);
    $ownProperty = Property::factory()->for($own)->create();
    $foreignProperty = Property::factory()->for($foreign)->create();

    expect(Gate::forUser($user)->allows('view', $ownProperty))->toBeTrue()
        ->and(Gate::forUser($user)->allows('view', $foreignProperty))->toBeFalse();
});

it('creates factories with consistent organization ids', function () {
    $unit = Unit::factory()->create();
    $lease = Lease::factory()->create();
    $charge = RentCharge::factory()->for($lease)->create();
    $payment = Payment::factory()->for($lease)->create();

    expect($unit->organization_id)->toBe($unit->property->organization_id)
        ->and($lease->organization_id)->toBe($lease->unit->organization_id)
        ->and($charge->organization_id)->toBe($lease->organization_id)
        ->and($payment->organization_id)->toBe($lease->organization_id)
        ->and($payment->currency)->toBe('BDT');
});

it('rejects a duplicate rent charge for the same lease and period', function () {
    $charge = RentCharge::factory()->create();

    expect(fn () => RentCharge::factory()->create([
        'lease_id' => $charge->lease_id,
        'period_start' => $charge->period_start,
    ]))->toThrow(QueryException::class);
});

it('rejects non-positive payments and misallocated charges', function () {
    expect(fn () => Payment::factory()->create(['amount' => 0]))->toThrow(ValidationException::class);

    $charge = RentCharge::factory()->create();
    $otherLease = Lease::factory()->create();

    expect(fn () => Payment::factory()->create([
        'lease_id' => $otherLease->id,
        'rent_charge_id' => $charge->id,
        'organization_id' => $otherLease->organization_id,
    ]))->toThrow(ValidationException::class);
});

it('requires exactly one rent increment value for manual approval', function () {
    expect(fn () => Lease::factory()->create([
        'rent_increment_mode' => 'manual_approval',
        'rent_increment_percent' => 10,
        'rent_increment_flat_amount' => 5000,
    ]))->toThrow(ValidationException::class);

    $valid = Lease::factory()->create([
        'rent_increment_mode' => 'manual_approval',
        'rent_increment_percent' => 10,
    ]);

    expect((float) $valid->rent_increment_percent)->toBe(10.0);
});

it('blocks deleting a lease with financial history and duplicate primaries', function () {
    $lease = Lease::factory()->create();
    RentCharge::factory()->for($lease)->create();

    expect(fn () => $lease->delete())->toThrow(ValidationException::class);

    $cleanLease = Lease::factory()->create();
    $cleanLease->attachTenant(Tenant::create([
        'name' => 'First', 'email' => fake()->unique()->safeEmail(), 'password' => 'password',
    ]), true);

    expect(fn () => $cleanLease->attachTenant(Tenant::create([
        'name' => 'Second', 'email' => fake()->unique()->safeEmail(), 'password' => 'password',
    ]), true))->toThrow(ValidationException::class);
});
