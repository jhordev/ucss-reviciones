<?php

namespace Database\Factories;

use App\Enums\AcademicPeriodStatus;
use App\Models\AcademicPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicPeriod>
 */
class AcademicPeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('20##-').fake()->randomElement(['I', 'II']),
            'name' => 'Semestre académico',
            'starts_on' => now()->startOfMonth(),
            'ends_on' => now()->startOfMonth()->addWeeks(17),
            'total_weeks' => 17,
            'status' => AcademicPeriodStatus::Active,
        ];
    }
}
