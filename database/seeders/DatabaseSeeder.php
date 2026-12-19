<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Base/system data only. For sample organizations, users, leases, etc.
        // run DemoDataSeeder explicitly.
        $this->call([
            PermissionSeeder::class,
            PlanSeeder::class,
            PlatformAdminSeeder::class,
        ]);
    }
}
