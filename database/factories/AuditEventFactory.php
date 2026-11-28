<?php

namespace Database\Factories;

use App\Models\AuditEvent;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditEvent>
 */
class AuditEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'actor_type' => 'system',
            'actor_id' => null,
            'entity_type' => 'test',
            'entity_id' => 1,
            'action' => 'created',
            'before' => null,
            'after' => ['value' => 'new'],
            'created_at' => now(),
        ];
    }
}
