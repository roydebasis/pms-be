<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_renters', function (Blueprint $table): void {
            $table->string('nid')->nullable()->after('phone');
            $table->index(['organization_id', 'nid']);
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->foreignId('organization_renter_id')->nullable()
                ->after('lease_id')->constrained()->nullOnDelete();
            $table->foreignId('property_id')->nullable()
                ->after('organization_renter_id')->constrained()->cascadeOnDelete();
            $table->index(['organization_id', 'category', 'organization_renter_id']);
            $table->index(['organization_id', 'category', 'property_id']);
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'category', 'organization_renter_id']);
            $table->dropIndex(['organization_id', 'category', 'property_id']);
            $table->dropForeign(['organization_renter_id']);
            $table->dropForeign(['property_id']);
            $table->dropColumn(['organization_renter_id', 'property_id']);
        });

        Schema::table('organization_renters', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'nid']);
            $table->dropColumn('nid');
        });
    }
};
