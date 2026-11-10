<?php

namespace Database\Factories;

use App\Models\CriterionCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CriterionCategory>
 */
class CriterionCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('#.#'),
            'name' => fake()->sentence(3),
            'sort_order' => 0,
        ];
    }
}
