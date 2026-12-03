<?php

use App\Enums\ReviewItemSource;
use App\Enums\ReviewStatus;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Criterion;
use App\Models\LearningUnit;
use App\Models\RatingScale;
use App\Models\Review;
use App\Models\ReviewStage;
use App\Models\Syllabus;
use App\Models\User;

beforeEach(function () {
    $this->reviewer = User::factory()->reviewer()->create();
    $this->course = Course::factory()->reviewedBy($this->reviewer)->create(['enrolled_students' => 29]);
    $this->stage = ReviewStage::factory()->create([
        'academic_period_id' => $this->course->academic_period_id,
        'start_week' => 1,
        'end_week' => 6,
    ]);

    $this->scale = RatingScale::factory()->create();
    foreach (['Nunca', 'A veces', 'Siempre'] as $value => $label) {
        $this->scale->options()->create(['label' => $label, 'value' => $value * 2, 'sort_order' => $value]);
    }

    $this->criteria = Criterion::factory()->count(2)
        ->sequence(['code' => 'R1', 'sort_order' => 1], ['code' => 'R2', 'sort_order' => 2, 'weight' => 3])
        ->create(['rating_scale_id' => $this->scale->id]);
    $this->stage->criteria()->attach($this->criteria);
});

function openReview(): Review
{
    test()->actingAs(test()->reviewer)
        ->post(route('reviews.store', [test()->course, test()->stage]))
        ->assertRedirect();

    return Review::query()->sole();
}

test('the assigned reviewer opens a review with a snapshot of the stage criteria', function () {
    Criterion::factory()->create(['rating_scale_id' => $this->scale->id, 'is_active' => false])->reviewStages()->attach($this->stage);
    $syllabus = Syllabus::factory()->for($this->course)->create();
    $unit = LearningUnit::factory()->for($syllabus)->create(['number' => 1, 'name' => 'Fundamentos', 'start_week' => 1, 'end_week' => 4]);

    $review = openReview();

    expect($review->status)->toBe(ReviewStatus::InProgress)
        ->and($review->reviewer_id)->toBe($this->reviewer->id)
        ->and($review->enrolled_students)->toBe(29)
        ->and($review->learning_unit_id)->toBe($unit->id)
        ->and($review->learning_unit_name)->toBe('Unidad 1: Fundamentos')
        ->and($review->items()->pluck('criterion_code')->all())->toBe(['R1', 'R2'])
        ->and($review->items()->first()->scale_snapshot)->toBe([
            ['label' => 'Nunca', 'value' => 0],
            ['label' => 'A veces', 'value' => 2],
            ['label' => 'Siempre', 'value' => 4],
        ]);
});

test('opening the same stage twice returns the existing review', function () {
    $review = openReview();

    $this->actingAs($this->reviewer)
        ->post(route('reviews.store', [$this->course, $this->stage]))
        ->assertRedirect(route('reviews.show', $review));

    expect(Review::query()->count())->toBe(1);
});

test('other reviewers and teachers cannot open or see the review', function () {
    $review = openReview();
    $stranger = User::factory()->reviewer()->create();

    $this->actingAs($stranger)->post(route('reviews.store', [$this->course, $this->stage]))->assertForbidden();
    $this->actingAs($stranger)->get(route('reviews.show', $review))->assertForbidden();
    $this->actingAs(User::factory()->coordinator()->create())->get(route('reviews.show', $review))->assertForbidden();
});

test('a stage from another period cannot be used', function () {
    $foreignStage = ReviewStage::factory()->create();

    $this->actingAs($this->reviewer)
        ->post(route('reviews.store', [$this->course, $foreignStage]))
        ->assertNotFound();
});

test('reviewers cannot open a stage outside its dates but administrators can', function () {
    $this->stage->update(['opens_on' => now()->addWeek(), 'closes_on' => now()->addWeeks(2)]);

    $this->actingAs($this->reviewer)->post(route('reviews.store', [$this->course, $this->stage]));
    expect(Review::query()->count())->toBe(0);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('reviews.store', [$this->course, $this->stage]));
    expect(Review::query()->sole()->reviewer_id)->toBe($admin->id);
});

test('rating a criterion stores the value and recalculates the weighted compliance', function () {
    $review = openReview();
    [$r1, $r2] = $review->items()->orderBy('id')->get();

    $this->actingAs($this->reviewer)
        ->put(route('reviews.items.update', [$review, $r1]), ['value' => '4', 'comment' => 'Bienvenida publicada.'])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->reviewer)
        ->put(route('reviews.items.update', [$review, $r2]), ['value' => '2'])
        ->assertSessionHasNoErrors();

    $r1->refresh();
    $review->refresh();

    // (1×4 + 3×2) / (1×4 + 3×4) = 10 / 16
    expect($r1->final_value)->toBe(4.0)
        ->and($r1->source)->toBe(ReviewItemSource::Manual)
        ->and($r1->evaluated_by)->toBe($this->reviewer->id)
        ->and($review->score)->toBe(10.0)
        ->and($review->compliance_percentage)->toBe(62.5)
        ->and(AuditLog::query()->where('event', 'updated')->whereMorphedTo('auditable', $r1)->exists())->toBeTrue();
});

test('a rating must be one of the snapshotted scale values', function () {
    $review = openReview();

    $this->actingAs($this->reviewer)
        ->put(route('reviews.items.update', [$review, $review->items()->first()]), ['value' => '3'])
        ->assertSessionHasErrors(['value']);
});

test('an item of another review cannot be rated through this review', function () {
    $review = openReview();
    $foreignItem = Review::factory()->create()->items()->create([
        'criterion_id' => $this->criteria[0]->id,
        'criterion_code' => 'X',
        'criterion_name' => 'X',
        'criterion_description' => 'X',
        'category_name' => 'X',
        'weight' => 1,
        'scale_snapshot' => [['label' => 'Sí', 'value' => 1]],
    ]);

    $this->actingAs($this->reviewer)
        ->put(route('reviews.items.update', [$review, $foreignItem]), ['value' => '1'])
        ->assertNotFound();
});

test('a review cannot be closed until required criteria, date and observations are complete', function () {
    $review = openReview();

    $this->actingAs($this->reviewer)
        ->post(route('reviews.complete', $review))
        ->assertSessionHasErrors(['complete']);

    expect($review->fresh()->status)->toBe(ReviewStatus::InProgress);
});

test('a closed review is immutable until an administrator reopens it with a reason', function () {
    $review = openReview();
    $review->items->each(fn ($item) => $this->actingAs($this->reviewer)
        ->put(route('reviews.items.update', [$review, $item]), ['value' => '4']));
    $this->actingAs($this->reviewer)->put(route('reviews.update', $review), [
        'reviewed_at' => now()->subHour()->format('Y-m-d H:i'),
        'enrolled_students' => 29,
        'general_observation' => 'Aula completa y ordenada.',
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->reviewer)->post(route('reviews.complete', $review))->assertSessionHasNoErrors();

    $review->refresh();
    expect($review->status)->toBe(ReviewStatus::Completed)
        ->and($review->compliance_percentage)->toBe(100.0);

    $this->actingAs($this->reviewer)
        ->put(route('reviews.items.update', [$review, $review->items()->first()]), ['value' => '0'])
        ->assertForbidden();
    $this->actingAs($this->reviewer)->post(route('reviews.reopen', $review), ['reason' => 'Necesito corregir algo'])->assertForbidden();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('reviews.reopen', $review), ['reason' => 'corto'])->assertSessionHasErrors(['reason']);
    $this->actingAs($admin)->post(route('reviews.reopen', $review), ['reason' => 'El docente presentó evidencia adicional.'])->assertSessionHasNoErrors();

    expect($review->fresh()->status)->toBe(ReviewStatus::InProgress)
        ->and(AuditLog::query()->where('event', 'reopened')->sole()->new_values)->toBe(['reason' => 'El docente presentó evidencia adicional.']);
});

test('the review list only shows the courses of the reviewer', function () {
    Course::factory()->create(['academic_period_id' => $this->course->academic_period_id]);

    $this->actingAs($this->reviewer)
        ->get(route('reviews.index', ['period' => $this->course->academic_period_id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reviews/index')
            ->has('courses.data', 1)
            ->where('courses.data.0.id', $this->course->id)
            ->has('stages', 1));
});

test('teachers cannot access the review list', function () {
    $this->actingAs(User::factory()->coordinator()->create())
        ->get(route('reviews.index'))
        ->assertForbidden();
});

test('the reviewer sees the review sheet with the syllabus contents of the stage', function () {
    $syllabus = Syllabus::factory()->for($this->course)->create();
    $syllabus->weeklyContents()->create(['week_number' => 2, 'topic' => 'Pseudocódigo']);
    $syllabus->weeklyContents()->create(['week_number' => 9, 'topic' => 'Fuera de la etapa']);
    $review = openReview();

    $this->actingAs($this->reviewer)
        ->get(route('reviews.show', $review))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reviews/show')
            ->has('items', 2)
            ->has('weeklyContents', 1)
            ->where('weeklyContents.0.topic', 'Pseudocódigo')
            ->where('can.update', true)
            ->where('can.reopen', false)
            ->has('closingIssues', 1));
});

test('every reviewer of the campus works on the same review without being assigned to the course', function () {
    $sameCampusCourse = Course::factory()->create([
        'academic_period_id' => $this->course->academic_period_id,
        'campus_id' => $this->course->campus_id,
    ]);
    $partner = User::factory()->reviewer()->create();
    $this->course->campus->reviewers()->attach($partner);
    $review = openReview();
    $item = $review->items()->first();

    $this->actingAs($partner)
        ->get(route('reviews.index', ['period' => $this->course->academic_period_id]))
        ->assertInertia(fn ($page) => $page
            ->has('courses.data', 2)
            ->where('courses.data.0.can_review', true)
            ->where('courses.data.1.can_review', true));

    $this->actingAs($partner)
        ->put(route('reviews.items.update', [$review, $item]), ['value' => '4'])
        ->assertSessionHasNoErrors();

    $this->actingAs($partner)
        ->post(route('reviews.store', [$this->course, $this->stage]))
        ->assertRedirect(route('reviews.show', $review));

    expect($item->fresh()->final_value)->toBe(4.0)
        ->and(Review::query()->count())->toBe(1)
        ->and($review->fresh()->reviewer_id)->toBe($this->reviewer->id)
        ->and($partner->can('review', $sameCampusCourse))->toBeTrue();
});

test('reviewers of another campus do not see its courses', function () {
    $otherCampusReviewer = User::factory()->reviewer()->create();
    Course::factory()->reviewedBy($otherCampusReviewer)->create(['academic_period_id' => $this->course->academic_period_id]);

    $this->actingAs($otherCampusReviewer)
        ->get(route('reviews.index', ['period' => $this->course->academic_period_id]))
        ->assertInertia(fn ($page) => $page->has('courses.data', 1));

    $this->actingAs($otherCampusReviewer)
        ->post(route('reviews.store', [$this->course, $this->stage]))
        ->assertForbidden();
});

test('a review can be closed without observations for the teacher', function () {
    $review = openReview();
    $review->items->each(fn ($item) => $this->actingAs($this->reviewer)
        ->put(route('reviews.items.update', [$review, $item]), ['value' => '4']));
    $this->actingAs($this->reviewer)->put(route('reviews.update', $review), [
        'reviewed_at' => now()->subHour()->format('Y-m-d H:i'),
        'enrolled_students' => 29,
        'general_observation' => '',
    ])->assertSessionHasNoErrors();

    expect($review->refresh()->closingIssues())->toBe([]);

    $this->actingAs($this->reviewer)->post(route('reviews.complete', $review))->assertSessionHasNoErrors();

    expect($review->refresh()->status)->toBe(ReviewStatus::Completed)
        ->and($review->general_observation)->toBeNull();
});

test('choosing a learning unit brings its learning outcome', function () {
    $syllabus = Syllabus::factory()->for($this->course)->create(['is_current' => true]);
    LearningUnit::factory()->for($syllabus)->create(['number' => 1, 'name' => 'Fundamentos', 'start_week' => 1, 'end_week' => 4]);
    $second = LearningUnit::factory()->for($syllabus)->create(['number' => 2, 'name' => 'Paradigmas', 'learning_outcome' => 'Diseña algoritmos.', 'start_week' => 5, 'end_week' => 8]);
    $review = openReview();

    $this->actingAs($this->reviewer)
        ->get(route('reviews.show', $review))
        ->assertInertia(fn ($page) => $page->where('learningUnits.1.learning_outcome', 'Diseña algoritmos.'));

    $this->actingAs($this->reviewer)->put(route('reviews.update', $review), [
        'learning_unit_id' => $second->id,
        'learning_outcome' => '',
        'reviewed_at' => now()->subHour()->format('Y-m-d H:i'),
        'enrolled_students' => 29,
    ])->assertSessionHasNoErrors();

    expect($review->refresh())
        ->learning_unit_id->toBe($second->id)
        ->learning_unit_name->toBe('Unidad 2: Paradigmas')
        ->learning_outcome->toBe('Diseña algoritmos.');
});
