<?php

use App\Enums\PaymentStatus;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\PaymentSession;
use App\Models\Property;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

function sslTokenFor(Organization $organization): array
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return [$issued->plainTextToken, $user];
}

function sslFixture(): array
{
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();

    return [$organization, $lease];
}

function sslTenant(): Tenant
{
    return Tenant::create([
        'name' => 'SSL Renter', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    config()->set('sslcommerz.test_mode', true);
    config()->set('sslcommerz.store_id', 'testbox');
    config()->set('sslcommerz.store_password', 'qwerty');
    config()->set('sslcommerz.callbacks', [
        'success' => 'https://app.test/pay/success',
        'fail' => 'https://app.test/pay/fail',
        'cancel' => 'https://app.test/pay/cancel',
        'ipn' => 'https://api.test/api/v1/webhooks/sslcommerz/ipn',
    ]);
    Http::preventStrayRequests();
});

it('creates a local session before returning the hosted redirect URL', function () {
    Http::fake([
        'sandbox.sslcommerz.com/gwprocess/v4/api.php*' => Http::response([
            'status' => 'SUCCESS',
            'sessionkey' => 'SESS-1',
            'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay?SESSIONKEY=SESS-1',
            'storeLogo' => 'https://sandbox.sslcommerz.com/logo.png',
        ]),
    ]);

    [$organization, $lease] = sslFixture();
    [$token, $user] = sslTokenFor($organization);

    $response = $this->withToken($token)->postJson('/api/v1/payments/sslcommerz/session', [
        'lease_id' => $lease->id,
        'amount' => '100.00',
        'method' => 'bkash',
        'paid_by_user_id' => $user->id,
    ])->assertCreated()
        ->assertJsonPath('data.status', PaymentSession::PENDING)
        ->assertJsonPath('data.session_key', 'SESS-1')
        ->assertJsonPath('data.redirect_url', 'https://sandbox.sslcommerz.com/pay?SESSIONKEY=SESS-1');

    $session = PaymentSession::findOrFail($response->json('data.id'));
    expect($session->channel)->toBe('bkash')
        ->and($session->sessionkey)->toBe('SESS-1');

    Http::assertSent(function ($request) use ($user): bool {
        return $request->url() === 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            && $request['total_amount'] === '100.00'
            && $request['value_d'] === (string) $user->id
            && $request['product_profile'] === 'non-physical-goods';
    });
});

it('rejects amounts outside the SSLCommerz range', function () {
    [$organization, $lease] = sslFixture();
    [$token, $user] = sslTokenFor($organization);

    $this->withToken($token)->postJson('/api/v1/payments/sslcommerz/session', [
        'lease_id' => $lease->id,
        'amount' => '5.00',
        'method' => 'sslcommerz',
        'paid_by_user_id' => $user->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['amount']);

    expect(PaymentSession::count())->toBe(0);
});

it('validates IPN through the validation API and allocates exactly once', function () {
    $session = PaymentSession::factory()->create(['amount' => '100.00']);

    Http::fake([
        'sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
            'status' => 'VALID',
            'tran_id' => $session->tran_id,
            'val_id' => 'VAL-1',
            'bank_tran_id' => 'BANK-1',
            'currency_amount' => '100.00',
            'currency_type' => 'BDT',
            'risk_level' => '0',
        ]),
    ]);

    $payload = [
        'status' => 'VALID',
        'tran_id' => $session->tran_id,
        'val_id' => 'VAL-1',
        'amount' => '100.00',
        'currency' => 'BDT',
    ];

    $this->postJson('/api/v1/webhooks/sslcommerz/ipn', $payload)
        ->assertOk()->assertJsonPath('data.status', PaymentSession::VALID);
    $this->postJson('/api/v1/webhooks/sslcommerz/ipn', $payload)->assertOk();

    expect(Payment::where('meta->ssl_tran_id', $session->tran_id)->count())->toBe(1)
        ->and($session->fresh()->status)->toBe(PaymentSession::VALID)
        ->and($session->fresh()->allocated_at)->not->toBeNull();
});

it('holds risky payments and ignores mismatched amounts', function () {
    $risky = PaymentSession::factory()->create(['amount' => '200.00']);
    Http::fake([
        'sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
            'status' => 'VALID', 'tran_id' => $risky->tran_id, 'val_id' => 'VAL-R',
            'currency_amount' => '200.00', 'currency_type' => 'BDT', 'risk_level' => '1',
        ]),
    ]);

    $this->postJson('/api/v1/webhooks/sslcommerz/ipn', [
        'status' => 'VALID', 'tran_id' => $risky->tran_id, 'val_id' => 'VAL-R',
        'amount' => '200.00', 'currency' => 'BDT',
    ])->assertOk();

    expect($risky->fresh()->status)->toBe(PaymentSession::RISK_HOLD)
        ->and(Payment::count())->toBe(0);

    Http::fake([
        'sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
            'status' => 'VALID', 'tran_id' => $risky->tran_id, 'val_id' => 'VAL-R',
            'currency_amount' => '999.00', 'currency_type' => 'BDT', 'risk_level' => '0',
        ]),
    ]);

    $this->postJson('/api/v1/webhooks/sslcommerz/ipn', [
        'status' => 'VALID', 'tran_id' => $risky->tran_id, 'val_id' => 'VAL-R',
        'amount' => '999.00', 'currency' => 'BDT',
    ])->assertOk()->assertJsonPath('data.received', false);

    expect(Payment::count())->toBe(0);
});

it('treats success redirects as advisory and fail redirects as terminal', function () {
    $session = PaymentSession::factory()->create();

    $this->get('/api/v1/webhooks/sslcommerz/success?tran_id='.$session->tran_id)
        ->assertOk()->assertJsonPath('data.status', 'VALID');
    expect($session->fresh()->status)->toBe(PaymentSession::PENDING);

    $this->get('/api/v1/webhooks/sslcommerz/cancel?tran_id='.$session->tran_id)
        ->assertOk()->assertJsonPath('data.status', 'CANCELLED');
    expect($session->fresh()->status)->toBe(PaymentSession::CANCELLED);
});

it('reconciles pending sessions from the transaction query API', function () {
    $session = PaymentSession::factory()->create([
        'amount' => '300.00',
        'sessionkey' => 'SESS-R',
    ]);

    Http::fake([
        'sandbox.sslcommerz.com/validator/api/merchantTransIDvalidationAPI.php*' => Http::response([
            'APIConnect' => 'DONE',
            'status' => 'VALID',
            'tran_id' => $session->tran_id,
            'val_id' => 'VAL-2',
            'bank_tran_id' => 'BANK-2',
            'currency_amount' => '300.00',
            'currency_type' => 'BDT',
            'risk_level' => '0',
        ]),
    ]);

    $this->artisan('payments:reconcile-sslcommerz')->assertExitCode(0);

    expect(Payment::where('meta->ssl_tran_id', $session->tran_id)->count())->toBe(1)
        ->and($session->fresh()->status)->toBe(PaymentSession::VALID);
});

it('initiates a refund and applies it exactly once when completed', function () {
    [$organization, $lease] = sslFixture();
    [$token] = sslTokenFor($organization);

    $payment = Payment::factory()->for($lease)->for($organization, 'organization')->create([
        'status' => PaymentStatus::SUCCEEDED,
        'amount' => '500.00',
        'meta' => ['gateway' => 'sslcommerz', 'ssl_tran_id' => 'SSL-X', 'bank_tran_id' => 'BANK-X'],
    ]);

    Http::fake([
        'sandbox.sslcommerz.com/validator/api/merchantTransIDvalidationAPI.php*' => Http::sequence()
            ->push(['APIConnect' => 'DONE', 'status' => 'success', 'refund_ref_id' => 'REFUND-1'])
            ->push(['APIConnect' => 'DONE', 'status' => 'refunded', 'refund_ref_id' => 'REFUND-1'])
            ->push(['APIConnect' => 'DONE', 'status' => 'refunded', 'refund_ref_id' => 'REFUND-1']),
    ]);

    $this->withToken($token)->postJson("/api/v1/payments/{$payment->id}/refunds", [
        'amount' => '50.00',
        'remarks' => 'Tenant request',
    ])->assertCreated()->assertJsonPath('data.status', PaymentRefund::PROCESSING);

    $refund = PaymentRefund::firstOrFail();
    expect($refund->refund_ref_id)->toBe('REFUND-1');

    $this->artisan('payments:refresh-sslcommerz-refunds')->assertExitCode(0);
    $this->artisan('payments:refresh-sslcommerz-refunds')->assertExitCode(0);

    expect(Payment::where('meta->refund_ref_id', 'REFUND-1')->count())->toBe(1)
        ->and($refund->fresh()->status)->toBe(PaymentRefund::REFUNDED);
});

it('publishes gateway selection and scopes refunds to the active organization', function () {
    [$organization, $lease] = sslFixture();
    [$token] = sslTokenFor($organization);
    $foreignOrganization = Organization::factory()->create();
    $foreignLease = Lease::factory()->for(Unit::factory()->for(
        Property::factory()->for($foreignOrganization)->create()
    )->create())->create();
    $foreignPayment = Payment::factory()->for($foreignLease)->for($foreignOrganization, 'organization')->create([
        'meta' => ['ssl_tran_id' => 'SSL-Y', 'bank_tran_id' => 'BANK-Y'],
    ]);

    $this->withToken($token)->getJson('/api/v1/payment-methods')->assertOk()
        ->assertJsonPath('data.4.value', 'sslcommerz')
        ->assertJsonPath('data.4.gateway', 'sslcommerz')
        ->assertJsonPath('data.2.gateway', 'sslcommerz')
        ->assertJsonPath('data.5.gateway', 'stripe');

    $this->withToken($token)->postJson("/api/v1/payments/{$foreignPayment->id}/refunds", [
        'amount' => '10.00', 'remarks' => 'Cross org',
    ])->assertNotFound();

    $tenant = sslTenant();
    $lease->attachTenant($tenant, true);
    $this->app['auth']->forgetGuards();

    Http::fake([
        'sandbox.sslcommerz.com/gwprocess/v4/api.php*' => Http::response([
            'status' => 'SUCCESS', 'sessionkey' => 'SESS-T',
            'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay?SESSIONKEY=SESS-T',
        ]),
    ]);

    $this->withToken($tenant->createToken('renter')->plainTextToken)
        ->postJson('/api/v1/renter/payments/sslcommerz/session', [
            'lease_id' => $lease->id, 'amount' => '150.00', 'method' => 'nagad',
        ])->assertCreated()->assertJsonPath('data.session_key', 'SESS-T');
});
