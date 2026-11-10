<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Syllabus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Syllabus>
 */
class SyllabusFactory extends Factory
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
            'version' => 1,
            'file_path' => 'syllabi/'.fake()->uuid().'.pdf',
            'original_name' => 'silabo.pdf',
            'notes' => null,
            'is_current' => true,
            'uploaded_by' => null,
        ];
    }
}
