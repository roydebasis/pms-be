<?php

use App\Actions\ApplyRentIncrementAction;
use App\Actions\RaiseRentIncrementProposalAction;
use App\Actions\ReviewRentIncrementProposalAction;
use App\Jobs\ApplyDueRentIncrementsJob;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\Property;
use App\Models\RentIncrementProposal;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

uses(TestCase::class);

function incrementLease(Organization $organization, int $leadDays = 7): Lease
{
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();

    return Lease::factory()->for($unit)->create([
        'status' => 'active',
        'rent_increment_mode' => 'manual_approval',
        'rent_increment_percent' => 10,
        'rent_increment_frequency_months' => 12,
        'rent_increment_proposal_lead_days' => $leadDays,
        'next_increment_due_date' => now()->addDays(5),
    ]);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

it('raises exactly one proposal at the configured lead days', function () {
    $organization = Organization::factory()->create();
    $lease = incrementLease($organization, 7);

    (new ApplyDueRentIncrementsJob)->handle(
        app(ApplyRentIncrementAction::class),
        app(RaiseRentIncrementProposalAction::class),
    );
    (new ApplyDueRentIncrementsJob)->handle(
        app(ApplyRentIncrementAction::class),
        app(RaiseRentIncrementProposalAction::class),
    );

    expect(RentIncrementProposal::where('lease_id', $lease->id)->count())->toBe(1)
        ->and(RentIncrementProposal::first()->effective_from->toDateString())
        ->toBe($lease->next_increment_due_date->toDateString());
});

it('does not raise a proposal before the lead window', function () {
    $organization = Organization::factory()->create();
    incrementLease($organization, 7)->update(['next_increment_due_date' => now()->addDays(20)]);

    (new ApplyDueRentIncrementsJob)->handle(
        app(ApplyRentIncrementAction::class),
        app(RaiseRentIncrementProposalAction::class),
    );

    expect(RentIncrementProposal::count())->toBe(0);
});

it('clamps a backdated approval to the review date', function () {
    $organization = Organization::factory()->create();
    $lease = incrementLease($organization);
    $lease->update(['next_increment_due_date' => now()->subMonth()]);
    $proposal = app(RaiseRentIncrementProposalAction::class)->execute($lease);
    $reviewer = User::factory()->create([
        'organization_id' => $organization->id,
        'password' => Hash::make('password'),
    ]);

    app(ReviewRentIncrementProposalAction::class)->approve($proposal, $reviewer);

    $revision = $lease->fresh()->rentRevisions()->latest('effective_from')->first();
    expect($revision->effective_from->toDateString())->toBe(now()->toDateString())
        ->and($lease->fresh()->next_increment_due_date->toDateString())
        ->toBe(now()->addMonths(12)->toDateString());
});
