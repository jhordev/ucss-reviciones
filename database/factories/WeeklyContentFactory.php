<?php

namespace Database\Factories;

use App\Models\Syllabus;
use App\Models\WeeklyContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyContent>
 */
class WeeklyContentFactory extends Factory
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
            'learning_unit_id' => null,
            'week_number' => fake()->unique()->numberBetween(1, 17),
            'topic' => fake()->sentence(4),
            'planned_activities' => null,
            'expected_resources' => null,
        ];
    }
}
