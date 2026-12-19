<?php

namespace Database\Seeders;

use App\Enums\InvitationStatus;
use App\Enums\LeaseRenterRole;
use App\Enums\RenterInvitationType;
use App\Enums\RenterProfileStatus;
use App\Enums\TenancyAccessStatus;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\LeaseGuarantor;
use App\Models\LeaseOccupant;
use App\Models\LeaseRentRevision;
use App\Models\MaintenanceRequest;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\PaymentRefund;
use App\Models\PaymentSession;
use App\Models\Plan;
use App\Models\Property;
use App\Models\RentCharge;
use App\Models\RenterAuditLog;
use App\Models\RenterInvitation;
use App\Models\Role;
use App\Models\SupportGrant;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Self-contained for local/demo use (idempotent base seeders).
        $this->call([
            PermissionSeeder::class,
            PlanSeeder::class,
            PlatformAdminSeeder::class,
        ]);

        $now = now();

        // -----------------------------------------------------------------
        // F-01/F-04: platform + plans come from base seeders above.
        // -----------------------------------------------------------------
        $starter = Plan::query()->where('slug', 'starter')->first();
        $growth = Plan::query()->where('slug', 'growth')->first();

        // -----------------------------------------------------------------
        // F-04/F-05: organizations (one active, one with different plan)
        // -----------------------------------------------------------------
        $org = Organization::query()->firstOrCreate(
            ['slug' => 'acme-property-group'],
            [
                'name' => 'Acme Property Group',
                'billing_email' => 'billing@acme.test',
                'subscription_status' => 'active',
                'plan_id' => $growth?->id ?? $starter?->id,
                'settings' => [
                    'currency' => 'BDT',
                    'vat_rate' => 5,
                    'timezone' => 'Asia/Dhaka',
                ],
            ]
        );
        $org->forceFill([
            'plan_id' => $growth?->id ?? $starter?->id,
            'subscription_status' => 'active',
            'settings' => array_merge((array) $org->settings, [
                'currency' => 'BDT',
                'vat_rate' => 5,
                'timezone' => 'Asia/Dhaka',
            ]),
        ])->save();

        $secondOrg = Organization::query()->firstOrCreate(
            ['slug' => 'harbor-homes'],
            [
                'name' => 'Harbor Homes',
                'billing_email' => 'billing@harbor.test',
                'subscription_status' => 'trialing',
                'plan_id' => $starter?->id,
                'trial_ends_at' => $now->copy()->addDays(14),
                'settings' => ['currency' => 'BDT', 'timezone' => 'Asia/Dhaka'],
            ]
        );

        // -----------------------------------------------------------------
        // F-06: staff users + org roles/memberships
        // -----------------------------------------------------------------
        $orgAdmin = $this->staffUser($org, 'Jane OrgAdmin', 'orgadmin@acme.test', 'org_admin');
        $manager = $this->staffUser($org, 'Mina Manager', 'manager@acme.test', 'manager');
        $accountant = $this->staffUser($org, 'Arif Accountant', 'accountant@acme.test', 'accountant');
        $maintenance = $this->staffUser($org, 'Rafi Maintenance', 'maintenance@acme.test', 'maintenance_staff');
        $this->staffUser($secondOrg, 'Harbor Owner', 'owner@harbor.test', 'owner');

        // F-34: avatar/logo demo files
        $this->putDemoFile($orgAdmin, 'avatar_path', 'avatars/users/'.$orgAdmin->id.'.svg', $this->svgAvatar('JA'));
        $this->putDemoFile($org, 'logo_path', 'logos/organizations/'.$org->id.'.svg', $this->svgAvatar('AC'));

        // -----------------------------------------------------------------
        // F-05/F-26: properties and units (vacant/occupied/maintenance)
        // -----------------------------------------------------------------
        $property = Property::query()->firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'Riverside Apartments'],
            [
                'owner_id' => $orgAdmin->id,
                'type' => 'residential',
                'address_line_1' => '123 River St',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'postal_code' => '1207',
                'country' => 'BD',
            ]
        );

        $propertyTwo = Property::query()->firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'Lakeview Tower'],
            [
                'owner_id' => $orgAdmin->id,
                'type' => 'residential',
                'address_line_1' => '45 Lake Road',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'postal_code' => '1212',
                'country' => 'BD',
            ]
        );

        $unit101 = Unit::query()->firstOrCreate(
            ['organization_id' => $org->id, 'property_id' => $property->id, 'unit_number' => '101'],
            [
                'type' => 'flat',
                'floor' => '1',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'square_feet' => 850,
                'base_rent' => 25000.00,
                'status' => 'occupied',
                'vacant_since' => null,
            ]
        );
        $unit101->forceFill(['status' => 'occupied', 'vacant_since' => null])->save();

        $unit102 = Unit::query()->firstOrCreate(
            ['organization_id' => $org->id, 'property_id' => $property->id, 'unit_number' => '102'],
            [
                'type' => 'flat',
                'floor' => '1',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'square_feet' => 1100,
                'base_rent' => 32000.00,
                'status' => 'vacant',
                'vacant_since' => $now->copy()->subDays(20),
            ]
        );

        $unit201 = Unit::query()->firstOrCreate(
            ['organization_id' => $org->id, 'property_id' => $propertyTwo->id, 'unit_number' => '201'],
            [
                'type' => 'flat',
                'floor' => '2',
                'bedrooms' => 1,
                'bathrooms' => 1,
                'square_feet' => 550,
                'base_rent' => 18000.00,
                'status' => 'under_maintenance',
                'vacant_since' => null,
            ]
        );

        // -----------------------------------------------------------------
        // F-07/F-08/F-09/F-11: renter identity, org profile, lease, membership
        // -----------------------------------------------------------------
        $tenant = Tenant::query()->firstOrCreate(
            ['email' => 'tenant@acme.test'],
            [
                'name' => 'Tom Tenant',
                'password' => Hash::make('password'),
                'phone' => '+8801700000001',
                'email_verified_at' => $now->copy()->subDays(30),
            ]
        );
        $this->putDemoFile($tenant, 'avatar_path', 'avatars/tenants/'.$tenant->id.'.svg', $this->svgAvatar('TT'));

        $lease = Lease::query()->firstOrCreate(
            ['organization_id' => $org->id, 'unit_id' => $unit101->id, 'start_date' => $now->copy()->subMonths(3)->startOfMonth()->toDateString()],
            [
                'end_date' => $now->copy()->addMonths(9)->endOfMonth(),
                'monthly_rent' => 25000.00,
                'security_deposit' => 25000.00,
                'rent_due_day' => 1,
                'status' => 'active',
                'signed_at' => $now->copy()->subMonths(3),
                'rent_increment_mode' => 'manual_approval',
                'rent_increment_percent' => 10,
                'rent_increment_frequency_months' => 12,
                'next_increment_due_date' => $now->copy()->addMonths(9)->startOfMonth(),
            ]
        );

        $profile = OrganizationRenter::query()->firstOrCreate(
            ['organization_id' => $org->id, 'tenant_id' => $tenant->id],
            [
                'name' => $tenant->name,
                'email' => $tenant->email,
                'phone' => $tenant->phone ?? '+8801700000001',
                'status' => RenterProfileStatus::LINKED,
            ]
        );
        if (! $lease->renters()->where('tenant_id', $tenant->id)->exists()) {
            $lease->renters()->create([
                'organization_id' => $org->id,
                'organization_renter_id' => $profile->id,
                'tenant_id' => $tenant->id,
                'renter_role' => LeaseRenterRole::PRIMARY,
                'invitation_status' => InvitationStatus::ACCEPTED,
                'tenancy_access_status' => TenancyAccessStatus::ACTIVE,
                'effective_from' => $lease->start_date,
                'effective_to' => $lease->end_date,
                'started_at' => $now->copy()->subMonths(3),
            ]);
        }

        LeaseRentRevision::query()->firstOrCreate(
            ['lease_id' => $lease->id, 'effective_from' => $lease->start_date->toDateString()],
            [
                'organization_id' => $org->id,
                'monthly_rent' => 25000.00,
                'reason' => 'Initial lease rent',
            ]
        );

        // -----------------------------------------------------------------
        // F-08: occupants + guarantor (with F-32 identity document)
        // -----------------------------------------------------------------
        $occupant = LeaseOccupant::query()->firstOrCreate(
            ['lease_id' => $lease->id, 'email' => 'occupant@acme.test'],
            [
                'organization_id' => $org->id,
                'submitted_by_tenant_id' => $tenant->id,
                'name' => 'Nadia Occupant',
                'phone' => '+8801700000002',
                'relationship' => 'spouse',
                'identity_document_type' => 'nid',
                'identity_document_number' => '1990123456789',
                'date_of_birth' => '1990-05-10',
            ]
        );
        $this->putDemoFile(
            $occupant,
            'identity_document_path',
            'occupant-identity-documents/'.$org->id.'/'.$lease->id.'/'.$occupant->id.'.pdf',
            "%PDF-1.4\n% demo identity document\n"
        );
        $occupant->forceFill([
            'identity_document_original_name' => 'nid.pdf',
            'identity_document_mime' => 'application/pdf',
            'identity_document_size' => 34,
            'identity_document_uploaded_at' => $now->copy()->subDays(10),
        ])->save();

        LeaseGuarantor::query()->firstOrCreate(
            ['lease_id' => $lease->id, 'email' => 'guarantor@acme.test'],
            [
                'organization_id' => $org->id,
                'name' => 'Gina Guarantor',
                'phone' => '+8801700000003',
                'portal_access' => false,
            ]
        );

        // -----------------------------------------------------------------
        // F-10: renter invitation (pending + accepted example)
        // -----------------------------------------------------------------
        $invitedProfile = OrganizationRenter::query()->firstOrCreate(
            ['organization_id' => $org->id, 'email' => 'invited@acme.test'],
            ['name' => 'Ivy Invitee', 'phone' => '+8801700000004', 'status' => RenterProfileStatus::UNLINKED]
        );
        RenterInvitation::query()->firstOrCreate(
            ['organization_id' => $org->id, 'email' => 'invited@acme.test', 'status' => InvitationStatus::PENDING],
            [
                'organization_renter_id' => $invitedProfile->id,
                'email_normalized' => 'invited@acme.test',
                'invitation_token_hash' => hash('sha256', 'demo-invitation-token'),
                'invitation_type' => RenterInvitationType::NEW_RENTER,
                'expires_at' => $now->copy()->addDays(7),
                'invited_by_user_id' => $manager->id,
                'context' => ['lease_id' => $lease->id, 'demo' => true],
            ]
        );

        // -----------------------------------------------------------------
        // F-12/F-30: rent charges (paid, partial, pending) with VAT/currency
        // -----------------------------------------------------------------
        $paidCharge = $this->charge($org->id, $lease, $now->copy()->subMonths(2), 25000, 25000, 'paid');
        $partialCharge = $this->charge($org->id, $lease, $now->copy()->subMonth(), 25000, 10000, 'partial');
        $pendingCharge = $this->charge($org->id, $lease, $now->copy()->startOfMonth(), 25000, 0, 'pending');

        // -----------------------------------------------------------------
        // F-13/F-27: payments + proof
        // -----------------------------------------------------------------
        $payment = Payment::query()->firstOrCreate(
            ['lease_id' => $lease->id, 'rent_charge_id' => $paidCharge->id, 'amount' => 25000.00, 'method' => 'bank_transfer'],
            [
                'organization_id' => $org->id,
                'paid_by_user_id' => $accountant->id,
                'currency' => 'BDT',
                'status' => 'succeeded',
                'meta' => ['reference' => 'BANK-DEMO-001'],
            ]
        );

        $partialPayment = Payment::query()->firstOrCreate(
            ['lease_id' => $lease->id, 'rent_charge_id' => $partialCharge->id, 'amount' => 10000.00, 'method' => 'cash'],
            [
                'organization_id' => $org->id,
                'paid_by_user_id' => $accountant->id,
                'currency' => 'BDT',
                'status' => 'succeeded',
            ]
        );

        $proof = PaymentProof::query()->firstOrCreate(
            ['payment_id' => $payment->id, 'original_name' => 'bank-receipt.pdf'],
            [
                'organization_id' => $org->id,
                'lease_id' => $lease->id,
                'uploaded_by_user_id' => $accountant->id,
                'path' => 'payment-proofs/'.$org->id.'/'.$lease->id.'/'.$payment->id.'/receipt.pdf',
                'mime' => 'application/pdf',
                'size' => 34,
            ]
        );
        Storage::disk('local')->put($proof->path, "%PDF-1.4\n% demo payment proof\n");

        // -----------------------------------------------------------------
        // F-31: SSLCommerz payment session + refund record
        // -----------------------------------------------------------------
        $session = PaymentSession::query()->firstOrCreate(
            ['tran_id' => 'DEMO-SSL-0001'],
            [
                'organization_id' => $org->id,
                'lease_id' => $lease->id,
                'rent_charge_id' => $pendingCharge->id,
                'amount' => 25000.00,
                'currency' => 'BDT',
                'method' => 'sslcommerz',
                'payer_type' => 'tenant',
                'payer_id' => $tenant->id,
                'status' => PaymentSession::PENDING,
                'expires_at' => $now->copy()->addHour(),
                'meta' => ['demo' => true],
            ]
        );

        PaymentRefund::query()->firstOrCreate(
            ['payment_id' => $payment->id, 'refund_trans_id' => 'DEMO-REF-0001'],
            [
                'organization_id' => $org->id,
                'amount' => 1000.00,
                'remarks' => 'Demo partial refund',
                'status' => PaymentRefund::REFUNDED,
                'requested_by_type' => 'user',
                'requested_by_id' => $accountant->id,
                'applied_at' => $now->copy()->subDay(),
            ]
        );

        // -----------------------------------------------------------------
        // F-33: lease documents (shared + staff_only) and checklist coverage
        // -----------------------------------------------------------------
        $this->demoDocument($org, $lease, 'agreement', 'signed-lease.pdf', true);
        $this->demoDocument($org, $lease, 'insurance', 'insurance.pdf', true);
        $this->demoDocument($org, $lease, 'income_proof', 'income-proof.pdf', false);

        // -----------------------------------------------------------------
        // F-24: expenses
        // -----------------------------------------------------------------
        Expense::query()->firstOrCreate(
            ['organization_id' => $org->id, 'property_id' => $property->id, 'vendor' => 'FixIt Plumbing', 'spent_at' => $now->copy()->subDays(5)->toDateString()],
            [
                'category' => 'maintenance',
                'amount' => 3500.00,
                'note' => 'Kitchen sink repair',
                'receipt_path' => null,
            ]
        );

        // -----------------------------------------------------------------
        // F-20: maintenance request + comment
        // -----------------------------------------------------------------
        $request = MaintenanceRequest::query()->firstOrCreate(
            ['organization_id' => $org->id, 'unit_id' => $unit101->id, 'title' => 'Leaking kitchen tap'],
            [
                'reported_by_user_id' => $orgAdmin->id,
                'reported_by_tenant_id' => $tenant->id,
                'assigned_to_user_id' => $maintenance->id,
                'description' => 'Tap leaks when fully opened.',
                'category' => 'plumbing',
                'priority' => 'medium',
                'status' => 'in_progress',
                'sla_due_at' => $now->copy()->addDay(),
            ]
        );
        $request->comments()->firstOrCreate(
            ['body' => 'Maintenance team scheduled a visit tomorrow.'],
            ['user_id' => $manager->id, 'tenant_id' => null]
        );

        // -----------------------------------------------------------------
        // F-29: audit events / renter audit log
        // -----------------------------------------------------------------
        AuditEvent::query()->firstOrCreate(
            ['organization_id' => $org->id, 'entity_type' => Lease::class, 'entity_id' => $lease->id, 'action' => 'created'],
            [
                'actor_type' => 'user',
                'actor_id' => $orgAdmin->id,
                'before' => null,
                'after' => ['status' => 'active', 'monthly_rent' => '25000.00'],
                'ip' => '127.0.0.1',
                'user_agent' => 'demo-seeder',
                'created_at' => $now->copy()->subMonths(3),
            ]
        );

        RenterAuditLog::query()->firstOrCreate(
            ['event_type' => 'renter.invitation.created', 'renter_invitation_id' => RenterInvitation::query()->where('email', 'invited@acme.test')->value('id')],
            [
                'actor_type' => 'user',
                'actor_id' => $manager->id,
                'organization_id' => $org->id,
                'tenant_id' => null,
                'organization_renter_id' => $invitedProfile->id,
                'lease_id' => $lease->id,
                'meta' => ['demo' => true],
                'ip' => '127.0.0.1',
                'user_agent' => 'demo-seeder',
                'created_at' => $now->copy()->subDays(2),
            ]
        );

        // -----------------------------------------------------------------
        // F-21: support grant (platform admin must exist; seeded separately)
        // -----------------------------------------------------------------
        $platformAdminId = DB::table('platform_admins')->value('id');
        if ($platformAdminId) {
            SupportGrant::query()->firstOrCreate(
                ['platform_admin_id' => $platformAdminId, 'organization_id' => $org->id, 'reason' => 'Demo support access'],
                ['expires_at' => $now->copy()->addDays(7)]
            );
        }

        // -----------------------------------------------------------------
        // F-22: notifications (database channel rows)
        // -----------------------------------------------------------------
        $this->demoNotification($orgAdmin, 'New maintenance request', 'A leaking kitchen tap was reported for Unit 101.');
        $this->demoNotification($tenant, 'Rent charge available', 'Your rent charge for this month is available.');

        // -----------------------------------------------------------------
        // F-15: rent increment proposal
        // -----------------------------------------------------------------
        DB::table('rent_increment_proposals')->updateOrInsert(
            ['lease_id' => $lease->id, 'effective_from' => $now->copy()->addMonths(9)->startOfMonth()->toDateString()],
            [
                'organization_id' => $org->id,
                'current_rent' => 25000.00,
                'proposed_rent' => 27500.00,
                'approved_rent' => null,
                'basis' => '10% annual increase',
                'status' => 'pending',
                'reviewed_by_user_id' => null,
                'reviewed_at' => null,
                'review_note' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        // keep a second payment as context marker for the demo
        $partialPayment->unsetRelation('rentCharge');

        $this->command?->info('Demo data seeded for Acme Property Group / Harbor Homes.');
        $this->command?->info('Logins (password: "password"): orgadmin@acme.test, manager@acme.test, accountant@acme.test, maintenance@acme.test, tenant@acme.test');
    }

    private function staffUser(Organization $org, string $name, string $email, string $roleName): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'organization_id' => $org->id,
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $user->forceFill(['organization_id' => $org->id, 'name' => $name])->save();

        $role = Role::query()->where('organization_id', $org->id)->where('name', $roleName)->first();
        if ($role && ! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        $org->memberUsers()->syncWithoutDetaching([$user->id => ['is_active' => true]]);

        return $user;
    }

    private function charge(int $orgId, Lease $lease, Carbon $month, float $due, float $paid, string $status): RentCharge
    {
        $periodStart = $month->copy()->startOfMonth();

        return RentCharge::query()->updateOrCreate(
            ['lease_id' => $lease->id, 'period_start' => $periodStart->toDateString()],
            [
                'organization_id' => $orgId,
                'period_end' => $periodStart->copy()->endOfMonth()->toDateString(),
                'due_date' => $periodStart->copy()->addDays(4)->toDateString(),
                'amount_due' => $due,
                'amount_paid' => $paid,
                'currency' => 'BDT',
                'vat_rate' => 5,
                'vat_amount' => round($due * 0.05, 2),
                'late_fee_applied' => 0,
                'status' => $status,
            ]
        );
    }

    private function demoDocument(Organization $org, Lease $lease, string $category, string $name, bool $shared): void
    {
        $path = 'documents/'.$org->id.'/'.$lease->id.'/'.$name;
        Storage::disk('local')->put($path, "%PDF-1.4\n% demo {$category}\n");

        Document::query()->firstOrCreate(
            ['lease_id' => $lease->id, 'category' => $category, 'name' => $name],
            [
                'organization_id' => $org->id,
                'path' => $path,
            ]
        );
    }

    private function putDemoFile(object $model, string $column, string $path, string $contents): void
    {
        Storage::disk('local')->put($path, $contents);
        $model->forceFill([$column => $path])->save();
    }

    private function svgAvatar(string $label): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128"><rect width="100%" height="100%" fill="#2f6f4e"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" font-size="42" fill="#ffffff" font-family="Arial">'.$label.'</text></svg>';
    }

    private function demoNotification(object $notifiable, string $title, string $body): void
    {
        $type = $notifiable instanceof Tenant ? Tenant::class : User::class;

        $existing = DB::table('notifications')
            ->where('notifiable_type', $type)
            ->where('notifiable_id', $notifiable->id)
            ->where('type', 'App\\Notifications\\DemoNotification')
            ->get()
            ->contains(function (object $row) use ($title): bool {
                $data = json_decode((string) $row->data, true);

                return is_array($data) && ($data['title'] ?? null) === $title;
            });

        if ($existing) {
            return;
        }

        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\DemoNotification',
            'notifiable_type' => $type,
            'notifiable_id' => $notifiable->id,
            'data' => json_encode(['title' => $title, 'body' => $body], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
