<?php

use App\Models\LearningUnit;
use App\Models\Syllabus;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->syllabus = Syllabus::factory()->create();
    $this->unit = LearningUnit::factory()->for($this->syllabus)->create(['number' => 1, 'start_week' => 1, 'end_week' => 4]);
});

test('administrators can plan the content of a week', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.syllabi.weekly-contents.store', $this->syllabus), [
            'week_number' => 2,
            'learning_unit_id' => $this->unit->id,
            'topic' => 'Estructura if',
            'expected_resources' => 'PPT de la semana y lectura complementaria',
        ])
        ->assertRedirect(route('admin.courses.show', $this->syllabus->course_id));

    $this->assertDatabaseHas('weekly_contents', [
        'syllabus_id' => $this->syllabus->id,
        'learning_unit_id' => $this->unit->id,
        'week_number' => 2,
        'topic' => 'Estructura if',
    ]);
});

test('the week must belong to the selected learning unit', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.syllabi.weekly-contents.store', $this->syllabus), [
            'week_number' => 9,
            'learning_unit_id' => $this->unit->id,
            'topic' => 'Fuera de rango',
        ])
        ->assertSessionHasErrors(['week_number' => 'La semana 9 no está dentro de la unidad 1 (semanas 1 a 4).']);
});

test('a week can only be planned once per syllabus', function () {
    $this->syllabus->weeklyContents()->create(['week_number' => 3, 'topic' => 'Primer registro']);

    $this->actingAs($this->admin)
        ->post(route('admin.syllabi.weekly-contents.store', $this->syllabus), [
            'week_number' => 3,
            'topic' => 'Duplicado',
        ])
        ->assertSessionHasErrors(['week_number' => 'Esa semana ya tiene un contenido registrado en el sílabo.']);
});

test('a unit from another syllabus cannot be linked', function () {
    $foreignUnit = LearningUnit::factory()->create(['start_week' => 1, 'end_week' => 17]);

    $this->actingAs($this->admin)
        ->post(route('admin.syllabi.weekly-contents.store', $this->syllabus), [
            'week_number' => 2,
            'learning_unit_id' => $foreignUnit->id,
            'topic' => 'Tema',
        ])
        ->assertSessionHasErrors(['learning_unit_id' => 'La unidad seleccionada no pertenece a este sílabo.']);
});
