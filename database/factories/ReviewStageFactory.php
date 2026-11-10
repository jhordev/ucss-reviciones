<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\ReviewStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReviewStage>
 */
class ReviewStageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_period_id' => AcademicPeriod::factory(),
            'number' => 1,
            'name' => 'Primera revisión',
            'start_week' => 1,
            'end_week' => 6,
            'opens_on' => null,
            'closes_on' => null,
        ];
    }
}
