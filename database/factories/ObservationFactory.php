<?php

namespace Database\Factories;

use App\Enums\ObservationStatus;
use App\Models\Course;
use App\Models\Observation;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Observation>
 */
class ObservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'review_id' => Review::factory(),
            'criterion_id' => null,
            'week_number' => null,
            'description' => fake()->sentence(),
            'status' => ObservationStatus::Pending,
            'created_by' => null,
        ];
    }
}
