<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\PlatformAdmin;
use App\Models\SupportGrant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportGrant>
 */
class SupportGrantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'platform_admin_id' => PlatformAdmin::factory(),
            'organization_id' => Organization::factory(),
            'lease_id' => null,
            'expires_at' => now()->addDays(7),
            'revoked_at' => null,
            'reason' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'revoked_at' => now()->subMinute(),
        ]);
    }
}
