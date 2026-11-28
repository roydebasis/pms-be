<?php

use App\Actions\GenerateRentChargeAction;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\Tenant;
use App\Models\Unit;
use App\Modules\Localization\Money;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('defaults to BDT and honors only valid per-organization overrides', function () {
    $money = app(Money::class);
    $organization = Organization::factory()->create();

    expect($money->currencyFor($organization))->toBe('BDT');

    $organization->update(['settings' => ['currency' => 'USD']]);
    expect($money->currencyFor($organization))->toBe('USD');

    $organization->update(['settings' => ['currency' => 'usd']]);
    expect($money->currencyFor($organization))->toBe('BDT');
});

it('applies VAT only when enabled and stores it on generated charges', function () {
    config()->set('localization.vat.enabled', true);
    config()->set('localization.vat.rate', 10);

    $organization = Organization::factory()->create(['settings' => ['currency' => 'USD']]);
    $money = app(Money::class);
    expect($money->vat('100.00', $organization))->toBe(['rate' => '10.00', 'amount' => '10.00']);

    $unit = Unit::factory()->for(Property::factory()->for($organization)->create())->create();
    $lease = Lease::factory()->for($unit)->create([
        'monthly_rent' => 100,
        'rent_due_day' => 1,
    ]);

    $charge = app(GenerateRentChargeAction::class)->execute(
        $lease,
        now()->parse('2026-12-01'),
        now()->parse('2026-12-31'),
    );

    expect($charge->currency)->toBe('USD')
        ->and($charge->vat_rate)->toBe('10.00')
        ->and($charge->vat_amount)->toBe('10.00')
        ->and($charge->balanceDue())->toBe(110.0);

    config()->set('localization.vat.enabled', false);
    expect($money->vat('100.00', $organization))->toBe(['rate' => '0.00', 'amount' => '0.00']);
});

it('keeps ISO API dates while formatting UI dates from config', function () {
    $money = app(Money::class);
    $date = now()->parse('2026-12-01');

    expect($money->apiDate($date))->toBe('2026-12-01')
        ->and($money->uiDate($date))->toBe('01 Dec 2026');
});

it('never mixes currencies in a tenant balance', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();
    $tenant = Tenant::create([
        'name' => 'Balance Tenant', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);
    $lease->attachTenant($tenant, true);

    RentCharge::create([
        'organization_id' => $organization->id,
        'lease_id' => $lease->id,
        'period_start' => '2026-12-01',
        'period_end' => '2026-12-31',
        'due_date' => '2026-12-01',
        'amount_due' => '999.00',
        'currency' => 'USD',
        'status' => 'pending',
    ]);

    $this->withToken($tenant->createToken('renter')->plainTextToken)
        ->getJson("/api/v1/renter/leases/{$lease->id}/ledger")
        ->assertOk()
        ->assertJsonPath('data.currency', 'BDT')
        ->assertJsonPath('data.balance_due', '0.00')
        ->assertJsonCount(0, 'data.charges');
});
