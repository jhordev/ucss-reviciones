<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('administrators can create a verified reviewer account', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Jhordy Mondragón',
            'email' => 'revisor@ucss.edu.pe',
            'role' => Role::Reviewer->value,
            'is_active' => '1',
            'password' => 'secreto-seguro-123',
            'password_confirmation' => 'secreto-seguro-123',
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::query()->where('email', 'revisor@ucss.edu.pe')->sole();

    expect($user->role)->toBe(Role::Reviewer)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('secreto-seguro-123', $user->password))->toBeTrue();
});

test('the password is kept when left blank on update', function () {
    $user = User::factory()->reviewer()->create();
    $originalHash = $user->password;

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'Nuevo nombre',
            'email' => $user->email,
            'role' => Role::Reviewer->value,
            'is_active' => '1',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($user->fresh()->password)->toBe($originalHash)
        ->and($user->fresh()->name)->toBe('Nuevo nombre');
});

test('administrators cannot remove their own admin role', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => Role::Reviewer->value,
            'is_active' => '1',
        ])
        ->assertRedirect();

    expect($this->admin->fresh()->role)->toBe(Role::Admin);
});

test('administrators cannot delete their own account from user management', function () {
    $this->actingAs($this->admin)
        ->delete(route('admin.users.destroy', $this->admin))
        ->assertRedirect();

    $this->assertModelExists($this->admin);
});

test('passwords are never written to the audit log', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Revisor',
            'email' => 'otro@ucss.edu.pe',
            'role' => Role::Reviewer->value,
            'password' => 'secreto-seguro-123',
            'password_confirmation' => 'secreto-seguro-123',
        ]);

    $created = User::query()->where('email', 'otro@ucss.edu.pe')->sole();

    $log = AuditLog::query()
        ->where('event', 'created')
        ->where('auditable_type', $created->getMorphClass())
        ->where('auditable_id', $created->id)
        ->sole();

    expect($log->new_values)->toHaveKey('email')
        ->not->toHaveKey('password');
});

test('a campus coordinator needs a program taught at the chosen campus', function () {
    $campus = Campus::factory()->create();
    $program = Program::factory()->create();
    $otherProgram = Program::factory()->create();
    $campus->programs()->attach($program);

    $data = [
        'name' => 'Coordinadora de Sistemas',
        'email' => 'coordinadora@ucss.edu.pe',
        'role' => Role::Coordinator->value,
        'is_active' => '1',
        'password' => 'secreto-seguro-123',
        'password_confirmation' => 'secreto-seguro-123',
        'coordinated_campus_id' => $campus->id,
    ];

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [...$data, 'coordinated_program_id' => $otherProgram->id])
        ->assertSessionHasErrors('coordinated_program_id');

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [...$data, 'coordinated_program_id' => $program->id])
        ->assertRedirect(route('admin.users.index'));

    $user = User::query()->where('email', 'coordinadora@ucss.edu.pe')->sole();

    expect($user->role)->toBe(Role::Coordinator)
        ->and($user->coordinated_campus_id)->toBe($campus->id)
        ->and($user->coordinated_program_id)->toBe($program->id);
});

test('reviewers never keep a coordinator assignment', function () {
    $campus = Campus::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Revisor',
            'email' => 'revisor2@ucss.edu.pe',
            'role' => Role::Reviewer->value,
            'is_active' => '1',
            'password' => 'secreto-seguro-123',
            'password_confirmation' => 'secreto-seguro-123',
            'coordinated_campus_id' => $campus->id,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(User::query()->where('email', 'revisor2@ucss.edu.pe')->sole()->coordinated_campus_id)->toBeNull();
});
