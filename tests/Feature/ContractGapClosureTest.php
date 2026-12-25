<?php

use App\Enums\InvitationStatus;
use App\Models\Lease;
use App\Models\LeaseOccupant;
use App\Models\LeaseRentRevision;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceRequestComment;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\OrganizationRenter;
use App\Models\PlatformAdmin;
use App\Models\Property;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use App\Models\RentIncrementProposal;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Shared\Tenancy\OrganizationContext;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

uses(TestCase::class);

/**
 * @return array{0: string, 1: User}
 */
function gapStaffActor(Organization $organization, string $roleName = 'org_admin'): array
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $role = Role::where('organization_id', $organization->id)->where('name', $roleName)->firstOrFail();
    $user->assignRole($role);

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return [$issued->plainTextToken, $user];
}

function gapMemberToken(Organization $organization): string
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

function gapTenant(array $attributes = []): Tenant
{
    return Tenant::create([
        'name' => $attributes['name'] ?? 'Gap Renter',
        'email' => $attributes['email'] ?? fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'phone' => $attributes['phone'] ?? '555-0100',
        'email_verified_at' => now(),
    ]);
}

function gapLease(Organization $organization, array $attributes = []): Lease
{
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();

    return Lease::factory()->for($unit)->create($attributes);
}

function gapRenewToken(object $model): string
{
    return $model->createToken('test')->plainTextToken;
}

function gapClear(TestCase $test): void
{
    $test->flushHeaders();
    app('request')->headers->remove('Authorization');
    app('auth')->forgetGuards();
    app(OrganizationContext::class)->clear();
}

function gapWithToken(TestCase $test, string $token): TestCase
{
    gapClear($test);

    return $test->withToken($token);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

it('lists staff invitations for the active organization with pagination and status filters', function () {
    $organization = Organization::factory()->create();
    $foreign = Organization::factory()->create();

    for ($i = 0; $i < 21; $i++) {
        $profile = OrganizationRenter::factory()->for($organization)->create([
            'name' => 'Renter '.$i,
            'phone' => '555-'.$i,
        ]);
        RenterInvitation::factory()->for($organization)->create([
            'organization_renter_id' => $profile->id,
            'email' => "renter{$i}@example.test",
            'status' => $i === 0 ? InvitationStatus::ACCEPTED : InvitationStatus::PENDING,
        ]);
    }

    $foreignProfile = OrganizationRenter::factory()->for($foreign)->create();
    $foreignInvitation = RenterInvitation::factory()->for($foreign)->create([
        'organization_renter_id' => $foreignProfile->id,
    ]);

    [$token] = gapStaffActor($organization);

    $firstPage = gapWithToken($this, $token)->getJson('/api/v1/renter-invitations')
        ->assertOk()
        ->assertJsonStructure([
            'status', 'message', 'data', 'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            'links' => ['first', 'last', 'prev', 'next'],
        ])
        ->assertJsonPath('meta.total', 21)
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonCount(20, 'data');

    expect($firstPage->json('data.0'))->toHaveKeys([
        'id', 'organization_id', 'email', 'name', 'phone', 'invitation_type',
        'status', 'expires_at', 'accepted_at', 'created_at',
    ])
        ->and($firstPage->json('data.0.name'))->toBe('Renter 20')
        ->and(collect($firstPage->json('data'))->pluck('id'))->not->toContain($foreignInvitation->id);

    gapWithToken($this, $token)->getJson('/api/v1/renter-invitations?page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.current_page', 2);

    gapWithToken($this, $token)->getJson('/api/v1/renter-invitations?status=accepted')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'renter0@example.test');

    gapWithToken($this, $token)->getJson('/api/v1/renter-invitations?status=bogus')
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR');

    gapWithToken($this, gapMemberToken($organization))
        ->getJson('/api/v1/renter-invitations')
        ->assertForbidden();
});

it('publishes the new endpoints on their correct OpenAPI surfaces', function () {
    $staff = json_decode(file_get_contents(base_path('docs/api/openapi/staff.json')), true, flags: JSON_THROW_ON_ERROR);
    $renter = json_decode(file_get_contents(base_path('docs/api/openapi/renter.json')), true, flags: JSON_THROW_ON_ERROR);
    $platform = json_decode(file_get_contents(base_path('docs/api/openapi/platform.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($staff['paths'])->toHaveKeys([
        '/renter-invitations',
        '/renter-invitations/{renterInvitation}/resend',
        '/renter-invitations/{renterInvitation}/cancel',
        '/leases/{lease}/rent-revisions',
        '/maintenance-requests/{maintenanceRequest}/comments',
        '/users/{targetUser}/status',
        '/organizations',
        '/organizations/{organization}',
        '/personal-access-tokens',
        '/personal-access-tokens/{personalAccessToken}',
        '/leases/{lease}/occupants/{occupant}/document',
        '/occupant-documents/{occupant}/serve',
        '/users/{targetUser}/notification-preferences',
        '/rent-increment-proposals',
    ])
        ->and($staff['paths']['/organizations/{organization}'])->toHaveKey('put')
        ->and($staff['paths']['/organizations/{organization}'])->not->toHaveKey('patch');

    expect($renter['paths'])->toHaveKeys([
        '/auth/me',
        '/auth/logout',
        '/maintenance-requests/{maintenanceRequest}/comments',
        '/preferences',
    ])
        ->and(collect(array_keys($renter['paths']))->filter(
            fn (string $path): bool => str_contains($path, 'renter-invitations')
                || str_starts_with($path, '/-invitations'),
        )->all())->toBe([])
        ->and($platform['paths'])->toHaveKey('/auth/logout');

    $statusSchema = $staff['components']['schemas']['UpdateUserStatusRequest'];
    $updateUserSchema = $staff['components']['schemas']['UpdateUserRequest'];
    $userStatusSchema = $staff['components']['schemas']['UserStatus'];

    expect($statusSchema['properties']['status']['$ref'])->toBe('#/components/schemas/UserStatus')
        ->and($updateUserSchema['properties']['status']['$ref'])->toBe('#/components/schemas/UserStatus')
        ->and($userStatusSchema['enum'])->toBe(['active', 'inactive', 'suspended']);
});

it('returns chronological rent revisions with old and new rent values', function () {
    $organization = Organization::factory()->create();
    $lease = gapLease($organization, [
        'monthly_rent' => 30000,
        'rent_increment_mode' => 'auto',
    ]);
    [$token, $actor] = gapStaffActor($organization);

    $first = LeaseRentRevision::create([
        'organization_id' => $organization->id,
        'lease_id' => $lease->id,
        'monthly_rent' => 20000,
        'effective_from' => '2025-01-01',
        'effective_to' => '2025-12-31',
        'reason' => 'Initial rent',
        'created_by_user_id' => $actor->id,
    ]);
    $second = LeaseRentRevision::create([
        'organization_id' => $organization->id,
        'lease_id' => $lease->id,
        'monthly_rent' => 25000,
        'effective_from' => '2026-01-01',
        'effective_to' => '2026-05-31',
        'reason' => 'Annual increase',
        'created_by_user_id' => $actor->id,
    ]);
    $third = LeaseRentRevision::create([
        'organization_id' => $organization->id,
        'lease_id' => $lease->id,
        'monthly_rent' => 30000,
        'effective_from' => '2026-06-01',
        'effective_to' => null,
        'reason' => null,
        'created_by_user_id' => $actor->id,
    ]);

    $response = gapWithToken($this, $token)
        ->getJson("/api/v1/leases/{$lease->id}/rent-revisions")
        ->assertOk()
        ->assertJsonStructure(['data', 'meta', 'links'])
        ->assertJsonCount(3, 'data');

    expect($response->json('data.0'))->toMatchArray([
        'id' => $third->id,
        'lease_id' => $lease->id,
        'old_rent' => '25000.00',
        'new_rent' => '30000.00',
        'monthly_rent' => '30000.00',
        'effective_from' => '2026-06-01',
        'effective_to' => null,
        'increment_mode' => 'auto',
        'reason' => null,
        'created_by_user_id' => $actor->id,
    ])->and($response->json('data.0.created_at'))->toEndWith('Z')
        ->and($response->json('data.1'))->toMatchArray([
            'id' => $second->id,
            'old_rent' => '20000.00',
            'new_rent' => '25000.00',
            'reason' => 'Annual increase',
        ])
        ->and($response->json('data.2'))->toMatchArray([
            'id' => $first->id,
            'old_rent' => null,
            'new_rent' => '20000.00',
            'effective_to' => '2025-12-31',
        ]);

    gapClear($this);

    $foreignLease = gapLease(Organization::factory()->create());
    gapWithToken($this, $token)->getJson("/api/v1/leases/{$foreignLease->id}/rent-revisions")
        ->assertNotFound();

    gapWithToken($this, gapMemberToken($organization))
        ->getJson("/api/v1/leases/{$lease->id}/rent-revisions")
        ->assertForbidden();
});

it('lists maintenance comment history for staff and renters with the contract shape', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();
    $tenant = gapTenant();
    $lease->attachTenant($tenant, true);
    [$token, $staff] = gapStaffActor($organization);

    $maintenance = MaintenanceRequest::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'reported_by_tenant_id' => $tenant->id,
        'title' => 'Leaking pipe',
        'description' => 'Kitchen sink leaks',
        'category' => 'plumbing',
        'priority' => 'high',
        'status' => 'open',
    ]);

    $staffComment = MaintenanceRequestComment::create([
        'maintenance_request_id' => $maintenance->id,
        'user_id' => $staff->id,
        'body' => 'We will send a plumber.',
    ]);
    $tenantComment = MaintenanceRequestComment::create([
        'maintenance_request_id' => $maintenance->id,
        'tenant_id' => $tenant->id,
        'body' => 'Thank you.',
    ]);

    $staffResponse = gapWithToken($this, $token)
        ->getJson("/api/v1/maintenance-requests/{$maintenance->id}/comments")
        ->assertOk()
        ->assertJsonStructure(['data', 'meta', 'links'])
        ->assertJsonCount(2, 'data');

    expect(array_keys($staffResponse->json('data.0')))->toEqualCanonicalizing([
        'id', 'body', 'author_id', 'author_name', 'created_at',
    ])->and($staffResponse->json('data.0'))->toMatchArray([
        'id' => $staffComment->id,
        'body' => 'We will send a plumber.',
        'author_id' => $staff->id,
        'author_name' => $staff->name,
    ])->and($staffResponse->json('data.1'))->toMatchArray([
        'id' => $tenantComment->id,
        'body' => 'Thank you.',
        'author_id' => $tenant->id,
        'author_name' => $tenant->name,
    ]);

    $renterToken = $tenant->createToken('renter')->plainTextToken;
    $renterResponse = gapWithToken($this, $renterToken)
        ->getJson("/api/v1/renter/maintenance-requests/{$maintenance->id}/comments")
        ->assertOk()
        ->assertJsonStructure(['data', 'meta', 'links'])
        ->assertJsonCount(2, 'data');

    expect(array_keys($renterResponse->json('data.0')))->toEqualCanonicalizing([
        'id', 'body', 'author_id', 'author_name', 'created_at',
    ]);

    gapClear($this);

    $foreignMaintenance = MaintenanceRequest::factory()->for(
        Unit::factory()->for(Property::factory()->for(Organization::factory()->create())->create())->create(),
    )->create();
    gapWithToken($this, $token)
        ->getJson("/api/v1/maintenance-requests/{$foreignMaintenance->id}/comments")
        ->assertNotFound();

    $stranger = gapTenant();
    gapWithToken($this, gapRenewToken($stranger))
        ->getJson("/api/v1/renter/maintenance-requests/{$maintenance->id}/comments")
        ->assertNotFound();
});

it('exposes and updates staff status through dedicated and generic endpoints', function () {
    $organization = Organization::factory()->create();
    [$token] = gapStaffActor($organization);
    $target = User::factory()->create();
    OrganizationMembership::factory()->for($target)->for($organization, 'organization')->create();
    $targetIssued = $target->createToken('target');
    $targetIssued->accessToken->active_organization_id = $organization->id;
    $targetIssued->accessToken->save();

    gapWithToken($this, $token)->getJson("/api/v1/users/{$target->id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    gapWithToken($this, $token)->patchJson("/api/v1/users/{$target->id}/status", [
        'status' => 'suspended',
    ])->assertOk()->assertJsonPath('data.status', 'suspended');

    expect($target->tokens()->count())->toBe(0)
        ->and($target->fresh()->status->value)->toBe('suspended');

    gapWithToken($this, $token)->patchJson("/api/v1/users/{$target->id}/status", [
        'status' => 'bogus',
    ])->assertUnprocessable()->assertJsonValidationErrors(['status']);

    $this->postJson('/api/v1/auth/login', [
        'email' => $target->email,
        'password' => 'password',
    ])->assertUnauthorized()->assertJsonPath('error_code', 'INVALID_CREDENTIALS');

    gapWithToken($this, $token)->putJson("/api/v1/users/{$target->id}", [
        'status' => 'inactive',
    ])->assertOk()->assertJsonPath('data.status', 'inactive');

    $this->postJson('/api/v1/auth/login', [
        'email' => $target->email,
        'password' => 'password',
    ])->assertUnauthorized()->assertJsonPath('error_code', 'INVALID_CREDENTIALS');

    gapWithToken($this, $token)->putJson("/api/v1/users/{$target->id}", [
        'status' => 'active',
    ])->assertOk()->assertJsonPath('data.status', 'active');

    $this->postJson('/api/v1/auth/login', [
        'email' => $target->email,
        'password' => 'password',
    ])->assertOk();

    gapWithToken($this, gapMemberToken($organization))
        ->patchJson("/api/v1/users/{$target->id}/status", ['status' => 'inactive'])
        ->assertForbidden();

    $legacy = new User;
    $legacy->setRawAttributes(['status' => null], true);
    expect($legacy->statusValue())->toBe('active')
        ->and($legacy->isActive())->toBeTrue();
});

it('creates and updates an organization workspace', function () {
    $user = User::factory()->create();
    $issued = $user->createToken('test');
    $token = $issued->plainTextToken;

    $created = gapWithToken($this, $token)->postJson('/api/v1/organizations', [
        'name' => 'Northstar Workspace',
        'billing_email' => 'billing@northstar.test',
        'display_currency' => 'USD',
        'settings' => ['timezone' => 'Asia/Dhaka'],
    ])->assertCreated()
        ->assertJsonPath('data.name', 'Northstar Workspace')
        ->assertJsonPath('data.billing_email', 'billing@northstar.test')
        ->assertJsonPath('data.display_currency', 'USD')
        ->assertJsonPath('data.settings.currency', 'USD')
        ->assertJsonPath('data.settings.timezone', 'Asia/Dhaka');

    $organization = Organization::where('name', 'Northstar Workspace')->firstOrFail();
    $adminRole = Role::where('organization_id', $organization->id)
        ->where('name', 'org_admin')
        ->firstOrFail();

    expect($user->fresh()->tokens()->first()->active_organization_id)->toBe($organization->id)
        ->and($user->memberships()->active()->where('organization_id', $organization->id)->exists())->toBeTrue()
        ->and($user->fresh()->roles()->whereKey($adminRole->id)->exists())->toBeTrue()
        ->and(RenterAuditLog::where('event_type', 'organization.created')->where('organization_id', $organization->id)->exists())->toBeTrue();

    gapWithToken($this, $token)->postJson('/api/v1/organizations', ['organization_id' => $organization->id])
        ->assertUnprocessable();

    gapWithToken($this, $token)->postJson('/api/v1/organizations', [
        'name' => 'Test', 'display_currency' => 'usd',
    ])->assertUnprocessable();

    [$adminToken] = gapStaffActor($organization);
    gapWithToken($this, $adminToken)->putJson("/api/v1/organizations/{$organization->id}", [
        'name' => 'Northstar Renamed',
        'billing_email' => 'accounts@northstar.test',
        'display_currency' => 'EUR',
        'settings' => ['timezone' => 'UTC'],
    ])->assertOk()
        ->assertJsonPath('data.name', 'Northstar Renamed')
        ->assertJsonPath('data.billing_email', 'accounts@northstar.test')
        ->assertJsonPath('data.display_currency', 'EUR')
        ->assertJsonPath('data.settings.currency', 'EUR')
        ->assertJsonPath('data.settings.timezone', 'UTC');

    gapWithToken($this, $adminToken)->putJson("/api/v1/organizations/{$organization->id}", [
        'display_currency' => null,
    ])->assertOk()->assertJsonPath('data.display_currency', 'BDT');

    gapWithToken($this, gapMemberToken($organization))
        ->putJson("/api/v1/organizations/{$organization->id}", ['name' => 'Nope'])
        ->assertForbidden();

    gapClear($this);

    $foreign = Organization::factory()->create();
    [$foreignToken] = gapStaffActor($foreign);
    gapWithToken($this, $foreignToken)
        ->putJson("/api/v1/organizations/{$organization->id}", ['name' => 'Nope'])
        ->assertNotFound();
});

it('lists creates and revokes personal access tokens without exposing secrets in lists', function () {
    $organization = Organization::factory()->create();
    [$token, $user] = gapStaffActor($organization);

    $created = gapWithToken($this, $token)->postJson('/api/v1/personal-access-tokens', [
        'name' => 'CI Token',
        'abilities' => ['leases.view'],
    ])->assertCreated()
        ->assertJsonPath('data.name', 'CI Token')
        ->assertJsonPath('data.abilities', ['leases.view'])
        ->assertJsonPath('data.active_organization_id', $organization->id);

    $tokenId = $created->json('data.id');
    $plainTextToken = $created->json('data.token');

    expect($plainTextToken)->toStartWith($tokenId.'|');

    $list = gapWithToken($this, $token)->getJson('/api/v1/personal-access-tokens')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta', 'links']);

    $listed = collect($list->json('data'))->firstWhere('id', $tokenId);
    expect($listed)->not->toBeNull()
        ->and($listed)->not->toHaveKey('token')
        ->and($list->getContent())->not->toContain($plainTextToken);

    gapWithToken($this, $plainTextToken)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    gapWithToken($this, $token)->postJson('/api/v1/personal-access-tokens', [
        'organization_id' => $organization->id,
        'name' => 'Bad',
    ])->assertUnprocessable();

    gapWithToken($this, $token)->deleteJson("/api/v1/personal-access-tokens/{$tokenId}")
        ->assertOk();
    expect($user->tokens()->whereKey($tokenId)->exists())->toBeFalse();

    gapClear($this);
    gapWithToken($this, $plainTextToken)->getJson('/api/v1/auth/me')->assertUnauthorized();

    $other = User::factory()->create();
    $foreignToken = gapRenewToken($other);
    $foreignTokenId = $other->tokens()->firstOrFail()->id;
    gapWithToken($this, $token)->deleteJson("/api/v1/personal-access-tokens/{$foreignTokenId}")
        ->assertNotFound();
});

it('returns renter identity and reachable organizations from the renter me endpoint', function () {
    $organization = Organization::factory()->create(['name' => 'Reachable Org']);
    $lease = gapLease($organization);
    $tenant = gapTenant(['name' => 'Riley Renter', 'phone' => '+8801700000000']);
    $lease->attachTenant($tenant, true);

    $response = gapWithToken($this, gapRenewToken($tenant))
        ->getJson('/api/v1/renter/auth/me')
        ->assertOk()
        ->assertJsonPath('data.tenant.id', $tenant->id)
        ->assertJsonPath('data.tenant.name', 'Riley Renter')
        ->assertJsonPath('data.tenant.email', $tenant->email)
        ->assertJsonPath('data.tenant.phone', '+8801700000000')
        ->assertJsonPath('data.organizations.0.id', $organization->id)
        ->assertJsonPath('data.organizations.0.name', 'Reachable Org');

    expect($response->json('data.tenant.avatar'))->toHaveKey('path_set')
        ->and($response->json('data.tenant.abilities'))->toContain('view_ledger', 'pay', 'download_statement')
        ->and($response->json('data.tenant'))->toHaveKeys([
            'id', 'name', 'email', 'phone', 'email_verified_at', 'avatar', 'abilities',
        ]);

    $unattached = gapTenant();
    gapWithToken($this, gapRenewToken($unattached))
        ->getJson('/api/v1/renter/auth/me')
        ->assertOk()
        ->assertJsonPath('data.orientations', null)
        ->assertJsonPath('data.organizations', [])
        ->assertJsonPath('data.tenant.abilities', []);

    gapClear($this);
    $this->getJson('/api/v1/renter/auth/me')->assertUnauthorized();
});

it('logs out renter and platform tokens without touching other tokens', function () {
    $tenant = gapTenant();
    $renterFirst = $tenant->createToken('renter');
    $renterSecond = $tenant->createToken('renter');

    gapWithToken($this, $renterFirst->plainTextToken)
        ->postJson('/api/v1/renter/auth/logout')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data', []);

    expect($tenant->tokens()->count())->toBe(1);

    gapClear($this);
    gapWithToken($this, $renterFirst->plainTextToken)->getJson('/api/v1/renter/auth/me')->assertUnauthorized();

    gapClear($this);
    gapWithToken($this, $renterSecond->plainTextToken)->getJson('/api/v1/renter/auth/me')->assertOk();

    $admin = PlatformAdmin::factory()->lead()->create();
    $platformFirst = $admin->createToken('platform');
    $platformSecond = $admin->createToken('platform');

    gapClear($this);
    gapWithToken($this, $platformFirst->plainTextToken)
        ->postJson('/api/v1/platform/auth/logout')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data', []);

    expect($admin->tokens()->count())->toBe(1);

    gapClear($this);
    gapWithToken($this, $platformFirst->plainTextToken)->getJson('/api/v1/platform/me')->assertUnauthorized();

    gapClear($this);
    gapWithToken($this, $platformSecond->plainTextToken)->getJson('/api/v1/platform/me')->assertOk();
});

it('uploads an occupant document and serves it through a signed url', function () {
    $organization = Organization::factory()->create();
    $lease = gapLease($organization);
    $occupant = LeaseOccupant::factory()->for($lease)->create();
    [$token, $admin] = gapStaffActor($organization);

    $response = gapWithToken($this, $token)->postJson(
        "/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/document",
        ['file' => UploadedFile::fake()->create('household.pdf', 10, 'application/pdf')],
    )->assertCreated()
        ->assertJsonPath('data.id', $occupant->id)
        ->assertJsonPath('data.document.original_name', 'household.pdf');

    expect($response->json('data.document'))->toHaveKeys(['original_name', 'mime', 'size', 'uploaded_at'])
        ->and($response->json('data'))->not->toHaveKey('document_path')
        ->and($response->json('data.url'))->toContain('/api/v1/occupant-documents/'.$occupant->id.'/serve');

    $occupant->refresh();
    expect($occupant->document_path)->toStartWith('occupant-documents/'.$organization->id.'/');
    Storage::assertExists($occupant->document_path);

    $uploaded = RenterAuditLog::where('event_type', 'occupant.document_uploaded')->firstOrFail();
    expect($uploaded->actor_id)->toBe($admin->id)
        ->and($uploaded->meta)->toHaveKey('occupant_id')
        ->and($uploaded->meta)->not->toHaveKey('path');

    $url = $response->json('data.url');
    gapClear($this);
    $download = $this->get($url)->assertOk();
    expect($download->headers->get('Content-Disposition'))->toContain('household.pdf');
    expect(RenterAuditLog::where('event_type', 'occupant.document_viewed')->count())->toBe(1);

    gapWithToken($this, $token)
        ->getJson("/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/document")
        ->assertOk()
        ->assertJsonPath('data.document.original_name', 'household.pdf');
});

it('rejects expired tampered and revoked occupant document signed urls', function () {
    $organization = Organization::factory()->create();
    $lease = gapLease($organization);
    $occupant = LeaseOccupant::factory()->for($lease)->create();
    [$token, $admin] = gapStaffActor($organization);
    $membership = OrganizationMembership::where('user_id', $admin->id)
        ->where('organization_id', $organization->id)
        ->firstOrFail();

    $response = gapWithToken($this, $token)->postJson(
        "/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/document",
        ['file' => UploadedFile::fake()->create('household.pdf', 10, 'application/pdf')],
    )->assertCreated();
    $url = $response->json('data.url');

    $expired = URL::temporarySignedRoute('staff.occupant-documents.serve', now()->subMinute(), [
        'occupant' => $occupant->id,
        'user_id' => $admin->id,
    ]);
    $this->get($expired)->assertForbidden();

    $valid = URL::temporarySignedRoute('staff.occupant-documents.serve', now()->addMinutes(10), [
        'occupant' => $occupant->id,
        'user_id' => $admin->id,
    ]);
    $this->get(str_replace('user_id='.$admin->id, 'user_id=99999', $valid))->assertForbidden();

    $this->get($url)->assertOk();
    $membership->update(['is_active' => false]);
    $this->get($url)->assertNotFound();
});

it('validates occupant document uploads and scopes them to the lease', function () {
    $organization = Organization::factory()->create();
    $lease = gapLease($organization);
    $occupant = LeaseOccupant::factory()->for($lease)->create();
    $otherLease = gapLease($organization);
    [$token] = gapStaffActor($organization);

    gapWithToken($this, $token)->postJson(
        "/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/document",
        ['file' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain')],
    )->assertUnprocessable()->assertJsonValidationErrors(['file']);

    gapWithToken($this, $token)->postJson(
        "/api/v1/leases/{$otherLease->id}/occupants/{$occupant->id}/document",
        ['file' => UploadedFile::fake()->create('household.pdf', 10, 'application/pdf')],
    )->assertNotFound();

    gapClear($this);
    $this->postJson(
        "/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/document",
        ['file' => UploadedFile::fake()->create('household.pdf', 10, 'application/pdf')],
    )->assertUnauthorized();

    gapWithToken($this, gapMemberToken($organization))->postJson(
        "/api/v1/leases/{$lease->id}/occupants/{$occupant->id}/document",
        ['file' => UploadedFile::fake()->create('household.pdf', 10, 'application/pdf')],
    )->assertForbidden();
});

it('gets and updates staff notification preferences with defaults and partial merges', function () {
    $organization = Organization::factory()->create();
    [$token] = gapStaffActor($organization);
    $target = User::factory()->create();
    OrganizationMembership::factory()->for($target)->for($organization, 'organization')->create();

    gapWithToken($this, $token)
        ->getJson("/api/v1/users/{$target->id}/notification-preferences")
        ->assertOk()
        ->assertJsonPath('data.channels', ['email' => true, 'sms' => false, 'push' => false])
        ->assertJsonPath('data.categories', ['rent_due' => true, 'maintenance_updates' => true, 'announcements' => true]);

    gapWithToken($this, $token)
        ->putJson("/api/v1/users/{$target->id}/notification-preferences", [
            'channels' => ['sms' => true],
            'categories' => ['announcements' => false],
        ])
        ->assertOk()
        ->assertJsonPath('data.channels.email', true)
        ->assertJsonPath('data.channels.sms', true)
        ->assertJsonPath('data.categories.rent_due', true)
        ->assertJsonPath('data.categories.announcements', false);

    expect($target->fresh()->notification_preferences['channels']['sms'])->toBeTrue();

    gapWithToken($this, $token)
        ->getJson("/api/v1/users/{$target->id}/notification-preferences")
        ->assertOk()
        ->assertJsonPath('data.channels.sms', true)
        ->assertJsonPath('data.categories.announcements', false);

    gapWithToken($this, $token)
        ->putJson("/api/v1/users/{$target->id}/notification-preferences", [
            'channels' => ['bogus' => true],
        ])
        ->assertUnprocessable();

    $foreign = User::factory()->create();
    gapWithToken($this, $token)
        ->getJson("/api/v1/users/{$foreign->id}/notification-preferences")
        ->assertNotFound();
});

it('gets and updates renter notification preferences under preferences', function () {
    $tenant = gapTenant();
    $token = gapRenewToken($tenant);

    gapWithToken($this, $token)->getJson('/api/v1/renter/preferences')
        ->assertOk()
        ->assertJsonPath('data.channels.email', true)
        ->assertJsonPath('data.channels.sms', false)
        ->assertJsonPath('data.categories.rent_due', true);

    gapWithToken($this, $token)->putJson('/api/v1/renter/preferences', [
        'channels' => ['push' => true],
        'categories' => ['maintenance_updates' => false],
    ])->assertOk()
        ->assertJsonPath('data.channels.email', true)
        ->assertJsonPath('data.channels.push', true)
        ->assertJsonPath('data.channels.sms', false)
        ->assertJsonPath('data.categories.rent_due', true)
        ->assertJsonPath('data.categories.maintenance_updates', false);

    expect($tenant->fresh()->notification_preferences['channels']['push'])->toBeTrue();

    gapWithToken($this, $token)->getJson('/api/v1/renter/preferences')
        ->assertOk()
        ->assertJsonPath('data.channels.push', true)
        ->assertJsonPath('data.categories.maintenance_updates', false);

    gapWithToken($this, $token)->putJson('/api/v1/renter/preferences', [
        'channels' => ['email' => 'yes'],
    ])->assertUnprocessable();
});

it('creates manual rent increment proposals scoped to the active organization', function () {
    $organization = Organization::factory()->create();
    [$token] = gapStaffActor($organization);
    $lease = gapLease($organization, [
        'monthly_rent' => 25000,
        'rent_increment_mode' => 'manual_approval',
        'rent_increment_percent' => 10,
        'next_increment_due_date' => '2027-01-01',
    ]);

    $created = gapWithToken($this, $token)->postJson('/api/v1/rent-increment-proposals', [
        'lease_id' => $lease->id,
        'proposed_rent' => 27500,
        'note' => 'Owner requested a mid-year adjustment.',
    ])->assertCreated()
        ->assertJsonPath('data.lease_id', $lease->id)
        ->assertJsonPath('data.current_rent', '25000.00')
        ->assertJsonPath('data.proposed_rent', '27500.00')
        ->assertJsonPath('data.note', 'Owner requested a mid-year adjustment.')
        ->assertJsonPath('data.basis', 'Manual proposal')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.effective_from', '2027-01-01');

    $proposal = RentIncrementProposal::findOrFail($created->json('data.id'));
    expect($proposal->organization_id)->toBe($organization->id)
        ->and($proposal->note)->toBe('Owner requested a mid-year adjustment.');

    gapWithToken($this, $token)->postJson('/api/v1/rent-increment-proposals', [
        'lease_id' => $lease->id,
        'proposed_rent' => 28000,
    ])->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['lease_id']);

    gapWithToken($this, $token)->postJson('/api/v1/rent-increment-proposals', [
        'organization_id' => $organization->id,
        'lease_id' => $lease->id,
        'proposed_rent' => 28000,
    ])->assertUnprocessable();

    gapClear($this);

    $foreignLease = gapLease(Organization::factory()->create());
    gapWithToken($this, $token)->postJson('/api/v1/rent-increment-proposals', [
        'lease_id' => $foreignLease->id,
        'proposed_rent' => 28000,
    ])->assertNotFound();

    gapWithToken($this, gapMemberToken($organization))->postJson('/api/v1/rent-increment-proposals', [
        'lease_id' => $lease->id,
        'proposed_rent' => 28000,
    ])->assertForbidden();
});
