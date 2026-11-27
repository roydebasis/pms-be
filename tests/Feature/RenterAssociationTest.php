<?php

use App\Enums\InvitationStatus;
use App\Enums\RenterProfileStatus;
use App\Enums\TenancyAccessStatus;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\Property;
use App\Models\RenterInvitation;
use App\Models\Tenant;
use App\Models\Unit;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class);

function renterInvitationFor(Organization $organization, string $email, ?Lease $lease = null): array
{
    $profile = OrganizationRenter::where('organization_id', $organization->id)
        ->where('email_normalized', mb_strtolower($email))
        ->first();

    if ($profile === null) {
        $profile = OrganizationRenter::factory()->for($organization)->create([
            'email' => $email, 'status' => RenterProfileStatus::UNLINKED,
        ]);
    }
    $token = Str::random(64);
    $invitation = RenterInvitation::factory()
        ->for($organization)
        ->for($profile, 'profile')
        ->create([
            'email' => $email,
            'email_normalized' => mb_strtolower($email),
            'invitation_token_hash' => hash('sha256', $token),
            'context' => ['organization_name' => $organization->name, 'lease_id' => $lease?->id],
        ]);

    return [$invitation, $token, $profile];
}

function renterLeaseFor(Organization $organization): Lease
{
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();

    return Lease::factory()->for($unit)->create();
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('registers verifies and associates a new renter atomically', function () {
    $organization = Organization::factory()->create();
    $lease = renterLeaseFor($organization);
    [$invitation, $token, $profile] = renterInvitationFor($organization, 'new@example.test', $lease);

    $registered = $this->postJson('/api/v1/renter/auth/register', [
        'token' => $token, 'name' => 'New Renter', 'email' => 'new@example.test',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertCreated();
    $tenantToken = $registered->json('data.token');
    $tenant = Tenant::where('email', 'new@example.test')->firstOrFail();

    expect($tenant->email_verified_at)->toBeNull();

    $this->withToken($tenantToken)->getJson('/api/v1/renter/invitations')->assertOk()
        ->assertJsonPath('data.0.id', $invitation->id);

    $this->withToken($tenantToken)
        ->postJson("/api/v1/renter/invitations/{$invitation->id}/accept", [
            'token' => $token, 'consent' => true,
        ])->assertUnprocessable();

    $this->get($registered->json('data.verification_url'))->assertOk();
    expect($tenant->fresh()->email_verified_at)->not->toBeNull();

    $this->app['auth']->forgetGuards();
    $this->withToken($tenantToken)
        ->postJson("/api/v1/renter/invitations/{$invitation->id}/accept", [
            'token' => $token, 'consent' => true,
        ])->assertOk();

    expect($invitation->fresh()->status)->toBe(InvitationStatus::ACCEPTED)
        ->and($profile->fresh()->tenant_id)->toBe($tenant->id)
        ->and(LeaseRenter::where('lease_id', $lease->id)->first()->tenancy_access_status)->toBe(TenancyAccessStatus::ACTIVE);

    $this->withToken($tenantToken)
        ->postJson("/api/v1/renter/invitations/{$invitation->id}/accept", [
            'token' => $token, 'consent' => true,
        ])->assertNotFound();
});

it('lets an existing verified renter accept or decline explicitly', function () {
    $organization = Organization::factory()->create();
    $tenant = Tenant::create([
        'name' => 'Existing', 'email' => 'existing@example.test',
        'password' => Hash::make('password123'), 'email_verified_at' => now(),
    ]);
    $tenantToken = $tenant->createToken('renter')->plainTextToken;
    [$accepted, $acceptedToken] = renterInvitationFor($organization, 'existing@example.test');

    $this->withToken($tenantToken)
        ->postJson("/api/v1/renter/invitations/{$accepted->id}/accept", [
            'token' => $acceptedToken, 'consent' => true,
        ])->assertOk();
    expect($accepted->fresh()->status)->toBe(InvitationStatus::ACCEPTED);

    [$declined, $declinedToken] = renterInvitationFor($organization, 'existing@example.test');
    $this->withToken($tenantToken)
        ->postJson("/api/v1/renter/invitations/{$declined->id}/decline", [
            'token' => $declinedToken,
        ])->assertOk();
    expect($declined->fresh()->status)->toBe(InvitationStatus::DECLINED);
});

it('rejects an invalid token without revealing account existence', function () {
    $organization = Organization::factory()->create();
    renterInvitationFor($organization, 'hidden@example.test');

    $this->postJson('/api/v1/renter/auth/register', [
        'token' => 'not-a-token', 'name' => 'X', 'email' => 'hidden@example.test',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertNotFound()->assertJsonPath('error_code', 'INVITATION_INVALID');
});
