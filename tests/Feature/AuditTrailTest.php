<?php

use App\Models\AuditEvent;
use App\Models\Expense;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Audit\AuditRecorder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

uses(TestCase::class);

function auditTokenFor(Organization $organization): string
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

function auditTenant(): Tenant
{
    return Tenant::create([
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('redacts secrets and NID from recorded payloads', function () {
    $organization = Organization::factory()->create();
    $event = app(AuditRecorder::class)->record(
        'test',
        1,
        'updated',
        ['password' => 'secret', 'nid' => 'NID-123'],
        ['token' => 'github_pat_abc123456789', 'nested' => ['api_key' => 'key']],
        $organization->id,
    );

    expect($event->before)->toBe(['password' => '[REDACTED]', 'nid' => '[REDACTED]'])
        ->and($event->after['token'])->toBe('[REDACTED]')
        ->and($event->after['nested']['api_key'])->toBe('[REDACTED]')
        ->and(AuditEvent::firstOrFail()->after['token'])->toBe('[REDACTED]');
});

it('records exact model changes through the write path', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();

    $this->withToken(auditTokenFor($organization))->postJson('/api/v1/expenses', [
        'property_id' => $property->id,
        'category' => 'utilities',
        'amount' => '123.45',
        'spent_at' => now()->toDateString(),
    ])->assertCreated();

    $event = AuditEvent::where('entity_type', Expense::class)->where('action', 'created')->firstOrFail();
    expect($event->organization_id)->toBe($organization->id)
        ->and($event->after['amount'])->toBe('123.45')
        ->and($event->after['category'])->toBe('utilities');
});

it('enforces append-only events and filters the staff timeline by organization', function () {
    $owned = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $ownEvent = AuditEvent::factory()->for($owned, 'organization')->create();
    AuditEvent::factory()->for($foreign, 'organization')->create();

    $this->withToken(auditTokenFor($owned))->getJson('/api/v1/audit-events')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $ownEvent->id);

    expect(fn () => $ownEvent->update(['action' => 'changed']))->toThrow(LogicException::class)
        ->and(fn () => $ownEvent->delete())->toThrow(LogicException::class);
});

it('shows only the renter\'s own timeline events and prunes old rows', function () {
    $tenant = auditTenant();
    $other = auditTenant();
    $recorder = app(AuditRecorder::class);
    $recorder->record('tenant', $tenant->id, 'test', null, ['v' => 1], null, 'tenant', $tenant->id);
    $recorder->record('tenant', $other->id, 'test', null, ['v' => 2], null, 'tenant', $other->id);

    $this->withToken($tenant->createToken('renter')->plainTextToken)
        ->getJson('/api/v1/renter/audit-events')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.actor_id', $tenant->id);

    AuditEvent::query()->update(['created_at' => now()->subDays(400)]);
    $this->artisan('audit:prune')->assertExitCode(0);
    expect(AuditEvent::count())->toBe(0);
});
