<?php

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Tests\TestCase;

uses(TestCase::class);

function platformlessAdminToken(Organization $organization): string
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

it('provisions owner manager and accountant templates with permission bundles', function () {
    $organization = Organization::factory()->create();

    $owner = Role::where('organization_id', $organization->id)->where('name', 'owner')->firstOrFail();
    $manager = Role::where('organization_id', $organization->id)->where('name', 'manager')->firstOrFail();
    $accountant = Role::where('organization_id', $organization->id)->where('name', 'accountant')->firstOrFail();

    expect($owner->hasPermissionTo('users.delete', 'web'))->toBeTrue()
        ->and($manager->hasPermissionTo('leases.create', 'web'))->toBeTrue()
        ->and($manager->hasPermissionTo('users.delete', 'web'))->toBeFalse()
        ->and($accountant->hasPermissionTo('payments.view', 'web'))->toBeTrue()
        ->and($accountant->hasPermissionTo('payments.create', 'web'))->toBeFalse();
});

it('performs staff CRUD within the active organization', function () {
    $organization = Organization::factory()->create();
    $this->withToken(platformlessAdminToken($organization));

    $created = $this->postJson('/api/v1/users', [
        'name' => 'New Staff',
        'email' => 'new-staff@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertCreated()->assertJsonPath('data.name', 'New Staff');
    $userId = $created->json('data.id');

    expect(OrganizationMembership::where('user_id', $userId)->where('organization_id', $organization->id)->exists())->toBeTrue();

    $list = $this->getJson('/api/v1/users')->assertOk();
    expect(collect($list->json('data'))->pluck('email'))->toContain('new-staff@example.test');
    $this->getJson("/api/v1/users/{$userId}")->assertOk();
    $this->putJson("/api/v1/users/{$userId}", ['name' => 'Renamed Staff'])
        ->assertOk()->assertJsonPath('data.name', 'Renamed Staff');

    $this->deleteJson("/api/v1/users/{$userId}")->assertOk();
    expect(OrganizationMembership::where('user_id', $userId)->where('organization_id', $organization->id)->exists())->toBeFalse();
});

it('rejects cross-organization roles and users', function () {
    $own = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $foreignRole = Role::where('organization_id', $foreign->id)->where('name', 'org_admin')->firstOrFail();
    $foreignUser = User::factory()->create();
    OrganizationMembership::factory()->for($foreignUser)->for($foreign, 'organization')->create();

    $this->withToken(platformlessAdminToken($own));

    $this->postJson('/api/v1/users', [
        'name' => 'Bad', 'email' => 'bad@example.test',
        'password' => 'password123', 'password_confirmation' => 'password123',
        'role_id' => $foreignRole->id,
    ])->assertUnprocessable()->assertJsonPath('error_code', 'VALIDATION_ERROR');

    $this->getJson("/api/v1/users/{$foreignUser->id}")->assertNotFound();

    $ownUser = User::factory()->create();
    OrganizationMembership::factory()->for($ownUser)->for($own, 'organization')->create();
    $this->postJson("/api/v1/users/{$ownUser->id}/role", ['role_id' => $foreignRole->id])
        ->assertUnprocessable();
});

it('manages custom roles and protects system roles', function () {
    $organization = Organization::factory()->create();
    $this->withToken(platformlessAdminToken($organization));

    $created = $this->postJson('/api/v1/roles', [
        'name' => 'Lease Viewer',
        'permissions' => ['leases.view'],
    ])->assertCreated()->assertJsonPath('data.name', 'Lease Viewer');
    $roleId = $created->json('data.id');

    $this->postJson('/api/v1/roles', [
        'name' => 'Invalid Role', 'permissions' => ['not.a.permission'],
    ])->assertUnprocessable()->assertJsonPath('error_code', 'VALIDATION_ERROR');

    $systemRole = Role::where('organization_id', $organization->id)->where('name', 'landlord')->firstOrFail();
    $this->deleteJson("/api/v1/roles/{$systemRole->id}")->assertUnprocessable();

    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::findOrFail($roleId));
    $this->deleteJson("/api/v1/roles/{$roleId}")->assertUnprocessable();

    $this->putJson("/api/v1/roles/{$roleId}", ['permissions' => ['leases.view', 'properties.view']])
        ->assertOk()->assertJsonPath('data.permissions.1', 'properties.view');
    $user->syncRoles([]);
    $this->deleteJson("/api/v1/roles/{$roleId}")->assertOk();
});

it('denies role and user management to members without permissions', function () {
    $organization = Organization::factory()->create();
    $member = User::factory()->create();
    OrganizationMembership::factory()->for($member)->for($organization, 'organization')->create();
    $issued = $member->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $this->withToken($issued->plainTextToken);
    $this->getJson('/api/v1/roles')->assertForbidden();
    $this->getJson('/api/v1/users')->assertForbidden();
});

it('exposes the users.delete permission in the catalog', function () {
    $organization = Organization::factory()->create();
    $this->withToken(platformlessAdminToken($organization));

    $this->getJson('/api/v1/roles/available-permissions')->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertSee('users.delete');
});
