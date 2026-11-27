<?php

namespace Database\Seeders;

use App\Models\Lease;
use App\Models\LeaseRentRevision;
use App\Models\Organization;
use App\Models\PlatformAdmin;
use App\Models\Property;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionSeeder::class);
        $this->call(PlanSeeder::class);

        // Platform staff are a separate identity with explicit abilities
        // (DQ-02). The seeder only creates one when PLATFORM_ADMIN_* is set.
        $this->call(PlatformAdminSeeder::class);

        $org = Organization::create([
            'name' => 'Acme Property Group',
            'slug' => 'acme-property-group',
            'billing_email' => 'billing@acme.test',
            'subscription_status' => 'active',
        ]);
        // Organization::booted() auto-provisions the org-scoped default roles
        // (org_admin, owner, property_manager, manager, landlord, accountant,
        // tenant, maintenance_staff) with their permission bundle defaults.

        $orgAdmin = User::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Jane OrgAdmin',
            'email' => 'orgadmin@acme.test',
            'password' => Hash::make('password'),
        ]);
        // Assign by instance, not by name string — see the caveat in app/Models/Role.php
        // about findByName() ambiguity outside an authenticated request context.
        $orgAdminRole = Role::where('organization_id', $org->id)->where('name', 'org_admin')->firstOrFail();
        $orgAdmin->assignRole($orgAdminRole);

        $property = Property::create([
            'organization_id' => $org->id,
            'owner_id' => $orgAdmin->id,
            'name' => 'Riverside Apartments',
            'type' => 'residential',
            'address_line_1' => '123 River St',
            'city' => 'Austin',
            'state' => 'TX',
            'postal_code' => '78701',
            'country' => 'US',
        ]);

        $unit = Unit::create([
            'organization_id' => $org->id,
            'property_id' => $property->id,
            'unit_number' => '101',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'square_feet' => 850,
            'base_rent' => 1650.00,
            'status' => 'occupied',
        ]);

        // Renters are global Tenant identities, not staff Users. Assigning a
        // User id to lease_tenants.tenant_id violates the foreign key, and a
        // renter must not receive org-scoped Spatie roles.
        $tenant = Tenant::create([
            'name' => 'Tom Tenant',
            'email' => 'tenant@acme.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $lease = Lease::create([
            'organization_id' => $org->id,
            'unit_id' => $unit->id,
            'start_date' => now()->subMonths(3)->startOfMonth(),
            'end_date' => now()->addMonths(9)->endOfMonth(),
            'monthly_rent' => 1650.00,
            'security_deposit' => 1650.00,
            'rent_due_day' => 1,
            'status' => 'active',
            'signed_at' => now()->subMonths(3),
            'rent_increment_mode' => 'manual_approval',
            'rent_increment_percent' => 10,
            'rent_increment_frequency_months' => 12,
            'next_increment_due_date' => now()->addMonths(9),
        ]);

        $lease->attachTenant($tenant, true);

        LeaseRentRevision::create([
            'organization_id' => $org->id,
            'lease_id' => $lease->id,
            'monthly_rent' => 1650.00,
            'effective_from' => $lease->start_date,
            'reason' => 'Initial lease rent',
        ]);

        $this->command->info('Seeded demo org "Acme Property Group". Logins (password: "password"):');
        $this->command->info('  orgadmin@acme.test       (org_admin role)');
        $this->command->info('  tenant@acme.test         (renter / tenant guard)');
        if (PlatformAdmin::query()->exists()) {
            $this->command->info('  platform admin           (see PLATFORM_ADMIN_EMAIL)');
        }
    }
}
