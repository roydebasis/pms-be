<?php

use App\Console\Commands\SendLeaseExpiryWarnings;
use App\Console\Commands\SendRentDueReminders;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\LeaseExpiryWarning;
use App\Notifications\RentDueReminder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

uses(TestCase::class);

function notifySetup(): array
{
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create(['status' => 'active', 'end_date' => now()->addDays(10)]);
    $tenant = Tenant::create([
        'name' => 'Notify Renter', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);

    return [$organization, $lease, $tenant];
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('lists and marks renter notifications as read in isolation', function () {
    [, $lease, $tenant] = notifySetup();
    $tenant->notify(new LeaseExpiryWarning($lease));
    $other = Tenant::create([
        'name' => 'Other', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);
    $other->notify(new LeaseExpiryWarning($lease));

    $token = $tenant->createToken('renter')->plainTextToken;
    $response = $this->withToken($token)->getJson('/api/v1/renter/notifications')
        ->assertOk()->assertJsonCount(1, 'data');
    $id = $response->json('data.0.id');

    $this->withToken($token)->postJson("/api/v1/renter/notifications/{$id}/read")->assertOk();
    expect($tenant->fresh()->unreadNotifications->count())->toBe(0);

    $this->withToken($token)->postJson('/api/v1/renter/notifications/read-all')->assertOk();
    $this->withToken($token)->getJson('/api/v1/renter/notifications')
        ->assertOk()->assertJsonPath('data.0.read_at', fn ($value) => $value !== null);
});

it('sends rent-due and lease-expiry reminders once', function () {
    Notification::fake();
    [, $lease, $tenant] = notifySetup();
    $charge = RentCharge::factory()->for($lease)->create([
        'status' => 'pending', 'due_date' => now()->addDays(2),
    ]);
    $lease->attachTenant($tenant, true);

    (new SendRentDueReminders)->handle();
    (new SendRentDueReminders)->handle();
    (new SendLeaseExpiryWarnings)->handle();
    (new SendLeaseExpiryWarnings)->handle();

    Notification::assertSentToTimes($tenant, RentDueReminder::class, 1);
    Notification::assertSentToTimes($tenant, LeaseExpiryWarning::class, 1);
});

it('lists staff notifications for the authenticated user only', function () {
    $organization = Organization::factory()->create();
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->notify(new LeaseExpiryWarning(Lease::factory()->for(
        Unit::factory()->for(Property::factory()->for($organization)->create())->create()
    )->create()));

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $this->withToken($issued->plainTextToken)->getJson('/api/v1/notifications')
        ->assertOk()->assertJsonCount(1, 'data');
});
