<?php

use App\Actions\InviteRenterAction;
use App\Enums\InvitationStatus;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

function invitationAdminToken(Organization $organization): string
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

it('creates a hashed single-use invitation with a uniform response', function () {
    $organization = Organization::factory()->create();
    $this->withToken(invitationAdminToken($organization));

    $response = $this->postJson('/api/v1/renter-invitations', [
        'name' => 'New Renter', 'email' => 'new@example.test', 'phone' => '555-0100',
    ])->assertCreated();

    expect($response->json('message'))->toBe(InviteRenterAction::UNIFORM_MESSAGE)
        ->and($response->json('data.invitation.status'))->toBe('pending')
        ->and($response->json('data.invitation.invitation_type'))->toBe('new_renter');

    $invitation = RenterInvitation::firstOrFail();
    expect($invitation->invitation_token_hash)->toBe(hash('sha256', $response->json('data.invitation_token')))
        ->and($invitation->invitation_token_hash)->not->toBe($response->json('data.invitation_token'))
        ->and(RenterAuditLog::where('event_type', 'invitation.created')->exists())->toBeTrue();
});

it('types an invitation for an existing global account without revealing it', function () {
    $organization = Organization::factory()->create();
    Tenant::create([
        'name' => 'Known', 'email' => 'known@example.test',
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);
    $this->withToken(invitationAdminToken($organization));

    $response = $this->postJson('/api/v1/renter-invitations', [
        'name' => 'Known', 'email' => 'known@example.test', 'phone' => '555-0100',
    ])->assertCreated();

    expect($response->json('data.invitation.invitation_type'))->toBe('existing_renter')
        ->and($response->json('message'))->toBe(InviteRenterAction::UNIFORM_MESSAGE);
});

it('resend invalidates the old token and cancel only affects pending invitations', function () {
    $organization = Organization::factory()->create();
    $this->withToken(invitationAdminToken($organization));
    $created = $this->postJson('/api/v1/renter-invitations', [
        'name' => 'Renter', 'email' => 'renter@example.test', 'phone' => '555-0100',
    ])->assertCreated();
    $id = $created->json('data.invitation.id');
    $oldHash = RenterInvitation::findOrFail($id)->invitation_token_hash;

    $resent = $this->postJson("/api/v1/renter-invitations/{$id}/resend")->assertOk();
    expect(RenterInvitation::findOrFail($id)->invitation_token_hash)->not->toBe($oldHash)
        ->and($resent->json('data.invitation_token'))->not->toBe($created->json('data.invitation_token'));

    $this->postJson("/api/v1/renter-invitations/{$id}/cancel")->assertOk();
    expect(RenterInvitation::findOrFail($id)->status)->toBe(InvitationStatus::CANCELLED);

    $this->postJson("/api/v1/renter-invitations/{$id}/cancel")->assertStatus(422);
});

it('expires invitations through the scheduled command', function () {
    $organization = Organization::factory()->create();
    $invitation = RenterInvitation::factory()->for($organization)->expired()->create();

    $this->artisan('renter:expire-invitations')->assertSuccessful();

    expect($invitation->fresh()->status)->toBe(InvitationStatus::EXPIRED)
        ->and(RenterAuditLog::where('event_type', 'invitation.expired')->exists())->toBeTrue();
});

it('does not expose another organization invitation or a global renter directory', function () {
    $organization = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $invitation = RenterInvitation::factory()->for($foreign)->create();
    $this->withToken(invitationAdminToken($organization));

    $this->postJson("/api/v1/renter-invitations/{$invitation->id}/cancel")->assertNotFound();
    $this->getJson('/api/v1/renters')->assertNotFound();
});
