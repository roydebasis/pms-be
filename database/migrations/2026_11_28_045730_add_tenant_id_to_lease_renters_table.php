<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F-23: make lease_renters self-sufficient for the Tenant <-> Lease
     * relationships so the lease_tenants compatibility view can be removed.
     */
    public function up(): void
    {
        Schema::table('lease_renters', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('organization_renter_id')
                ->constrained('tenants')->nullOnDelete();
            $table->index(['lease_id', 'tenant_id']);
        });

        DB::table('lease_renters')->whereNull('tenant_id')->chunkById(100, function ($memberships): void {
            foreach ($memberships as $membership) {
                DB::table('lease_renters')->where('id', $membership->id)->update([
                    'tenant_id' => DB::table('organization_renters')
                        ->where('id', $membership->organization_renter_id)
                        ->value('tenant_id'),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('lease_renters', function (Blueprint $table): void {
            $table->dropIndex(['lease_id', 'tenant_id']);
            $table->dropForeign(['tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }
};
