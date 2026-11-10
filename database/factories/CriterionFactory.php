<?php

namespace Database\Factories;

use App\Enums\VerificationMode;
use App\Models\Criterion;
use App\Models\CriterionCategory;
use App\Models\RatingScale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Criterion>
 */
class CriterionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'criterion_category_id' => CriterionCategory::factory(),
            'rating_scale_id' => RatingScale::factory(),
            'code' => strtoupper(fake()->unique()->bothify('C##??')),
            'name' => fake()->sentence(2),
            'description' => fake()->sentence(),
            'weight' => 1,
            'verification_mode' => VerificationMode::Manual,
            'compliance_conditions' => null,
            'required_evidence' => null,
            'is_required' => true,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
