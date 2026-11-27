<?php

use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Shared\Contracts\PaymentGateway;
use Database\Seeders\PermissionSeeder;
use Tests\TestCase;

uses(TestCase::class);

function stripeLease(Organization $organization): Lease
{
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();

    return Lease::factory()->for($unit)->create();
}

function stripeToken(Organization $organization): string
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

it('creates a payment intent through the gateway contract', function () {
    $organization = Organization::factory()->create();
    $lease = stripeLease($organization);
    $gateway = $this->mock(PaymentGateway::class);
    $gateway->shouldReceive('createIntent')
        ->once()
        ->with(25000, 'BDT', Mockery::on(fn ($meta) => $meta['lease_id'] === $lease->id))
        ->andReturn(['id' => 'pi_123', 'client_secret' => 'pi_123_secret']);
    $this->withToken(stripeToken($organization));

    $this->postJson('/api/v1/payments/intent', [
        'lease_id' => $lease->id, 'amount' => 250, 'paid_by_user_id' => User::first()->id,
    ])->assertOk()->assertJsonPath('data.payment_intent_id', 'pi_123')
        ->assertJsonPath('data.client_secret', 'pi_123_secret');
});

it('verifies webhook signatures and records an event only once', function () {
    config(['services.stripe.webhook_secret' => 'whsec_test']);
    $organization = Organization::factory()->create();
    $lease = stripeLease($organization);
    $payer = User::factory()->create();
    $payload = json_encode([
        'id' => 'evt_1',
        'type' => 'payment_intent.succeeded',
        'data' => ['object' => [
            'id' => 'pi_abc',
            'object' => 'payment_intent',
            'amount' => 25000,
            'amount_received' => 25000,
            'currency' => 'bdt',
            'metadata' => ['lease_id' => (string) $lease->id, 'paid_by_user_id' => (string) $payer->id],
        ]],
    ]);
    $timestamp = time();
    $signature = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

    $first = $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json',
    ], $payload);
    $first->assertOk();

    $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    expect(Payment::where('stripe_payment_intent_id', 'pi_abc')->count())->toBe(1);

    $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => 't=1,v1=bad', 'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertStatus(400);
});
