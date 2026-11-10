<?php

use App\Models\Course;
use App\Models\LearningUnit;
use App\Models\Syllabus;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->admin = User::factory()->admin()->create();
    $this->course = Course::factory()->create();
});

test('administrators can upload the first syllabus of a course', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.courses.syllabi.store', $this->course), [
            'file' => UploadedFile::fake()->create('silabo-algoritmica.pdf', 300, 'application/pdf'),
        ])
        ->assertRedirect(route('admin.courses.show', $this->course));

    $syllabus = $this->course->syllabi()->sole();

    expect($syllabus->version)->toBe(1)
        ->and($syllabus->is_current)->toBeTrue()
        ->and($syllabus->original_name)->toBe('silabo-algoritmica.pdf')
        ->and($syllabus->uploaded_by)->toBe($this->admin->id);

    Storage::disk('local')->assertExists($syllabus->file_path);
});

test('a new upload creates a new version and keeps the previous file and planning', function () {
    $this->actingAs($this->admin)->post(route('admin.courses.syllabi.store', $this->course), [
        'file' => UploadedFile::fake()->create('v1.pdf', 100, 'application/pdf'),
    ]);

    $first = $this->course->syllabi()->sole();
    $unit = LearningUnit::factory()->for($first)->create(['number' => 1, 'start_week' => 1, 'end_week' => 4]);
    $first->weeklyContents()->create(['learning_unit_id' => $unit->id, 'week_number' => 2, 'topic' => 'Estructuras selectivas']);

    $this->actingAs($this->admin)->post(route('admin.courses.syllabi.store', $this->course), [
        'file' => UploadedFile::fake()->create('v2.pdf', 100, 'application/pdf'),
        'notes' => 'Se actualizó la unidad 2',
    ])->assertRedirect(route('admin.courses.show', $this->course));

    $second = Syllabus::query()->where('course_id', $this->course->id)->where('version', 2)->sole();
    $copiedContent = $second->weeklyContents()->with('learningUnit')->sole();

    expect($first->fresh()->is_current)->toBeFalse()
        ->and($second->is_current)->toBeTrue()
        ->and($second->notes)->toBe('Se actualizó la unidad 2')
        ->and($second->learningUnits()->count())->toBe(1)
        ->and($copiedContent->topic)->toBe('Estructuras selectivas')
        ->and($copiedContent->learningUnit->syllabus_id)->toBe($second->id);

    Storage::disk('local')->assertExists($first->file_path);
    Storage::disk('local')->assertExists($second->file_path);
});

test('only pdf and word files are accepted as syllabus', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.courses.syllabi.store', $this->course), [
            'file' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ])
        ->assertSessionHasErrors('file');

    expect($this->course->syllabi()->count())->toBe(0);
});

test('reviewers cannot upload syllabi', function () {
    $this->actingAs(User::factory()->reviewer()->create())
        ->post(route('admin.courses.syllabi.store', $this->course), [
            'file' => UploadedFile::fake()->create('silabo.pdf', 100, 'application/pdf'),
        ])
        ->assertForbidden();
});

test('the course page shows the syllabus history', function () {
    Syllabus::factory()->for($this->course)->create(['version' => 1, 'is_current' => false]);
    Syllabus::factory()->for($this->course)->create(['version' => 2, 'is_current' => true]);

    $this->actingAs($this->admin)
        ->get(route('admin.courses.show', $this->course))
        ->assertInertia(fn ($page) => $page
            ->component('admin/courses/show')
            ->has('syllabi', 2)
            ->where('syllabi.0.version', 2)
            ->where('currentSyllabus.version', 2));
});
