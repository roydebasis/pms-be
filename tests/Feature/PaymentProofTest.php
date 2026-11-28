<?php

use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RenterAuditLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

function proofTokenFor(Organization $organization): array
{
    $user = User::factory()->create();
    $membership = OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return [$issued->plainTextToken, $membership, $user];
}

function proofTenant(string $name): Tenant
{
    return Tenant::create([
        'name' => $name,
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

it('publishes the config-driven method catalogue and rejects unknown methods', function () {
    $organization = Organization::factory()->create();
    [$token, , $user] = proofTokenFor($organization);
    $unit = Unit::factory()->for(Property::factory()->for($organization)->create())->create();
    $lease = Lease::factory()->for($unit)->create();

    $this->withToken($token)->getJson('/api/v1/payment-methods')->assertOk()
        ->assertJsonPath('data.1.value', 'bank_transfer')
        ->assertJsonPath('data.2.value', 'bkash')
        ->assertJsonPath('data.3.value', 'nagad');
    // Guard separation: a staff token cannot reach the renter surface.
    $this->withToken($token)->getJson('/api/v1/renter/payment-methods')->assertUnauthorized();

    $this->withToken($token)->postJson('/api/v1/payments', [
        'lease_id' => $lease->id,
        'amount' => '100.00',
        'method' => 'crypto',
        'paid_by_user_id' => $user->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['method']);
});

it('gives staff a proof URL that stops working when access is revoked', function () {
    $organization = Organization::factory()->create();
    [$token, $membership, $user] = proofTokenFor($organization);
    $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
    $payment = Payment::factory()->for($lease)->for($organization, 'organization')->create([
        'paid_by_user_id' => $user->id,
    ]);

    $this->withToken($token)->postJson("/api/v1/payments/{$payment->id}/proof", [
        'file' => UploadedFile::fake()->create('proof.pdf', 10, 'application/pdf'),
    ])->assertCreated()->assertJsonPath('data.original_name', 'proof.pdf');

    $url = $this->withToken($token)->getJson("/api/v1/payments/{$payment->id}/proof")
        ->assertOk()->json('data.url');

    $this->get($url)->assertOk();
    $membership->update(['is_active' => false]);
    $this->get($url)->assertNotFound();

    $audit = RenterAuditLog::where('event_type', 'payment_proof.uploaded')->firstOrFail();
    expect($audit->meta)->not->toHaveKey('path')->and($audit->meta)->toHaveKey('proof_id');
});

it('limits renter proofs to the payer and rechecks signed URLs', function () {
    $organization = Organization::factory()->create();
    $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
    $payer = proofTenant('Payer');
    $other = proofTenant('Other');
    $lease->attachTenant($payer, true);
    $lease->attachTenant($other);

    $payment = Payment::factory()->for($lease)->for($organization, 'organization')->create([
        'paid_by_tenant_id' => $payer->id,
        'paid_by_user_id' => null,
    ]);

    $payerToken = $payer->createToken('renter')->plainTextToken;
    $this->withToken($payerToken)->postJson("/api/v1/renter/payments/{$payment->id}/proof", [
        'file' => UploadedFile::fake()->create('proof.png', 10, 'image/png'),
    ])->assertCreated();

    $url = $this->withToken($payerToken)->getJson("/api/v1/renter/payments/{$payment->id}/proof")
        ->assertOk()->json('data.url');

    $this->get($url)->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($other->createToken('renter')->plainTextToken)
        ->getJson("/api/v1/renter/payments/{$payment->id}/proof")->assertNotFound();
});
