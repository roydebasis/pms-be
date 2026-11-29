<?php

use App\Enums\InvitationStatus;
use App\Models\Document;
use App\Models\Lease;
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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

uses(TestCase::class);

function leaseDocsStaffToken(Organization $organization): string
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

function leaseDocsTenant(string $name): Tenant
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

it('publishes a config-driven catalogue with visibility', function () {
    $organization = Organization::factory()->create();

    $categories = $this->withToken(leaseDocsStaffToken($organization))
        ->getJson('/api/v1/document-categories')->assertOk()->json('data');

    expect($categories[0]['value'])->toBe('lease')
        ->and($categories[1]['value'])->toBe('tenant')
        ->and($categories[2]['value'])->toBe('property');

    $byValue = collect($categories)->keyBy('value');
    expect($byValue->get('agreement')['visibility'])->toBe('shared')
        ->and($byValue->get('income_proof')['visibility'])->toBe('staff_only')
        ->and($byValue->get('insurance')['label'])->toBe("Renter's insurance");
});

it('uploads multiple typed documents and reports an advisory checklist', function () {
    $organization = Organization::factory()->create();
    $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
    $statusBefore = $lease->status;
    $token = leaseDocsStaffToken($organization);

    foreach (['agreement', 'agreement', 'agreement_addendum', 'income_proof'] as $index => $category) {
        $this->withToken($token)->postJson("/api/v1/leases/{$lease->id}/documents", [
            'category' => $category,
            'file' => UploadedFile::fake()->create($category.$index.'.pdf', 10, 'application/pdf'),
        ])->assertCreated()->assertJsonPath('data.category', $category);
    }

    $this->withToken($token)->getJson("/api/v1/leases/{$lease->id}/documents")
        ->assertOk()->assertJsonCount(4, 'data');

    $checklist = $this->withToken($token)->getJson("/api/v1/leases/{$lease->id}/document-checklist")
        ->assertOk()->json('data');
    $rows = collect($checklist)->keyBy('type');

    $uploadAudit = RenterAuditLog::where('event_type', 'document.uploaded')->firstOrFail();
    expect($uploadAudit->meta)->toHaveKey('document_id')
        ->and($uploadAudit->meta)->toHaveKey('category')
        ->and($uploadAudit->meta)->not->toHaveKey('path');

    expect($rows->get('agreement')['uploaded'])->toBeTrue()
        ->and($rows->get('agreement')['count'])->toBe(2)
        ->and($rows->get('income_proof')['uploaded'])->toBeTrue()
        ->and($rows->get('insurance')['uploaded'])->toBeFalse()
        ->and($lease->fresh()->status)->toBe($statusBefore);
});

it('serves a staff signed url with rechecks and path-free audit', function () {
    $organization = Organization::factory()->create();
    $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
    $membership = OrganizationMembership::factory()->for(User::factory())->for($organization, 'organization')->create();
    $admin = $membership->user;
    $admin->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());
    $issued = $admin->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();
    $this->withToken($issued->plainTextToken);

    $this->postJson("/api/v1/leases/{$lease->id}/documents", [
        'category' => 'agreement',
        'file' => UploadedFile::fake()->create('agreement.pdf', 10, 'application/pdf'),
    ])->assertCreated();
    $document = Document::where('lease_id', $lease->id)->firstOrFail();

    $url = $this->getJson("/api/v1/leases/{$lease->id}/documents/{$document->id}/download")
        ->assertOk()->json('data.url');

    $download = $this->get($url)->assertOk();
    expect($download->headers->get('Content-Disposition'))->toContain('agreement.pdf');

    $audit = RenterAuditLog::where('event_type', 'document.accessed')->firstOrFail();
    expect($audit->meta)->toHaveKey('document_id')
        ->and($audit->meta)->not->toHaveKey('path');

    $this->get(str_replace('user_id='.$admin->id, 'user_id=99999', $url))->assertForbidden();

    $membership->update(['is_active' => false]);
    $this->get($url)->assertNotFound();
});

it('rejects invalid category, mime and oversize files with 422', function (string $case) {
    $organization = Organization::factory()->create();
    $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();

    [$category, $file] = match ($case) {
        'category' => ['unknown_type', UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
        'mime' => ['agreement', UploadedFile::fake()->create('notes.txt', 1, 'text/plain')],
        'size' => ['agreement', UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf')],
    };

    $this->withToken(leaseDocsStaffToken($organization))
        ->postJson("/api/v1/leases/{$lease->id}/documents", ['category' => $category, 'file' => $file])
        ->assertUnprocessable()->assertJsonValidationErrors($case === 'category' ? 'category' : 'file');
})->with(['category', 'mime', 'size']);

it('returns 404 for a document from another lease or organization', function () {
    $organization = Organization::factory()->create();
    $unit = Unit::factory()->for(Property::factory()->for($organization)->create())->create();
    $lease = Lease::factory()->for($unit)->create();
    $otherLease = Lease::factory()->for($unit)->create();
    $foreignDocument = Document::create([
        'organization_id' => $organization->id,
        'lease_id' => $otherLease->id,
        'category' => 'lease',
        'name' => 'other.pdf',
        'path' => 'documents/other.pdf',
    ]);

    // Build the foreign tenant data before a request resolves the active org.
    $foreignOrg = Organization::factory()->create();
    $foreignProperty = Property::factory()->for($foreignOrg)->create();
    $foreignUnit = Unit::factory()->for($foreignProperty)->create();
    $foreignLease = Lease::factory()->for($foreignUnit)->create();
    $foreignOrgDocument = Document::create([
        'organization_id' => $foreignOrg->id,
        'lease_id' => $foreignLease->id,
        'category' => 'lease',
        'name' => 'foreign.pdf',
        'path' => 'documents/foreign.pdf',
    ]);

    $this->withToken(leaseDocsStaffToken($organization));

    $this->getJson("/api/v1/leases/{$lease->id}/documents/{$foreignDocument->id}/download")
        ->assertNotFound();
    $this->getJson("/api/v1/leases/{$lease->id}/documents/{$foreignOrgDocument->id}/download")
        ->assertNotFound();
});

it('hides staff-only documents from renters and rechecks signed urls', function () {
    $organization = Organization::factory()->create();
    $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();
    $tenant = leaseDocsTenant('Checklist Tenant');
    $lease->attachTenant($tenant, true);
    $token = leaseDocsStaffToken($organization);

    foreach (['agreement' => 'agreement.pdf', 'income_proof' => 'income.pdf'] as $category => $name) {
        $this->withToken($token)->postJson("/api/v1/leases/{$lease->id}/documents", [
            'category' => $category,
            'file' => UploadedFile::fake()->create($name, 10, 'application/pdf'),
        ])->assertCreated();
    }

    $renterToken = $tenant->createToken('renter')->plainTextToken;
    $list = $this->withToken($renterToken)->getJson("/api/v1/renter/leases/{$lease->id}/documents")
        ->assertOk()->json('data');
    expect($list)->toHaveCount(1)->and($list[0]['category'])->toBe('agreement');

    $income = Document::where('lease_id', $lease->id)->where('category', 'income_proof')->firstOrFail();
    $this->withToken($renterToken)->getJson("/api/v1/renter/documents/{$income->id}/download")
        ->assertNotFound();

    $otherTenant = leaseDocsTenant('Other Tenant');
    $staffOnlyUrl = URL::temporarySignedRoute('renter.documents.serve', now()->addMinutes(10), [
        'document' => $income->id,
        'tenant_id' => $tenant->id,
    ]);
    $this->get($staffOnlyUrl)->assertNotFound();
    $this->get(str_replace('tenant_id='.$tenant->id, 'tenant_id='.$otherTenant->id, $staffOnlyUrl))
        ->assertForbidden();

    $agreement = Document::where('lease_id', $lease->id)->where('category', 'agreement')->firstOrFail();
    $url = $this->withToken($renterToken)->getJson("/api/v1/renter/documents/{$agreement->id}/download")
        ->assertOk()->json('data.url');
    $this->get($url)->assertOk();
    expect(RenterAuditLog::where('event_type', 'document.accessed')->exists())->toBeTrue();

    $membership = $lease->renters()->firstOrFail();
    $membership->update(['invitation_status' => InvitationStatus::DECLINED]);
    $this->get($url)->assertNotFound();
});

it('returns 401 without a token and 403 without lease permissions', function () {
    $organization = Organization::factory()->create();
    $lease = Lease::factory()->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())->create();

    $this->postJson("/api/v1/leases/{$lease->id}/documents", [
        'file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
    ])->assertUnauthorized();

    $viewer = User::factory()->create();
    OrganizationMembership::factory()->for($viewer)->for($organization, 'organization')->create();
    $issued = $viewer->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $this->withToken($issued->plainTextToken)
        ->postJson("/api/v1/leases/{$lease->id}/documents", [
            'file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ])->assertForbidden();
    $this->withToken($issued->plainTextToken)
        ->getJson("/api/v1/leases/{$lease->id}/document-checklist")->assertForbidden();
});

it('keeps activation advisory when required documents are missing', function () {
    $organization = Organization::factory()->create();
    $lease = Lease::factory()
        ->for(Unit::factory()->for(Property::factory()->for($organization)->create())->create())
        ->create(['status' => 'draft']);

    $this->withToken(leaseDocsStaffToken($organization))
        ->getJson("/api/v1/leases/{$lease->id}/document-checklist")
        ->assertOk()->assertJsonPath('data.4.uploaded', false);

    $this->withToken(leaseDocsStaffToken($organization))
        ->putJson("/api/v1/leases/{$lease->id}", ['status' => 'active'])
        ->assertOk();

    expect($lease->fresh()->status)->toBe('active');
});
