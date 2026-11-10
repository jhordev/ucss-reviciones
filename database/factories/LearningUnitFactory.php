<?php

namespace Database\Factories;

use App\Models\LearningUnit;
use App\Models\Syllabus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningUnit>
 */
class LearningUnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'syllabus_id' => Syllabus::factory(),
            'number' => fake()->unique()->numberBetween(1, 50),
            'name' => fake()->sentence(3),
            'learning_outcome' => fake()->sentence(),
            'start_week' => 1,
            'end_week' => 4,
        ];
    }
}
