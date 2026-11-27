<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('lease_tenants', 'lease_tenants_legacy');

        DB::table('lease_tenants_legacy')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                $lease = DB::table('leases')->find($row->lease_id);
                $tenant = DB::table('tenants')->find($row->tenant_id);

                if ($lease === null || $tenant === null) {
                    continue;
                }

                $profileId = DB::table('organization_renters')
                    ->where('organization_id', $lease->organization_id)
                    ->where('tenant_id', $tenant->id)
                    ->value('id');

                if ($profileId === null) {
                    $profileId = DB::table('organization_renters')->insertGetId([
                        'organization_id' => $lease->organization_id,
                        'tenant_id' => $tenant->id,
                        'name' => $tenant->name,
                        'email' => $tenant->email,
                        'email_normalized' => mb_strtolower(trim((string) $tenant->email)),
                        'phone' => $tenant->phone ?? '',
                        'status' => 'linked',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('lease_renters')->insertOrIgnore([
                    'organization_id' => $lease->organization_id,
                    'lease_id' => $lease->id,
                    'organization_renter_id' => $profileId,
                    'renter_role' => $row->is_primary ? 'primary' : 'co_tenant',
                    'invitation_status' => 'accepted',
                    'tenancy_access_status' => match ($lease->status) {
                        'active', 'renewal_pending' => 'active',
                        'expired', 'terminated' => 'ended',
                        default => 'pending',
                    },
                    'effective_from' => $lease->start_date,
                    'effective_to' => $lease->end_date,
                    'started_at' => $lease->status === 'active' ? $lease->created_at : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        DB::statement(<<<'SQL'
            CREATE VIEW lease_tenants AS
            SELECT lr.id, lr.lease_id, r.tenant_id,
                   CASE WHEN lr.renter_role = 'primary' THEN 1 ELSE 0 END AS is_primary,
                   lr.created_at, lr.updated_at
            FROM lease_renters lr
            INNER JOIN organization_renters r ON r.id = lr.organization_renter_id
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS lease_tenants');
        Schema::rename('lease_tenants_legacy', 'lease_tenants');
    }
};
