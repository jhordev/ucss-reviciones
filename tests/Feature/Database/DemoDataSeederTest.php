<?php

use App\Enums\ObservationStatus;
use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Observation;
use App\Models\ObservationFollowUp;
use App\Models\Review;
use App\Models\Syllabus;
use App\Models\Teacher;
use App\Models\User;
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

test('demo data covers the whole flow: two closed stages with follow-ups and the third pending', function () {
    config()->set('monitoring.demo_teacher_mailbox', 'demo@gmail.com');
    $this->travelTo('2026-12-03 10:00');
    $this->seed(DemoDataSeeder::class);

    $byStage = fn (int $number) => Review::query()->whereHas('reviewStage', fn ($query) => $query->where('number', $number));

    expect($byStage(1)->where('status', ReviewStatus::Completed)->count())->toBe(8)
        ->and($byStage(2)->where('status', ReviewStatus::Completed)->count())->toBe(8)
        ->and($byStage(3)->where('status', ReviewStatus::Pending)->count())->toBe(8)
        ->and($byStage(2)->get()->every(fn (Review $review) => $review->closingIssues() === []))->toBeTrue();

    // Every stage 1 observation was verified in stage 2; open ones remain for stage 3.
    $stageOne = Observation::query()->whereHas('review.reviewStage', fn ($query) => $query->where('number', 1));
    expect((clone $stageOne)->count())->toBe(11)
        ->and(ObservationFollowUp::query()->count())->toBe(11)
        ->and((clone $stageOne)->where('status', ObservationStatus::Resolved)->count())->toBe(4)
        ->and(Observation::query()->whereIn('status', ObservationStatus::openValues())->count())->toBeGreaterThan(5);

    expect(User::query()->where('role', Role::Coordinator)->whereNotNull('coordinated_program_id')->count())->toBe(2)
        ->and(Teacher::query()->pluck('email')->every(fn (string $email) => str_starts_with($email, 'demo+') && str_ends_with($email, '@gmail.com')))->toBeTrue();
});
