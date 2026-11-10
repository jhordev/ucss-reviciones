<?php

use App\Enums\ReviewStatus;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Program;
use App\Models\Review;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->period = AcademicPeriod::factory()->create();
    $this->program = Program::factory()->create();
    $this->campus = Campus::factory()->create();
    $this->campus->programs()->attach($this->program);
    $this->subject = Subject::factory()->for($this->program)->create();
});

function coursePayload(array $overrides = []): array
{
    $test = test();

    return [
        'academic_period_id' => $test->period->id,
        'campus_id' => $test->campus->id,
        'program_id' => $test->program->id,
        'subject_id' => $test->subject->id,
        'section' => '386C',
        'enrolled_students' => 29,
        ...$overrides,
    ];
}

test('administrators can register a digital classroom', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.courses.store'), coursePayload([
            'teacher_id' => $teacher->id,
            'moodle_url' => 'https://auladigital.ucss.edu.pe/course/view.php?id=10',
        ]))
        ->assertRedirect(route('admin.courses.show', Course::query()->sole()));

    $this->assertDatabaseHas('courses', [
        'subject_id' => $this->subject->id,
        'section' => '386C',
        'teacher_id' => $teacher->id,
        'enrolled_students' => 29,
    ]);
});

test('the program must be offered at the selected campus', function () {
    $otherProgram = Program::factory()->create();
    $otherSubject = Subject::factory()->for($otherProgram)->create();

    $this->actingAs($this->admin)
        ->post(route('admin.courses.store'), coursePayload([
            'program_id' => $otherProgram->id,
            'subject_id' => $otherSubject->id,
        ]))
        ->assertSessionHasErrors(['program_id' => 'El programa seleccionado no se dicta en esta sede.']);

    $this->assertDatabaseCount('courses', 0);
});

test('the subject must belong to the selected program', function () {
    $foreignSubject = Subject::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.courses.store'), coursePayload(['subject_id' => $foreignSubject->id]))
        ->assertSessionHasErrors(['subject_id' => 'La asignatura no pertenece al programa seleccionado.']);
});

test('a section cannot be repeated for the same subject, campus and period', function () {
    Course::factory()->create([
        'academic_period_id' => $this->period->id,
        'campus_id' => $this->campus->id,
        'program_id' => $this->program->id,
        'subject_id' => $this->subject->id,
        'section' => '386C',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.courses.store'), coursePayload())
        ->assertSessionHasErrors(['section' => 'Ya existe un aula para esta asignatura, sede y sección en el semestre.']);
});

test('editing a course keeps the reviewer who started its reviews', function () {
    $reviewer = User::factory()->reviewer()->create();
    $course = Course::factory()->create([
        'academic_period_id' => $this->period->id,
        'campus_id' => $this->campus->id,
        'program_id' => $this->program->id,
        'subject_id' => $this->subject->id,
        'section' => '386C',
    ]);
    $started = Review::factory()->create(['course_id' => $course->id, 'reviewer_id' => $reviewer->id, 'status' => ReviewStatus::InProgress]);

    $this->actingAs($this->admin)
        ->put(route('admin.courses.update', $course), coursePayload(['enrolled_students' => 30]))
        ->assertSessionHasNoErrors();

    expect($started->fresh()->reviewer_id)->toBe($reviewer->id);
});
