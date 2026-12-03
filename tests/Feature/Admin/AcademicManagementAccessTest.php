<?php

use App\Models\User;

$adminIndexRoutes = [
    'admin.programs.index',
    'admin.campuses.index',
    'admin.academic-periods.index',
    'admin.subjects.index',
    'admin.teachers.index',
    'admin.courses.index',
    'admin.users.index',
    'admin.criteria.index',
    'admin.criterion-categories.index',
    'admin.rating-scales.index',
];

test('guests are redirected to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with($adminIndexRoutes);

test('reviewers cannot access academic management', function (string $routeName) {
    $this->actingAs(User::factory()->reviewer()->create())
        ->get(route($routeName))
        ->assertForbidden();
})->with($adminIndexRoutes);

test('teachers cannot access academic management', function () {
    $this->actingAs(User::factory()->coordinator()->create())
        ->get(route('admin.courses.index'))
        ->assertForbidden();
});

test('administrators can open every academic management list', function (string $routeName) {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route($routeName))
        ->assertOk();
})->with($adminIndexRoutes);

test('reviewers cannot create records through the api', function () {
    $this->actingAs(User::factory()->reviewer()->create())
        ->post(route('admin.programs.store'), ['code' => 'IS', 'name' => 'Ingeniería de Sistemas'])
        ->assertForbidden();

    $this->assertDatabaseCount('programs', 0);
});
