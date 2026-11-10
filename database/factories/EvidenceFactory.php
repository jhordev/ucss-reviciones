<?php

namespace Database\Factories;

use App\Enums\EvidenceType;
use App\Models\Evidence;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evidence>
 */
class EvidenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'evidenceable_type' => (new Review)->getMorphClass(),
            'evidenceable_id' => Review::factory(),
            'type' => EvidenceType::Link,
            'url' => fake()->url(),
            'description' => fake()->sentence(),
        ];
    }
}
