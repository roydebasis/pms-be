<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\Lease;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lease_id' => Lease::factory(),
            'category' => 'lease',
            'name' => fake()->word().'.pdf',
            'path' => 'documents/'.fake()->uuid().'.pdf',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Document $document): void {
            if ($document->lease_id !== null) {
                $document->organization_id = $document->lease->organization_id;
            }
        });
    }
}
