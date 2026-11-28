<?php

use App\Enums\InvitationStatus;
use App\Models\Document;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\OrganizationRenter;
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

function categoryTokenFor(Organization $organization): string
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

function categoryTenant(string $name): Tenant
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

it('publishes categories and keeps NID out of every serialized profile', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $lease = Lease::factory()->for(Unit::factory()->for($property)->create())->create();
    $tenant = categoryTenant('NID Tenant');
    $lease->attachTenant($tenant, true);
    $profile = OrganizationRenter::where('tenant_id', $tenant->id)->firstOrFail();
    $profile->update(['nid' => 'NID-123456']);

    $this->withToken(categoryTokenFor($organization))
        ->getJson('/api/v1/document-categories')->assertOk()
        ->assertJsonPath('data.1.value', 'tenant')
        ->assertJsonPath('data.2.value', 'property');

    $response = $this->withToken(categoryTokenFor($organization))
        ->getJson("/api/v1/organizations/{$organization->id}/renters")->assertOk();

    expect($response->json('data.0'))->not->toHaveKey('nid')
        ->and($profile->fresh()->nid)->toBe('NID-123456')
        ->and($profile->fresh()->toArray())->not->toHaveKey('nid');
});

it('isolates tenant and property document categories and logs access', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $lease = Lease::factory()->for(Unit::factory()->for($property)->create())->create();
    $tenant = categoryTenant('Doc Tenant');
    $lease->attachTenant($tenant, true);
    $profile = OrganizationRenter::where('tenant_id', $tenant->id)->firstOrFail();
    $token = categoryTokenFor($organization);

    $this->withToken($token)->postJson("/api/v1/organizations/{$organization->id}/renters/{$profile->id}/documents", [
        'file' => UploadedFile::fake()->create('tenant.pdf', 10, 'application/pdf'),
    ])->assertCreated()->assertJsonPath('data.category', 'tenant');

    $this->withToken($token)->postJson("/api/v1/properties/{$property->id}/documents", [
        'file' => UploadedFile::fake()->create('property.pdf', 10, 'application/pdf'),
    ])->assertCreated()->assertJsonPath('data.category', 'property');

    Document::create([
        'organization_id' => $organization->id,
        'lease_id' => $lease->id,
        'category' => 'lease',
        'name' => 'lease.pdf',
        'path' => 'documents/lease.pdf',
    ]);

    $this->withToken($token)->getJson("/api/v1/organizations/{$organization->id}/renters/{$profile->id}/documents")
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.category', 'tenant');
    $this->withToken($token)->getJson("/api/v1/properties/{$property->id}/documents")
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.category', 'property');

    $renterToken = $tenant->createToken('renter')->plainTextToken;
    $this->withToken($renterToken)->getJson('/api/v1/renter/documents/tenant')
        ->assertOk()->assertJsonCount(1, 'data');
    $this->withToken($renterToken)->getJson("/api/v1/renter/properties/{$property->id}/documents")
        ->assertOk()->assertJsonCount(1, 'data');
});

it('denies a signed document URL once the renter membership is revoked', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $lease = Lease::factory()->for(Unit::factory()->for($property)->create())->create();
    $tenant = categoryTenant('Revoked Tenant');
    $lease->attachTenant($tenant, true);
    $profile = OrganizationRenter::where('tenant_id', $tenant->id)->firstOrFail();

    Document::create([
        'organization_id' => $organization->id,
        'organization_renter_id' => $profile->id,
        'category' => 'tenant',
        'name' => 'tenant.pdf',
        'path' => 'documents/tenant.pdf',
    ]);
    Storage::put('documents/tenant.pdf', 'private');

    $token = $tenant->createToken('renter')->plainTextToken;
    $url = $this->withToken($token)->getJson('/api/v1/renter/documents/tenant')
        ->assertOk()->json('data.0.id');
    $url = $this->withToken($token)->getJson("/api/v1/renter/scoped-documents/{$url}/download")
        ->assertOk()->json('data.url');

    $this->get($url)->assertOk();
    expect(RenterAuditLog::where('event_type', 'document.accessed')->exists())->toBeTrue();

    $membership = $profile->leaseRenters()->firstOrFail();
    $membership->update(['invitation_status' => InvitationStatus::DECLINED]);
    $this->get($url)->assertNotFound();
});
