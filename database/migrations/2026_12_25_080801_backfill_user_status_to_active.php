<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill legacy users whose status ended up null/empty and guarantee the
     * column stays non-null with the active default.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'status')) {
            return;
        }

        DB::table('users')
            ->whereNull('status')
            ->orWhere('status', '')
            ->update(['status' => 'active']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('status')->default('active')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        // Data backfill is intentionally irreversible; the original migration
        // owns dropping the column.
    }
};
