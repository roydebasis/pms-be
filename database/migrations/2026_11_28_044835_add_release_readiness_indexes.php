<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for the audit dedupe lookups introduced by F-21/F-22 and a
     * uniqueness rule for guarantor emails on a lease.
     */
    public function up(): void
    {
        Schema::table('renter_audit_logs', function (Blueprint $table): void {
            $table->index(['event_type', 'created_at']);
        });

        Schema::table('lease_guarantors', function (Blueprint $table): void {
            $table->unique(['lease_id', 'email'], 'lease_guarantors_lease_email_unique');
        });
    }

    public function down(): void
    {
        Schema::table('lease_guarantors', function (Blueprint $table): void {
            $table->dropUnique('lease_guarantors_lease_email_unique');
        });

        Schema::table('renter_audit_logs', function (Blueprint $table): void {
            $table->dropIndex(['event_type', 'created_at']);
        });
    }
};
