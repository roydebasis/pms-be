<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table): void {
            $table->string('type')->default('flat')->after('unit_number');
            $table->string('floor')->nullable()->after('type');
            $table->timestamp('vacant_since')->nullable()->after('status');
            $table->index(['organization_id', 'status', 'vacant_since']);
        });

        DB::table('units')->where('status', 'vacant')
            ->update(['vacant_since' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'status', 'vacant_since']);
            $table->dropColumn(['type', 'floor', 'vacant_since']);
        });
    }
};
