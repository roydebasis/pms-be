<?php

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\PlatformAdmin;
use App\Models\RenterAuditLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

/**
 * @return array{0: string, 1: User}
 */
function avatarStaffActor(Organization $organization): array
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return [$issued->plainTextToken, $user];
}

function avatarTenant(string $name): Tenant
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

it('uploads, serves and replaces a staff user avatar', function () {
    $organization = Organization::factory()->create();
    [$token, $user] = avatarStaffActor($organization);

    $response = $this->withToken($token)->postJson("/api/v1/users/{$user->id}/avatar", [
        'file' => UploadedFile::fake()->image('avatar.png'),
    ])->assertCreated();

    expect($response->json('data.path_set'))->toBeTrue()
        ->and($response->json('data'))->not->toHaveKey('path')
        ->and($response->json('data.mime'))->toContain('image/');

    $firstPath = $user->fresh()->avatar_path;
    Storage::assertExists($firstPath);

    $url = $this->withToken($token)->getJson("/api/v1/users/{$user->id}/avatar")
        ->assertOk()->json('data.url');
    $this->get($url)->assertOk();

    $audit = RenterAuditLog::where('event_type', 'user.avatar.uploaded')->firstOrFail();
    expect($audit->meta)->toHaveKey('user_id')->and($audit->meta)->not->toHaveKey('path');

    $this->withToken($token)->postJson("/api/v1/users/{$user->id}/avatar", [
        'file' => UploadedFile::fake()->image('second.png'),
    ])->assertCreated();

    expect($user->fresh()->avatar_path)->not->toBe($firstPath);
    Storage::assertMissing($firstPath);
});

it('forbids a plain member from uploading an organization logo', function () {
    $organization = Organization::factory()->create();
    $member = User::factory()->create();
    OrganizationMembership::factory()->for($member)->for($organization, 'organization')->create();
    $issued = $member->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $this->withToken($issued->plainTextToken)
        ->postJson("/api/v1/organizations/{$organization->id}/logo", [
            'file' => UploadedFile::fake()->image('logo.png'),
        ])->assertForbidden();
});

it('lets an org admin upload and serve a logo', function () {
    $organization = Organization::factory()->create();
    [$token] = avatarStaffActor($organization);

    $this->withToken($token)->postJson("/api/v1/organizations/{$organization->id}/logo", [
        'file' => UploadedFile::fake()->image('logo.png'),
    ])->assertCreated()->assertJsonPath('data.path_set', true);

    $firstPath = $organization->fresh()->logo_path;
    Storage::assertExists($firstPath);
    $uploaded = RenterAuditLog::where('event_type', 'organization.logo.uploaded')->firstOrFail();
    expect($uploaded->meta)->toHaveKey('organization_id')->and($uploaded->meta)->not->toHaveKey('path');

    $url = $this->withToken($token)->getJson("/api/v1/organizations/{$organization->id}/logo")
        ->assertOk()->json('data.url');
    $this->get($url)->assertOk();
    expect(RenterAuditLog::where('event_type', 'organization.logo.accessed')->exists())->toBeTrue();

    $this->withToken($token)->postJson("/api/v1/organizations/{$organization->id}/logo", [
        'file' => UploadedFile::fake()->image('second-logo.png'),
    ])->assertCreated();
    expect($organization->fresh()->logo_path)->not->toBe($firstPath);
    Storage::assertMissing($firstPath);
});

it('returns 404 for another organization logo', function () {
    $organization = Organization::factory()->create();
    $foreignOrg = Organization::factory()->create();
    [$foreignToken] = avatarStaffActor($foreignOrg);

    $this->withToken($foreignToken)
        ->getJson("/api/v1/organizations/{$organization->id}/logo")->assertNotFound();
});

it('supports tenant self-service avatar with identity checks', function () {
    $tenant = avatarTenant('Avatar Tenant');
    $token = $tenant->createToken('renter')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/renter/avatar', [
        'file' => UploadedFile::fake()->image('me.png'),
    ])->assertCreated()->assertJsonPath('data.path_set', true);

    $firstPath = $tenant->fresh()->avatar_path;
    Storage::assertExists($firstPath);
    $uploaded = RenterAuditLog::where('event_type', 'tenant.avatar.uploaded')->firstOrFail();
    expect($uploaded->meta)->toHaveKey('tenant_id')->and($uploaded->meta)->not->toHaveKey('path');

    $url = $this->withToken($token)->getJson('/api/v1/renter/avatar')
        ->assertOk()->json('data.url');
    $this->get($url)->assertOk();
    expect(RenterAuditLog::where('event_type', 'tenant.avatar.accessed')->exists())->toBeTrue();

    $this->withToken($token)->postJson('/api/v1/renter/avatar', [
        'file' => UploadedFile::fake()->image('second.png'),
    ])->assertCreated();
    expect($tenant->fresh()->avatar_path)->not->toBe($firstPath);
    Storage::assertMissing($firstPath);

    $otherTenant = avatarTenant('Other Avatar Tenant');
    $otherUrl = URL::temporarySignedRoute('renter.avatars.serve', now()->addMinutes(10), [
        'tenant' => $otherTenant->id,
        'tenant_id' => $tenant->id,
    ]);
    $this->get($otherUrl)->assertNotFound();
    $this->get(str_replace('tenant_id='.$tenant->id, 'tenant_id='.$otherTenant->id, $url))
        ->assertForbidden();
});

it('supports platform admin avatar with identity checks', function () {
    $admin = PlatformAdmin::factory()->lead()->create();
    $token = $admin->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/platform/me/avatar', [
        'file' => UploadedFile::fake()->image('admin.png'),
    ])->assertCreated()->assertJsonPath('data.path_set', true);

    $firstPath = $admin->fresh()->avatar_path;
    Storage::assertExists($firstPath);
    $uploaded = RenterAuditLog::where('event_type', 'platform_admin.avatar.uploaded')->firstOrFail();
    expect($uploaded->meta)->toHaveKey('platform_admin_id')->and($uploaded->meta)->not->toHaveKey('path');

    $url = $this->withToken($token)->getJson('/api/v1/platform/me/avatar')
        ->assertOk()->json('data.url');
    $this->get($url)->assertOk();

    $this->withToken($token)->postJson('/api/v1/platform/me/avatar', [
        'file' => UploadedFile::fake()->image('second-admin.png'),
    ])->assertCreated();
    expect($admin->fresh()->avatar_path)->not->toBe($firstPath);
    Storage::assertMissing($firstPath);

    $otherAdmin = PlatformAdmin::factory()->admin()->create();
    $otherUrl = URL::temporarySignedRoute('platform.avatars.serve', now()->addMinutes(10), [
        'admin' => $otherAdmin->id,
        'admin_id' => $admin->id,
    ]);
    $this->get($otherUrl)->assertNotFound();
    $this->get(str_replace('admin_id='.$admin->id, 'admin_id='.$otherAdmin->id, $url))
        ->assertForbidden();
});

it('rejects non-images and oversize files with 422', function (string $case) {
    $organization = Organization::factory()->create();
    [$token, $user] = avatarStaffActor($organization);

    $file = match ($case) {
        'missing' => null,
        'pdf' => UploadedFile::fake()->create('avatar.pdf', 10, 'application/pdf'),
        'oversize' => UploadedFile::fake()->image('avatar.png')->size(2049),
    };

    $payload = $file === null ? [] : ['file' => $file];
    $this->withToken($token)->postJson("/api/v1/users/{$user->id}/avatar", $payload)
        ->assertUnprocessable()->assertJsonValidationErrors(['file']);
})->with(['missing', 'pdf', 'oversize']);

it('returns 401 without a token on each surface', function (string $path) {
    $this->postJson($path, ['file' => UploadedFile::fake()->image('avatar.png')])
        ->assertUnauthorized();
})->with([
    '/api/v1/users/1/avatar',
    '/api/v1/organizations/1/logo',
    '/api/v1/renter/avatar',
    '/api/v1/platform/me/avatar',
]);

it('returns 404 for a staff user in another organization', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();
    [$tokenA] = avatarStaffActor($orgA);
    [, $userB] = avatarStaffActor($orgB);

    $this->withToken($tokenA)->postJson("/api/v1/users/{$userB->id}/avatar", [
        'file' => UploadedFile::fake()->image('foreign.png'),
    ])->assertNotFound();
    $this->withToken($tokenA)->getJson("/api/v1/users/{$userB->id}/avatar")
        ->assertNotFound();
});

it('rejects an expired signed avatar url with 403', function () {
    $tenant = avatarTenant('Expired Link Tenant');
    $token = $tenant->createToken('renter')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/renter/avatar', [
        'file' => UploadedFile::fake()->image('me.png'),
    ])->assertCreated();

    $expired = URL::temporarySignedRoute('renter.avatars.serve', now()->subMinute(), [
        'tenant' => $tenant->id,
        'tenant_id' => $tenant->id,
    ]);
    $this->get($expired)->assertForbidden();
});

it('returns 404 after a staff membership is deactivated', function () {
    $organization = Organization::factory()->create();
    [$token, $user] = avatarStaffActor($organization);

    $this->withToken($token)->postJson("/api/v1/users/{$user->id}/avatar", [
        'file' => UploadedFile::fake()->image('me.png'),
    ])->assertCreated();
    $url = $this->withToken($token)->getJson("/api/v1/users/{$user->id}/avatar")
        ->assertOk()->json('data.url');

    $user->memberships()->update(['is_active' => false]);
    $this->get($url)->assertNotFound();
});

it('returns 404 after a renter is soft-deleted', function () {
    $tenant = avatarTenant('Deleted Tenant');
    $token = $tenant->createToken('renter')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/renter/avatar', [
        'file' => UploadedFile::fake()->image('me.png'),
    ])->assertCreated();
    $url = $this->withToken($token)->getJson('/api/v1/renter/avatar')
        ->assertOk()->json('data.url');

    $tenant->delete();
    $this->get($url)->assertNotFound();
});

it('returns 404 after a platform admin is deactivated', function () {
    $admin = PlatformAdmin::factory()->lead()->create();
    $token = $admin->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/platform/me/avatar', [
        'file' => UploadedFile::fake()->image('admin.png'),
    ])->assertCreated();
    $url = $this->withToken($token)->getJson('/api/v1/platform/me/avatar')
        ->assertOk()->json('data.url');

    $admin->update(['is_active' => false]);
    $this->get($url)->assertNotFound();
});
