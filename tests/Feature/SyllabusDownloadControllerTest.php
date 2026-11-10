<?php

use App\Models\Course;
use App\Models\Syllabus;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::disk('local')->put('syllabi/1/archivo.pdf', 'contenido');

    $this->reviewer = User::factory()->reviewer()->create();
    $this->course = Course::factory()->reviewedBy($this->reviewer)->create();
    $this->syllabus = Syllabus::factory()->for($this->course)->create([
        'file_path' => 'syllabi/1/archivo.pdf',
        'original_name' => 'silabo.pdf',
    ]);
});

test('the assigned reviewer can download the syllabus', function () {
    $this->actingAs($this->reviewer)
        ->get(route('courses.syllabi.download', [$this->course, $this->syllabus]))
        ->assertOk()
        ->assertDownload('silabo.pdf');
});

test('the course teacher can download the syllabus', function () {
    $teacherAccount = User::factory()->teacher()->create();
    $this->course->teacher->update(['user_id' => $teacherAccount->id]);

    $this->actingAs($teacherAccount)
        ->get(route('courses.syllabi.download', [$this->course, $this->syllabus]))
        ->assertOk();
});

test('a reviewer from another course cannot download the syllabus', function () {
    $this->actingAs(User::factory()->reviewer()->create())
        ->get(route('courses.syllabi.download', [$this->course, $this->syllabus]))
        ->assertForbidden();
});

test('a syllabus cannot be downloaded through a different course', function () {
    $otherCourse = Course::factory()->reviewedBy($this->reviewer)->create();

    $this->actingAs($this->reviewer)
        ->get(route('courses.syllabi.download', [$otherCourse, $this->syllabus]))
        ->assertNotFound();
});

test('guests are redirected to the login page', function () {
    $this->get(route('courses.syllabi.download', [$this->course, $this->syllabus]))
        ->assertRedirect(route('login'));
});
