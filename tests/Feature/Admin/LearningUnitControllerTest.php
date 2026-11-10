<?php

use App\Models\LearningUnit;
use App\Models\Syllabus;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->syllabus = Syllabus::factory()->create();
});

test('administrators can add a learning unit to the current syllabus', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.syllabi.learning-units.store', $this->syllabus), [
            'number' => 1,
            'name' => 'Instrucciones selectivas: if y switch',
            'learning_outcome' => 'Elabora algoritmos con estructuras selectivas.',
            'start_week' => 1,
            'end_week' => 4,
        ])
        ->assertRedirect(route('admin.courses.show', $this->syllabus->course_id));

    $this->assertDatabaseHas('learning_units', [
        'syllabus_id' => $this->syllabus->id,
        'number' => 1,
        'start_week' => 1,
        'end_week' => 4,
    ]);
});

test('the end week cannot be before the start week', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.syllabi.learning-units.store', $this->syllabus), [
            'number' => 1, 'name' => 'Unidad', 'start_week' => 5, 'end_week' => 3,
        ])
        ->assertSessionHasErrors(['end_week' => 'La semana de fin debe ser igual o posterior a la semana de inicio.']);
});

test('weeks cannot exceed the length of the academic period', function () {
    $totalWeeks = $this->syllabus->course->academicPeriod->total_weeks;

    $this->actingAs($this->admin)
        ->post(route('admin.syllabi.learning-units.store', $this->syllabus), [
            'number' => 1, 'name' => 'Unidad', 'start_week' => 1, 'end_week' => $totalWeeks + 1,
        ])
        ->assertSessionHasErrors('end_week');
});

test('units of a previous syllabus version cannot be edited', function () {
    $historical = Syllabus::factory()->create(['is_current' => false]);
    $unit = LearningUnit::factory()->for($historical)->create(['name' => 'Original']);

    $this->actingAs($this->admin)
        ->put(route('admin.learning-units.update', $unit), [
            'number' => $unit->number, 'name' => 'Cambiado', 'start_week' => 1, 'end_week' => 2,
        ])
        ->assertRedirect();

    expect($unit->fresh()->name)->toBe('Original');
});
