<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('monthly_rent', 10, 2);
            $table->decimal('security_deposit', 10, 2)->default(0);
            $table->decimal('security_deposit_refunded', 10, 2)->nullable();
            $table->unsignedTinyInteger('rent_due_day')->default(1);
            $table->unsignedTinyInteger('late_fee_grace_days')->default(3);
            $table->enum('late_fee_type', ['flat', 'percentage'])->default('flat');
            $table->decimal('late_fee_amount', 10, 2)->default(0);
            $table->enum('status', ['draft', 'active', 'renewal_pending', 'expired', 'terminated'])->default('draft');
            $table->timestamp('signed_at')->nullable();
            $table->string('document_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
            $table->index(['end_date']);
        });

        Schema::create('lease_tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete(); // references the tenants table, not users
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['lease_id', 'tenant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lease_tenants');
        Schema::dropIfExists('leases');
    }
};
