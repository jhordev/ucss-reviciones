<?php

use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\Program;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('administrators can register a campus with the programs it offers', function () {
    $programs = Program::factory()->count(2)->create();

    $this->actingAs($this->admin)
        ->post(route('admin.campuses.store'), [
            'code' => 'NC',
            'name' => 'Nueva Cajamarca',
            'is_active' => '1',
            'program_ids' => $programs->pluck('id')->all(),
        ])
        ->assertRedirect(route('admin.campuses.index'));

    $campus = Campus::query()->where('code', 'NC')->sole();

    expect($campus->programs()->pluck('programs.id')->sort()->values()->all())
        ->toBe($programs->pluck('id')->sort()->values()->all());
});

test('a campus requires at least one program', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.campuses.store'), ['code' => 'NC', 'name' => 'Nueva Cajamarca', 'program_ids' => []])
        ->assertSessionHasErrors(['program_ids']);

    $this->assertDatabaseCount('campuses', 0);
});

test('updating a campus replaces its offered programs', function () {
    [$kept, $removed, $added] = Program::factory()->count(3)->create();
    $campus = Campus::factory()->create();
    $campus->programs()->attach([$kept->id, $removed->id]);

    $this->actingAs($this->admin)
        ->put(route('admin.campuses.update', $campus), [
            'code' => $campus->code,
            'name' => $campus->name,
            'is_active' => '1',
            'program_ids' => [$kept->id, $added->id],
        ])
        ->assertRedirect(route('admin.campuses.index'));

    expect($campus->programs()->pluck('programs.id')->sort()->values()->all())
        ->toBe(collect([$kept->id, $added->id])->sort()->values()->all());
});

test('administrators assign the reviewers of a campus and the change is audited', function () {
    $program = Program::factory()->create();
    $campus = Campus::factory()->create();
    $campus->programs()->attach($program);
    [$kept, $removed, $added] = User::factory()->reviewer()->count(3)->create();
    $campus->reviewers()->attach([$kept->id, $removed->id]);

    $this->actingAs($this->admin)
        ->put(route('admin.campuses.update', $campus), [
            'code' => $campus->code,
            'name' => $campus->name,
            'is_active' => '1',
            'program_ids' => [$program->id],
            'reviewer_ids' => [$kept->id, $added->id],
        ])
        ->assertRedirect(route('admin.campuses.index'));

    expect($campus->reviewers()->pluck('users.id')->sort()->values()->all())->toBe([$kept->id, $added->id])
        ->and(AuditLog::query()->where('event', 'reviewers_synced')->sole()->new_values)->toBe(['reviewer_ids' => [$kept->id, $added->id]]);
});

test('only users with the reviewer role can be assigned to a campus', function () {
    $program = Program::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.campuses.store'), [
            'code' => 'NC',
            'name' => 'Nueva Cajamarca',
            'program_ids' => [$program->id],
            'reviewer_ids' => [User::factory()->coordinator()->create()->id],
        ])
        ->assertSessionHasErrors(['reviewer_ids.0']);
});
