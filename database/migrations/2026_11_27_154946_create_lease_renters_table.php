<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lease_renters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_renter_id')->constrained()->cascadeOnDelete();
            $table->string('renter_role', 30)->default('co_tenant');
            $table->string('invitation_status', 30)->default('not_invited');
            $table->string('tenancy_access_status', 30)->default('pending');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'lease_id', 'organization_renter_id'], 'lease_renters_membership_unique');
            $table->index(['organization_id', 'lease_id']);
            $table->index(['organization_renter_id', 'tenancy_access_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lease_renters');
    }
};
