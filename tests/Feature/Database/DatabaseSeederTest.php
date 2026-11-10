<?php

use App\Enums\Role;
use App\Models\AcademicPeriod;
use App\Models\Criterion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

test('the seeder creates the administrator and the institutional instrument', function () {
    config()->set('monitoring.admin', [
        'name' => 'Administrador',
        'email' => 'admin@ucss.edu.pe',
        'password' => 'clave-inicial-123',
    ]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@ucss.edu.pe')->sole();

    expect($admin->role)->toBe(Role::Admin)
        ->and($admin->is_active)->toBeTrue()
        ->and(Hash::check('clave-inicial-123', $admin->password))->toBeTrue()
        ->and(Criterion::query()->count())->toBe(9);

    $stages = AcademicPeriod::query()->where('code', '2026-II')->sole()->reviewStages()->with('criteria')->get();

    $codesByStage = $stages->map(fn ($stage): array => $stage->criteria->pluck('code')->sort()->values()->all())->all();

    expect($codesByStage)->toBe([
        ['ACTIVIDADES', 'CONTENIDO', 'LECTURAS', 'R1', 'R2', 'R3', 'R4', 'VIDEOS_TIC'],
        ['ACTIVIDADES', 'CONTENIDO', 'LECTURAS', 'RETROALIMENTACION', 'VIDEOS_TIC'],
        ['ACTIVIDADES', 'CONTENIDO', 'LECTURAS', 'RETROALIMENTACION', 'VIDEOS_TIC'],
    ]);
});

test('the seeder refuses to run without an administrator password', function () {
    config()->set('monitoring.admin.password', null);

    $this->seed(DatabaseSeeder::class);
})->throws(RuntimeException::class, 'Define ADMIN_PASSWORD');

test('running the seeder twice does not duplicate data', function () {
    config()->set('monitoring.admin.password', 'clave-inicial-123');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(Criterion::query()->count())->toBe(9);
});
