<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Program;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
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
            'subject_id' => Subject::factory(),
            'campus_id' => Campus::factory(),
            'program_id' => Program::factory(),
            'teacher_id' => Teacher::factory(),
            'section' => strtoupper(fake()->unique()->bothify('###?')),
            'enrolled_students' => fake()->numberBetween(10, 45),
            'moodle_course_id' => null,
            'moodle_url' => null,
        ];
    }

    /**
     * Assign the user as reviewer of the course campus.
     */
    public function reviewedBy(User $reviewer): static
    {
        return $this->afterCreating(function (Course $course) use ($reviewer): void {
            $course->campus->reviewers()->syncWithoutDetaching([$reviewer->id]);
        });
    }
}
