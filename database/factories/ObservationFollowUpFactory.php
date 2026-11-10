<?php

namespace Database\Factories;

use App\Enums\ObservationStatus;
use App\Models\Observation;
use App\Models\ObservationFollowUp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ObservationFollowUp>
 */
class ObservationFollowUpFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'observation_id' => Observation::factory(),
            'review_id' => null,
            'previous_status' => ObservationStatus::Pending,
            'new_status' => ObservationStatus::Resolved,
            'comment' => fake()->sentence(),
            'verified_by' => null,
        ];
    }
}
