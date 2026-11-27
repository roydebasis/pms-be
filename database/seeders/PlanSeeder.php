<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Starter', 'slug' => 'starter', 'amount' => 0, 'trial_days' => 15],
            ['name' => 'Growth', 'slug' => 'growth', 'amount' => 4999, 'trial_days' => 15],
            ['name' => 'Enterprise', 'slug' => 'enterprise', 'amount' => 9999, 'trial_days' => 30],
        ] as $plan) {
            Plan::firstOrCreate(['slug' => $plan['slug']], array_merge($plan, [
                'currency' => 'BDT',
                'billing_interval' => 'monthly',
                'is_active' => true,
            ]));
        }
    }
}
