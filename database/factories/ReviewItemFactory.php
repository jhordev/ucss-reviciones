<?php

namespace Database\Factories;

use App\Models\Criterion;
use App\Models\Review;
use App\Models\ReviewItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReviewItem>
 */
class ReviewItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'review_id' => Review::factory(),
            'criterion_id' => Criterion::factory(),
            'criterion_code' => 'R1',
            'criterion_name' => fake()->sentence(2),
            'criterion_description' => fake()->sentence(),
            'category_name' => fake()->sentence(3),
            'weight' => 1,
            'scale_snapshot' => [['label' => 'No', 'value' => 0], ['label' => 'Sí', 'value' => 1]],
        ];
    }
}
