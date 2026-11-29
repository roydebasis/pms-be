<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the single optional avatar slot for a platform admin (F-34).
     */
    public function up(): void
    {
        Schema::table('platform_admins', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable();
        });
    }

    /**
     * Reverse the migration. Stored files are not deleted by the rollback.
     */
    public function down(): void
    {
        Schema::table('platform_admins', function (Blueprint $table): void {
            $table->dropColumn('avatar_path');
        });
    }
};
