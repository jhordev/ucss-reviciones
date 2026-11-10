<?php

namespace Database\Factories;

use App\Models\RatingScale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RatingScale>
 */
class RatingScaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Escala '.fake()->unique()->word(),
            'description' => null,
            'is_active' => true,
        ];
    }
}
