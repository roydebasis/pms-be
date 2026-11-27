<?php

namespace Database\Seeders;

use App\Enums\PlatformAdminRole;
use App\Models\PlatformAdmin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('platform.bootstrap.email');
        $password = config('platform.bootstrap.password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            return;
        }

        PlatformAdmin::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('platform.bootstrap.name') ?: 'Platform Admin',
                'password' => Hash::make($password),
                'role' => PlatformAdminRole::ADMIN,
                'is_active' => true,
            ],
        );
    }
}
