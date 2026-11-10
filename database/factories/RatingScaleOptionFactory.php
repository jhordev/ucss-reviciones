<?php

namespace Database\Factories;

use App\Models\RatingScale;
use App\Models\RatingScaleOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RatingScaleOption>
 */
class RatingScaleOptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rating_scale_id' => RatingScale::factory(),
            'label' => fake()->word(),
            'value' => fake()->unique()->numberBetween(0, 100),
            'sort_order' => 0,
        ];
    }
}
