<?php

use App\Enums\InvitationStatus;
use App\Enums\LeaseRenterRole;
use App\Enums\RenterProfileStatus;
use App\Enums\TenancyAccessStatus;
use App\Models\Document;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\MaintenanceRequest;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\RenterAuditLog;
use App\Models\Tenant;
use App\Models\Unit;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

function portalSetup(): array
{
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create(['status' => 'active']);
    $tenant = Tenant::create([
        'name' => 'Portal Renter', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);
    $profile = OrganizationRenter::create([
        'organization_id' => $organization->id,
        'name' => $tenant->name, 'email' => $tenant->email, 'phone' => '555',
        'status' => RenterProfileStatus::LINKED,
    ]);
    $profile->tenant_id = $tenant->id;
    $profile->save();
    LeaseRenter::factory()->for($lease)->for($profile, 'profile')->create([
        'renter_role' => LeaseRenterRole::PRIMARY,
        'invitation_status' => InvitationStatus::ACCEPTED,
        'tenancy_access_status' => TenancyAccessStatus::ACTIVE,
        'effective_from' => now()->subMonth(),
    ]);

    return [$organization, $property, $unit, $lease, $tenant];
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake();
});

it('shows dashboard and my rentals scoped to the tenant', function () {
    [, , , $lease, $tenant] = portalSetup();
    RentCharge::factory()->for($lease)->create(['amount_due' => 1000, 'amount_paid' => 0, 'status' => 'pending']);

    $this->withToken($tenant->createToken('renter')->plainTextToken)
        ->getJson('/api/v1/renter/dashboard')->assertOk()
        ->assertJsonPath('data.outstanding_dues', '1000.00')
        ->assertJsonPath('data.leases.0.id', $lease->id);

    $this->getJson('/api/v1/renter/leases')->assertOk()->assertJsonPath('data.0.id', $lease->id);
});

it('shows ledger and payment history for an authorized lease only', function () {
    [, , , $lease, $tenant] = portalSetup();
    RentCharge::factory()->for($lease)->create(['amount_due' => 500, 'amount_paid' => 200, 'status' => 'partial']);

    $this->withToken($tenant->createToken('renter')->plainTextToken)
        ->getJson("/api/v1/renter/leases/{$lease->id}/ledger")
        ->assertOk()->assertJsonPath('data.balance_due', '300.00');

    $this->getJson('/api/v1/renter/payments')->assertOk();
});

it('serves lease documents through a short-lived signed url', function () {
    [, , , $lease, $tenant] = portalSetup();
    Storage::put('documents/lease.pdf', 'pdf-content');
    $document = Document::factory()->for($lease)->create([
        'path' => 'documents/lease.pdf', 'name' => 'lease.pdf',
    ]);

    $token = $tenant->createToken('renter')->plainTextToken;
    $this->withToken($token)->getJson("/api/v1/renter/leases/{$lease->id}/documents")
        ->assertOk()->assertJsonPath('data.0.name', 'lease.pdf');

    $response = $this->withToken($token)
        ->getJson("/api/v1/renter/documents/{$document->id}/download")->assertOk();
    $url = $response->json('data.url');

    $this->get($url)->assertOk();
    expect(RenterAuditLog::where('event_type', 'document.accessed')->exists())->toBeTrue();
});

it('lets a renter create a maintenance request and comment on it', function () {
    [, , $unit, , $tenant] = portalSetup();
    $this->withToken($tenant->createToken('renter')->plainTextToken);

    $created = $this->postJson('/api/v1/renter/maintenance-requests', [
        'unit_id' => $unit->id, 'title' => 'Leaky tap', 'description' => 'Kitchen tap leaks',
        'category' => 'plumbing', 'priority' => 'high',
    ])->assertCreated();
    $id = $created->json('data.id');

    expect(MaintenanceRequest::findOrFail($id)->reported_by_tenant_id)->toBe($tenant->id);

    $this->postJson("/api/v1/renter/maintenance-requests/{$id}/comment", ['body' => 'Still leaking'])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Still leaking');

    $this->getJson('/api/v1/renter/maintenance-requests')->assertOk()
        ->assertJsonPath('data.0.title', 'Leaky tap');
});
