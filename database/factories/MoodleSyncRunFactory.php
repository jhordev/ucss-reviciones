<?php

namespace Database\Factories;

use App\Enums\MoodleSyncStatus;
use App\Models\Course;
use App\Models\MoodleSyncRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MoodleSyncRun>
 */
class MoodleSyncRunFactory extends Factory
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
            'review_id' => null,
            'triggered_by' => null,
            'status' => MoodleSyncStatus::Succeeded,
            'attempts' => 1,
            'started_at' => now(),
            'finished_at' => now(),
            'summary' => null,
            'error' => null,
        ];
    }
}
