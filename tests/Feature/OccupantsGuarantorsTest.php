<?php

use App\Models\Lease;
use App\Models\LeaseOccupant;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\RenterAuditLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

uses(TestCase::class);

function participantsAdminToken(Organization $organization): string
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

it('manages occupants without creating renter accounts or exposing identity numbers', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();
    $tenantsBefore = Tenant::count();
    $this->withToken(participantsAdminToken($organization));

    $created = $this->postJson("/api/v1/leases/{$lease->id}/occupants", [
        'name' => 'Spouse', 'phone' => '555-0100', 'relationship' => 'spouse',
        'identity_document_type' => 'nid', 'identity_document_number' => 'NID-12345',
    ])->assertCreated();
    $id = $created->json('data.id');

    expect($created->json('data'))->not->toHaveKey('identity_document_number')
        ->and(Tenant::count())->toBe($tenantsBefore);

    $this->getJson("/api/v1/leases/{$lease->id}/occupants")->assertOk()
        ->assertJsonPath('data.0.name', 'Spouse')
        ->assertJsonMissing(['identity_document_number' => 'NID-12345']);

    $document = $this->getJson("/api/v1/leases/{$lease->id}/occupants/{$id}/document")
        ->assertOk()->assertJsonPath('data.document_number', 'NID-12345');

    expect(RenterAuditLog::where('event_type', 'occupant.document_viewed')->exists())->toBeTrue();

    $this->putJson("/api/v1/leases/{$lease->id}/occupants/{$id}", ['name' => 'Updated Spouse'])
        ->assertOk()->assertJsonPath('data.name', 'Updated Spouse');
    $this->deleteJson("/api/v1/leases/{$lease->id}/occupants/{$id}")->assertOk();

    expect(RenterAuditLog::whereIn('event_type', ['occupant.created', 'occupant.updated', 'occupant.deleted'])->count())->toBe(3);
});

it('manages guarantors with portal access off by default', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();
    $this->withToken(participantsAdminToken($organization));

    $created = $this->postJson("/api/v1/leases/{$lease->id}/guarantors", [
        'name' => 'Parent', 'email' => 'parent@example.test',
    ])->assertCreated()->assertJsonPath('data.portal_access', false);
    $id = $created->json('data.id');

    $this->getJson("/api/v1/leases/{$lease->id}/guarantors")->assertOk()->assertJsonPath('data.0.name', 'Parent');
    $this->putJson("/api/v1/leases/{$lease->id}/guarantors/{$id}", ['portal_access' => true])
        ->assertOk()->assertJsonPath('data.portal_access', true);
    $this->deleteJson("/api/v1/leases/{$lease->id}/guarantors/{$id}")->assertOk();
});

it('rejects occupant ids from another lease', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();
    $otherLease = Lease::factory()->for($unit)->create();
    $occupant = LeaseOccupant::factory()->for($otherLease)->create();
    $this->withToken(participantsAdminToken($organization));

    $this->getJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}")->assertNotFound();
});

describe('occupant identity document', function () {
    beforeEach(function () {
        Storage::fake('local');
    });

    it('uploads a pdf and exposes metadata without the storage path', function () {
        $organization = Organization::factory()->create();
        $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
        $occupant = LeaseOccupant::factory()->for($lease)->create();
        $this->withToken(participantsAdminToken($organization));

        $response = $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", [
            'file' => UploadedFile::fake()->create('nid.pdf', 10, 'application/pdf'),
        ])->assertCreated();

        $metadata = $response->json('data.identity_document');
        expect($metadata['original_name'])->toBe('nid.pdf')
            ->and($metadata['mime'])->toBe('application/pdf')
            ->and($metadata['size'])->toBeGreaterThan(0);

        $occupant->refresh();
        expect($occupant->identity_document_path)->toStartWith('occupant-documents/'.$organization->id.'/');
        Storage::assertExists($occupant->identity_document_path);
        expect($response->json('data'))->not->toHaveKey('identity_document_path');

        $audit = RenterAuditLog::where('event_type', 'occupant.identity_document_uploaded')->firstOrFail();
        expect($audit->meta)->not->toHaveKey('path')->and($audit->meta)->toHaveKey('occupant_id');
    });

    it('accepts images and removes the previous file on replacement', function () {
        $organization = Organization::factory()->create();
        $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
        $occupant = LeaseOccupant::factory()->for($lease)->create();
        $this->withToken(participantsAdminToken($organization));

        $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", [
            'file' => UploadedFile::fake()->image('passport.jpg'),
        ])->assertCreated();

        $firstPath = $occupant->fresh()->identity_document_path;
        Storage::assertExists($firstPath);

        $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", [
            'file' => UploadedFile::fake()->image('birth-certificate.png'),
        ])->assertCreated()->assertJsonPath('data.identity_document.original_name', 'birth-certificate.png');

        $secondPath = $occupant->fresh()->identity_document_path;
        expect($secondPath)->not->toBe($firstPath);
        Storage::assertMissing($firstPath);
        Storage::assertExists($secondPath);
    });

    it('returns a signed url that stops working when membership is revoked', function () {
        $organization = Organization::factory()->create();
        $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
        $occupant = LeaseOccupant::factory()->for($lease)->create();
        $membership = OrganizationMembership::factory()->for(User::factory())->for($organization, 'organization')->create();
        $admin = $membership->user;
        $role = Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail();
        $admin->assignRole($role);
        $issued = $admin->createToken('test');
        $issued->accessToken->active_organization_id = $organization->id;
        $issued->accessToken->save();
        $this->withToken($issued->plainTextToken);

        $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", [
            'file' => UploadedFile::fake()->create('nid.pdf', 10, 'application/pdf'),
        ])->assertCreated();

        $url = $this->getJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document")
            ->assertOk()->json('data.url');

        $download = $this->get($url)->assertOk();
        expect($download->headers->get('Content-Disposition'))->toContain('nid.pdf');

        $viewed = RenterAuditLog::where('event_type', 'occupant.identity_document_viewed')->firstOrFail();
        expect($viewed->meta)->toHaveKey('occupant_id')
            ->and($viewed->meta)->toHaveKey('lease_id')
            ->and($viewed->meta)->not->toHaveKey('path');

        $membership->update(['is_active' => false]);
        $this->get($url)->assertNotFound();
        expect(RenterAuditLog::where('event_type', 'occupant.identity_document_viewed')->count())->toBe(1);
    });

    it('rejects invalid files with 422', function (string $case) {
        $organization = Organization::factory()->create();
        $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
        $occupant = LeaseOccupant::factory()->for($lease)->create();
        $this->withToken(participantsAdminToken($organization));

        $file = match ($case) {
            'missing' => null,
            'type' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
            'size' => UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf'),
        };

        $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", ['file' => $file])
            ->assertUnprocessable()->assertJsonValidationErrors(['file']);
    })->with(['missing', 'type', 'size']);

    it('returns 401 without a token and 403 without the update permission', function () {
        $organization = Organization::factory()->create();
        $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
        $occupant = LeaseOccupant::factory()->for($lease)->create();

        $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", [
            'file' => UploadedFile::fake()->create('nid.pdf', 10, 'application/pdf'),
        ])->assertUnauthorized();

        $viewer = User::factory()->create();
        OrganizationMembership::factory()->for($viewer)->for($organization, 'organization')->create();
        $issued = $viewer->createToken('test');
        $issued->accessToken->active_organization_id = $organization->id;
        $issued->accessToken->save();

        $this->withToken($issued->plainTextToken)
            ->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", [
                'file' => UploadedFile::fake()->create('nid.pdf', 10, 'application/pdf'),
            ])->assertForbidden();
    });

    it('returns 404 for an occupant from another lease and 403 for a tampered signature', function () {
        $organization = Organization::factory()->create();
        $unit = Unit::factory()->for(Property::factory()->for($organization)->create())->create();
        $lease = Lease::factory()->for($unit)->create();
        $otherLease = Lease::factory()->for($unit)->create();
        $occupant = LeaseOccupant::factory()->for($otherLease)->create();
        $this->withToken(participantsAdminToken($organization));

        $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", [
            'file' => UploadedFile::fake()->create('nid.pdf', 10, 'application/pdf'),
        ])->assertNotFound();
        $this->getJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document")->assertNotFound();

        $owned = LeaseOccupant::factory()->for($lease)->create();

        $this->get('/api/v1/occupant-identity-documents/'.$owned->id.'/serve?user_id=1&signature=invalid')
            ->assertForbidden();
    });

    it('returns 404 for an occupant in another organization', function () {
        $organization = Organization::factory()->create();
        $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
        $foreignOrg = Organization::factory()->create();
        $foreignLease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($foreignOrg)->create())->create())->create();
        $foreignOccupant = LeaseOccupant::factory()->for($foreignLease)->create();

        $admin = User::factory()->create();
        OrganizationMembership::factory()->for($admin)->for($organization, 'organization')->create();
        $admin->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());
        $issued = $admin->createToken('test');
        $issued->accessToken->active_organization_id = $organization->id;
        $issued->accessToken->save();
        $this->withToken($issued->plainTextToken);

        $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$foreignOccupant->id}/identity-document", [
            'file' => UploadedFile::fake()->create('nid.pdf', 10, 'application/pdf'),
        ])->assertNotFound();
        $this->getJson("/api/v1/leases/{$lease->id}/occupants/{$foreignOccupant->id}/identity-document")
            ->assertNotFound();

        $signed = URL::temporarySignedRoute('staff.occupant-identity-documents.serve', now()->addMinutes(10), [
            'occupant' => $foreignOccupant->id,
            'user_id' => $admin->id,
        ]);
        $this->get($signed)->assertNotFound();
    });

    it('rejects expired and altered signed urls with 403', function () {
        $organization = Organization::factory()->create();
        $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
        $occupant = LeaseOccupant::factory()->for($lease)->create();

        $admin = User::factory()->create();
        OrganizationMembership::factory()->for($admin)->for($organization, 'organization')->create();
        $admin->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());
        $issued = $admin->createToken('test');
        $issued->accessToken->active_organization_id = $organization->id;
        $issued->accessToken->save();
        $this->withToken($issued->plainTextToken);

        $this->postJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/identity-document", [
            'file' => UploadedFile::fake()->create('nid.pdf', 10, 'application/pdf'),
        ])->assertCreated();

        $expired = URL::temporarySignedRoute('staff.occupant-identity-documents.serve', now()->subMinute(), [
            'occupant' => $occupant->id,
            'user_id' => $admin->id,
        ]);
        $this->get($expired)->assertForbidden();

        $valid = URL::temporarySignedRoute('staff.occupant-identity-documents.serve', now()->addMinutes(10), [
            'occupant' => $occupant->id,
            'user_id' => $admin->id,
        ]);
        $this->get(str_replace('user_id='.$admin->id, 'user_id=99999', $valid))->assertForbidden();
    });
});
