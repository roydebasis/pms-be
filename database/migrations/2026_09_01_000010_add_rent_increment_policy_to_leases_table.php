<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leases', function (Blueprint $table) {
            $table->enum('rent_increment_mode', ['auto', 'manual_approval', 'none'])->default('manual_approval')->after('late_fee_amount');
            $table->decimal('rent_increment_percent', 5, 2)->nullable()->after('rent_increment_mode');
            $table->decimal('rent_increment_flat_amount', 10, 2)->nullable()->after('rent_increment_percent');
            $table->unsignedSmallInteger('rent_increment_frequency_months')->default(12)->after('rent_increment_flat_amount');
            $table->date('next_increment_due_date')->nullable()->after('rent_increment_frequency_months')->index();
        });
    }

    public function down(): void
    {
        Schema::table('leases', function (Blueprint $table) {
            $table->dropColumn([
                'rent_increment_mode', 'rent_increment_percent', 'rent_increment_flat_amount',
                'rent_increment_frequency_months', 'next_increment_due_date',
            ]);
        });
    }
};
