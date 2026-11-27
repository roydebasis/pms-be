<?php

use App\Actions\GenerateInvoicePdfAction;
use App\Jobs\DeliverInvoiceJob;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\InvoiceDeliveryFailed;
use App\Notifications\RentInvoiceAvailable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

function invoiceLease(Organization $organization): Lease
{
    $property = Property::factory()->for($organization)->create();
    $unit = Unit::factory()->for($property)->create();

    return Lease::factory()->for($unit)->create(['status' => 'active']);
}

function invoiceAdmin(Organization $organization): User
{
    $admin = User::factory()->create();
    OrganizationMembership::factory()->for($admin)->for($organization, 'organization')->create();
    $role = Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail();
    $admin->assignRole($role);

    return $admin;
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake();
    Notification::fake();
});

it('generates a PDF and notifies tenants once', function () {
    $organization = Organization::factory()->create();
    $lease = invoiceLease($organization);
    $tenant = Tenant::create([
        'name' => 'Renter', 'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password'), 'email_verified_at' => now(),
    ]);
    $lease->attachTenant($tenant, true);
    $charge = RentCharge::factory()->for($lease)->create();

    (new DeliverInvoiceJob($charge))->handle(app(GenerateInvoicePdfAction::class));

    expect($charge->fresh()->invoice_delivery_status)->toBe('sent')
        ->and(Storage::exists($charge->fresh()->invoice_pdf_path))->toBeTrue();
    Notification::assertSentTo($tenant, RentInvoiceAvailable::class);
});

it('flags final failure and alerts organization admins', function () {
    $organization = Organization::factory()->create();
    $charge = RentCharge::factory()->for(invoiceLease($organization))->create();
    $admin = invoiceAdmin($organization);
    $job = new DeliverInvoiceJob($charge);

    expect($job->tries)->toBe(3)
        ->and($job->backoff())->toBe([900, 3600]);

    $job->failed(new Exception('hard bounce'));

    expect($charge->fresh()->invoice_delivery_status)->toBe('failed')
        ->and($charge->fresh()->invoice_delivery_failed_at)->not->toBeNull();
    Notification::assertSentTo($admin, InvoiceDeliveryFailed::class);
});

it('queues a manual resend for a failed invoice', function () {
    Queue::fake();
    $organization = Organization::factory()->create();
    $charge = RentCharge::factory()->for(invoiceLease($organization))->create([
        'invoice_delivery_status' => 'failed',
    ]);
    $issued = invoiceAdmin($organization)->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $this->withToken($issued->plainTextToken)
        ->postJson("/api/v1/rent-charges/{$charge->id}/resend-invoice")
        ->assertOk();

    expect($charge->fresh()->invoice_delivery_status)->toBe('not_sent');
    Queue::assertPushed(DeliverInvoiceJob::class);
});
