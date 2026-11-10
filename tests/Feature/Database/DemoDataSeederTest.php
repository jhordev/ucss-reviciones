<?php

use App\Models\Course;
use App\Models\Syllabus;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    config()->set('monitoring.admin.password', 'clave-inicial-123');
    $this->seed(DatabaseSeeder::class);
});

test('the main seeder does not load demo data outside the local environment', function () {
    expect(Course::query()->count())->toBe(0);
});

test('demo data can be seeded repeatedly without duplicates', function () {
    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(Course::query()->count())->toBe(8)
        ->and(Syllabus::query()->count())->toBe(9)
        ->and(Syllabus::query()->where('is_current', true)->count())->toBe(7);

    Syllabus::query()->each(fn (Syllabus $syllabus) => Storage::disk('local')->assertExists($syllabus->file_path));
});
