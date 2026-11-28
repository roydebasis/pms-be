<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Drop the AD-07 read-only compatibility view. The legacy pivot table is
     * retained as historical data; all reads now go through lease_renters.
     */
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS lease_tenants');
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            CREATE VIEW lease_tenants AS
            SELECT lr.id, lr.lease_id, r.tenant_id,
                   CASE WHEN lr.renter_role = 'primary' THEN 1 ELSE 0 END AS is_primary,
                   lr.created_at, lr.updated_at
            FROM lease_renters lr
            INNER JOIN organization_renters r ON r.id = lr.organization_renter_id
            SQL);
    }
};
