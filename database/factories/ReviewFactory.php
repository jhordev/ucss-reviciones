<?php

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Models\Course;
use App\Models\Review;
use App\Models\ReviewStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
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
            'review_stage_id' => ReviewStage::factory(),
            'reviewer_id' => null,
            'status' => ReviewStatus::Pending,
        ];
    }
}
