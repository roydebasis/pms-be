<?php

use App\Actions\ReviewRentIncrementProposalAction;
use App\Jobs\ApplyDueRentIncrementsJob;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\Property;
use App\Models\RentIncrementProposal;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\RentIncrementProposalRaised;
use App\Notifications\TenantRentIncrementApproved;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->organization = Organization::create([
        'name' => 'Increment Org '.fake()->unique()->numberBetween(1, 100000),
        'billing_email' => 'billing@example.test',
    ]);

    $this->property = Property::create([
        'organization_id' => $this->organization->id,
        'name' => 'Main Building',
        'address_line_1' => '1 Main Street',
        'city' => 'Austin',
    ]);

    $this->unit = Unit::create([
        'organization_id' => $this->organization->id,
        'property_id' => $this->property->id,
        'unit_number' => '101',
        'base_rent' => 1000,
    ]);

    $this->lease = Lease::create([
        'organization_id' => $this->organization->id,
        'unit_id' => $this->unit->id,
        'start_date' => now()->subYear(),
        'end_date' => now()->addYear(),
        'monthly_rent' => 1000,
        'status' => 'active',
        'rent_increment_mode' => 'manual_approval',
        'rent_increment_percent' => 10,
        'rent_increment_frequency_months' => 12,
        'next_increment_due_date' => now()->subDay()->toDateString(),
    ]);

    $this->tenant = Tenant::create([
        'name' => 'Lease Renter',
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);

    $this->lease->attachTenant($this->tenant, true);
});

function managerWithRole(Organization $organization, string $roleName): User
{
    $user = User::factory()->create(['organization_id' => $organization->id]);
    $role = Role::where('organization_id', $organization->id)
        ->where('name', $roleName)
        ->firstOrFail();
    $user->assignRole($role);

    return $user;
}

it('notifies organization admins of a proposal raised by the scheduled job', function () {
    Notification::fake([RentIncrementProposalRaised::class, TenantRentIncrementApproved::class]);

    $admin = managerWithRole($this->organization, 'org_admin');
    $manager = managerWithRole($this->organization, 'property_manager');
    $unrelated = User::factory()->create(['organization_id' => $this->organization->id]);

    dispatch(new ApplyDueRentIncrementsJob);

    expect(RentIncrementProposal::where('lease_id', $this->lease->id)->count())->toBe(1);

    Notification::assertSentTo($admin, RentIncrementProposalRaised::class);
    Notification::assertSentTo($manager, RentIncrementProposalRaised::class);
    Notification::assertNotSentTo($unrelated, RentIncrementProposalRaised::class);
});

it('notifies tenant models when a proposal is approved', function () {
    Notification::fake([RentIncrementProposalRaised::class, TenantRentIncrementApproved::class]);

    $proposal = RentIncrementProposal::create([
        'organization_id' => $this->organization->id,
        'lease_id' => $this->lease->id,
        'current_rent' => 1000,
        'proposed_rent' => 1100,
        'effective_from' => now()->addMonth()->toDateString(),
        'status' => 'pending',
    ]);

    $reviewer = managerWithRole($this->organization, 'org_admin');

    app(ReviewRentIncrementProposalAction::class)->approve($proposal, $reviewer);

    Notification::assertSentTo($this->tenant, TenantRentIncrementApproved::class);
    expect($proposal->fresh()->approved_rent)->toBe('1100.00');
});
