<?php

use App\Actions\Reviews\GenerateStageReviews;
use App\Enums\AcademicPeriodStatus;
use App\Enums\ReviewStatus;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\Criterion;
use App\Models\Review;
use App\Models\ReviewStage;
use App\Models\User;

beforeEach(function () {
    $this->reviewer = User::factory()->reviewer()->create();
    $this->period = AcademicPeriod::factory()->create(['status' => AcademicPeriodStatus::Active]);
    $this->courses = Course::factory()->count(2)->reviewedBy($this->reviewer)->create([
        'academic_period_id' => $this->period->id,
    ]);
    $this->criterion = Criterion::factory()->create();
});

function stageOpening(string $opensOn, string $closesOn, int $number = 1): ReviewStage
{
    $stage = ReviewStage::factory()->create([
        'academic_period_id' => test()->period->id,
        'number' => $number,
        'start_week' => $number * 6 - 5,
        'end_week' => $number * 6,
        'opens_on' => $opensOn,
        'closes_on' => $closesOn,
    ]);
    $stage->criteria()->attach(test()->criterion);

    return $stage;
}

test('the daily task generates pending reviews only for stages that already opened', function () {
    $open = stageOpening(today()->subDay()->toDateString(), today()->addWeek()->toDateString(), 1);
    $future = stageOpening(today()->addWeek()->toDateString(), today()->addWeeks(3)->toDateString(), 2);

    $this->artisan('reviews:generate')->assertSuccessful();
    $this->artisan('reviews:generate')->assertSuccessful();

    expect(Review::query()->where('review_stage_id', $open->id)->count())->toBe(2)
        ->and(Review::query()->where('review_stage_id', $future->id)->count())->toBe(0)
        ->and(Review::query()->first()->status)->toBe(ReviewStatus::Pending)
        ->and(Review::query()->first()->reviewer_id)->toBeNull()
        ->and(Review::query()->first()->items()->count())->toBe(0);
});

test('the daily task skips closed periods and stages without criteria', function () {
    stageOpening(today()->subWeek()->toDateString(), today()->addWeek()->toDateString())->criteria()->detach();

    $closedPeriod = AcademicPeriod::factory()->create(['status' => AcademicPeriodStatus::Closed]);
    Course::factory()->create(['academic_period_id' => $closedPeriod->id]);
    ReviewStage::factory()->create(['academic_period_id' => $closedPeriod->id, 'opens_on' => today()->subYear()])
        ->criteria()->attach($this->criterion);

    $this->artisan('reviews:generate')->assertSuccessful();

    expect(Review::query()->count())->toBe(0);
});

test('the task is scheduled every day', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('reviews:generate');
});

test('the reviewer starts a generated review inside the stage dates', function () {
    $stage = stageOpening(today()->subDay()->toDateString(), today()->addWeek()->toDateString());
    $this->artisan('reviews:generate');
    $review = Review::query()->where('course_id', $this->courses[0]->id)->sole();

    $this->actingAs($this->reviewer)
        ->post(route('reviews.store', [$this->courses[0], $stage]))
        ->assertRedirect(route('reviews.show', $review));

    $review->refresh();

    expect($review->status)->toBe(ReviewStatus::InProgress)
        ->and($review->started_at)->not->toBeNull()
        ->and($review->items()->pluck('criterion_id')->all())->toBe([$this->criterion->id])
        ->and(Review::query()->count())->toBe(2);
});

test('a pending review cannot be started before the stage opens or after it closes', function () {
    $future = stageOpening(today()->addDay()->toDateString(), today()->addWeek()->toDateString(), 1);
    $closed = stageOpening(today()->subWeeks(3)->toDateString(), today()->subDay()->toDateString(), 2);
    app(GenerateStageReviews::class)->handle($future);
    app(GenerateStageReviews::class)->handle($closed);

    $this->actingAs($this->reviewer)->post(route('reviews.store', [$this->courses[0], $future]));
    $this->actingAs($this->reviewer)->post(route('reviews.store', [$this->courses[0], $closed]));

    expect(Review::query()->where('status', ReviewStatus::Pending)->count())->toBe(4);

    $this->actingAs(User::factory()->admin()->create())->post(route('reviews.store', [$this->courses[0], $closed]));

    expect(Review::query()->where('review_stage_id', $closed->id)->where('course_id', $this->courses[0]->id)->sole()->status)
        ->toBe(ReviewStatus::InProgress);
});

test('a pending review cannot be closed nor opened as a sheet', function () {
    $stage = stageOpening(today()->subDay()->toDateString(), today()->addWeek()->toDateString());
    $this->artisan('reviews:generate');
    $review = Review::query()->where('course_id', $this->courses[0]->id)->sole();

    $this->actingAs($this->reviewer)->get(route('reviews.show', $review))->assertRedirect(route('reviews.index'));
    $this->actingAs($this->reviewer)->post(route('reviews.complete', $review))->assertSessionHasErrors(['complete']);

    expect($review->fresh()->status)->toBe(ReviewStatus::Pending);
});

test('administrators generate the reviews of a stage on demand', function () {
    $stage = stageOpening(today()->addMonth()->toDateString(), today()->addMonths(2)->toDateString());

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.review-stages.generate-reviews', $stage))
        ->assertRedirect();

    expect($stage->reviews()->count())->toBe(2);

    $this->actingAs($this->reviewer)
        ->post(route('admin.review-stages.generate-reviews', $stage))
        ->assertForbidden();
});
