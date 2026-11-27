<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('organization_user')) {
            return;
        }

        DB::table('users')
            ->whereNotNull('organization_id')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    DB::table('organization_user')->insertOrIgnore([
                        'organization_id' => $user->organization_id,
                        'user_id' => $user->id,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Membership rows created by matching legacy users are indistinguishable
        // from deliberately created ones, so no automatic rollback is attempted.
    }
};
