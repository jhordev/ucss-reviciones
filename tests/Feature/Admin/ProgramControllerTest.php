<?php

use App\Models\AuditLog;
use App\Models\Program;
use App\Models\Subject;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('administrators can register a program', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.programs.store'), [
            'code' => 'IS',
            'name' => 'Ingeniería de Sistemas',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.programs.index'));

    $this->assertDatabaseHas('programs', ['code' => 'IS', 'name' => 'Ingeniería de Sistemas', 'is_active' => true]);
});

test('program codes must be unique', function () {
    Program::factory()->create(['code' => 'IS']);

    $this->actingAs($this->admin)
        ->post(route('admin.programs.store'), ['code' => 'IS', 'name' => 'Otro programa'])
        ->assertSessionHasErrors(['code']);
});

test('updating a program records the change in the audit log', function () {
    $program = Program::factory()->create(['name' => 'Ingeniería de Sistemas']);

    $this->actingAs($this->admin)
        ->put(route('admin.programs.update', $program), [
            'code' => $program->code,
            'name' => 'Ingeniería de Sistemas e Informática',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.programs.index'));

    $log = AuditLog::query()->where('event', 'updated')->where('auditable_id', $program->id)->sole();

    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->old_values)->toBe(['name' => 'Ingeniería de Sistemas'])
        ->and($log->new_values)->toBe(['name' => 'Ingeniería de Sistemas e Informática']);
});

test('a program with subjects cannot be deleted', function () {
    $program = Program::factory()->create();
    Subject::factory()->for($program)->create();

    $this->actingAs($this->admin)
        ->delete(route('admin.programs.destroy', $program))
        ->assertRedirect();

    $this->assertModelExists($program);
});

test('an unused program can be deleted', function () {
    $program = Program::factory()->create();

    $this->actingAs($this->admin)
        ->delete(route('admin.programs.destroy', $program))
        ->assertRedirect(route('admin.programs.index'));

    $this->assertModelMissing($program);
});
